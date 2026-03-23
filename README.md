# MSI Group Reservations - Arquitectura y Decisiones (Nivel Senior)

## Objetivo
Este repositorio contiene la resolución de los puntos 3 y 4 del desafío técnico propuesto por MSI Group para el sistema de gestión de reservas, evaluando la "forma de resolver problemas y criterio de diseño".

Dado que la evaluación excluye específicamente la creación del ABM de mesas (Punto 1) y el Login de usuarios (Punto 2), he implementado y diseñado soluciones arquitectónicas que cubren estos "vacíos" de información, demostrando mi perfil Full Stack y Senior.

---

## 🛠️ Stack Tecnológico
Para garantizar la escalabilidad y alinearme con las tecnologías solicitadas (PHP puro administrado y nuevos módulos en Laravel), elegí las siguientes herramientas:

- **Laravel 13.x (API REST):** Para aprovechar las últimas características del framework, aplicando Clean Architecture y SOLID.
- **PHP 8.4:** Para un tipado estricto y un mejor rendimiento.
- **MySQL 8:** Base de datos relacional para soportar las complejas agrupaciones (ver Point 4).
- **Redis:** Para cumplir de forma eficiente con el requerimiento de *"usar cache en memoria"*.
- **Docker & Laravel Sail:** Entorno contenedorizado para simplificar la evaluación del equipo técnico (Zero Friction).

---

## Decisiones Arquitectónicas (Justificación Senior)

### 1. Manejo de Concurrencia (Redis Atomic Locks)
El requerimiento pide explícitamente "usar cache en memoria de la disponibilidad". Para un entorno de producción con alto tráfico, leer la disponibilidad desde la caché no es suficiente. Si dos peticiones intentan reservar la misma ubicación en el mismo milisegundo (Race Condition), podrían generar solapamientos (Overbooking).
**Solución:** Se implementó el uso de **Redis Atomic Locks (Bloqueos Atómicos)**. Antes de verificar la disponibilidad, la transacción bloquea temporalmente esa franja horaria. Si hay colisión, el segundo proceso esperará o se le notificará de la alta demanda, evitando la corrupción de datos.

### 2. Algoritmo de Llenado Secuencial (Por Orden)
El Punto 3 indica que "la ubicación la debe definir el sistema (por orden)". Las ubicaciones están dadas como [A, B, C, D].
**Solución:** El algoritmo de asignación opera bajo un modelo de **Llenado Secuencial**. La solicitud intenta primero agrupar mesas libres (con un límite máximo de 3 mesas, según las reglas) dentro de la Ubicación A. Solo si la capacidad combinada no es suficiente, se mueve a evaluar la Ubicación B, luego la C, y finalmente la D. Esto maximiza la densidad de ocupación.

**Nota de criterio de diseño:** En un sistema de reservas de producción, lo ideal sería aplicar una estrategia de **Best Fit dentro de cada ubicación**. Eso implicaría, por ejemplo, preferir una mesa de 2 para una reserva de 2 personas en lugar de ocupar una mesa de 6, y también preferir una mesa individual grande antes que unir varias mesas pequeñas cuando ambas opciones resuelven el mismo grupo. Ese enfoque optimiza mejor la ocupación futura del salón y reduce desperdicio operativo.  
Sin embargo, para esta entrega se priorizó una interpretación más literal y lineal del requerimiento de "ubicación por orden" y de la posibilidad de "unir mesas", evitando sobre-optimizar el algoritmo con reglas adicionales no solicitadas explícitamente por la consigna. La implementación actual respeta estrictamente el límite de hasta 3 mesas por reserva y el avance secuencial entre ubicaciones.

### 3. Falta del Módulo de Autenticación (Email del Titular)
Dado que el Punto 2 (Login de usuarios) fue excluido de la evaluación, el sistema de reservas quedaría lógicamente desvinculado (no se sabría a quién pertenece la reserva).
**Solución:** Agregué el campo `customer_email` en la migración de `reservations` y modifiqué conceptualmente el endpoint del Punto 3 para capturar el correo electrónico del titular en el momento de crear la reserva.

### 4. Manejo del Solapamiento de Horarios y el Sábado de Madrugada
Las reservas duran por defecto 2 horas. El sábado, el restaurante abre de 22:00 a 02:00 AM (domingo).
**Solución:** Se utiliza `Carbon` (DateTime) para manipular fechas completas, no strings sueltos. Al calcular el *Overlapping*, verificamos que la franja completa de 2 horas (por ej. Sábado 23:30 a Domingo 01:30) no pise ningún otro turno asignado.

### 5. Configuraciones Paramétricas de Gerencia
Hay conflictos lógicos en el requerimiento:
- Se puede reservar "hasta 15 minutos antes".
- El restaurante cierra a las 24:00 (lunes a viernes).
- La reserva dura 2 horas.

Si un cliente reserva a las 23:45, se quedaría hasta las 01:45, obligando al local a cerrar tarde.
**Solución:** Implementé variables de entorno (`APP_LAST_CALL_BUFFER` y `APP_ALLOW_FERIADOS`) en el `.env`. Esto le permite a la administración definir un "margen" de última camada, rechazando reservas que, aunque se hagan con 15 minutos de anticipación, extiendan su duración más allá de la hora operativa de cierre.

### 5.1. Primer día seleccionable en el flujo de reserva
En la interfaz de reserva no alcanza con poner como fecha mínima el día actual. Puede ocurrir que, por la hora vigente del salón, la anticipación mínima configurada y la disponibilidad real, **ya no exista ningún turno válido para hoy**.

**Caso concreto:** si son las `23:55` y la anticipación mínima es de `15 minutos`, el usuario no debería seguir pudiendo elegir ese mismo día, porque ya no hay forma de ofrecer un turno válido dentro de la ventana operativa.

**Solución aplicada:** el frontend consulta disponibilidad real y ajusta automáticamente la fecha mínima del selector al **primer día que todavía tenga al menos un horario reservable** para la cantidad de personas elegida. Si el día actual ya quedó fuera de juego o está completamente lleno, el flujo comienza desde el día siguiente disponible.

### 5.2. Mesas combinadas: vista interna vs. ticket del comensal
Cuando una reserva requiere unir 2 o 3 mesas dentro de la misma ubicación, esa información sí es crítica para la operación del salón, pero no necesariamente para el cliente final.

**Solución aplicada:** en la vista interna de ocupación (`/occupancy`) las reservas combinadas quedan resaltadas visualmente para que el equipo detecte rápido qué mesas deben prepararse juntas. En cambio, en el ticket público, PDF y opciones de compartir, no se exponen IDs internos de mesas como `A2, A4`; en su lugar se utiliza un texto más amigable como **"Mesa especial"** o **"Espacio preparado especialmente para tu grupo"**, evitando confusión en la experiencia del comensal.

### 5.3. Código de reserva corto y operativo
Durante la evolución del proyecto se descartaron formatos largos de código de reserva porque resultaban incómodos para búsqueda manual en un entorno operativo real.

**Solución aplicada:** el código visible al usuario y al personal se genera con este formato:

- `A190301`

Donde:

- `A`: ubicación
- `1903`: día y mes de la reserva
- `01`: correlativo de esa ubicación en esa fecha

Esto hace que el código sea corto, fácil de dictar, fácil de tipear y suficiente para encontrar la reserva desde la vista operativa.

### 5.4. Turnos de madrugada del sábado
El horario de los sábados cruza medianoche (`22:00` a `02:00`). Eso genera un caso de UX delicado: un turno `00:00` sigue perteneciendo comercialmente a la noche del sábado, aunque cronológicamente ya sea domingo.

**Solución aplicada:**

- el motor de disponibilidad permite ofrecer esos horarios como continuidad del servicio del sábado
- la validación y la creación de la reserva normalizan correctamente esos horarios para que no se rechacen al confirmar
- en la interfaz, los turnos de madrugada se etiquetan visualmente como **domingo**
- en el comprobante, PDF y textos de compartir se aclara cuando la reserva corresponde a una **trasnoche** o **madrugada del domingo**

### 5.5. Búsqueda operativa en Occupancy
La vista `/occupancy` dejó de ser un simple listado y pasó a ser una herramienta de lectura interna. En ese contexto, recorrer manualmente toda la pantalla para encontrar una reserva específica no era suficiente.

**Solución aplicada:** se incorporó un buscador por:

- código de reserva
- email
- mesas ocupadas
- ubicación

Esto permite localizar rápido una reserva como `A190301` directamente desde la vista operativa.

### 5.6. Persistencia de fecha en la vista interna
En la vista de ocupación, un refresh del navegador no debería devolver automáticamente al día actual si el operador estaba consultando otra fecha.

**Solución aplicada:** la fecha elegida se persiste en la URL mediante query string:

- `http://localhost/occupancy?date=2026-04-03`

De esta manera, la pantalla se puede refrescar, compartir o reabrir manteniendo el mismo contexto operativo.

### 6. Optimización SQL (Punto 4)
Para cumplir con la "única consulta SQL óptima", las migraciones (ver `database/migrations`) definen índices combinados precisos (ej. `reservation_date` + `location_id`). El desglose y explicación detallada de la sentencia Raw SQL se encuentra en `docs/QUERY_OPTIMIZATION.md`.

---

## Experiencia de Usuario

### Flujo de reserva
La pantalla `/reservations/new` fue evolucionando desde un formulario convencional hacia un flujo guiado tipo wizard. La intención fue reducir fricción y hacer que la reserva pueda completarse en pocos segundos.

El flujo actual prioriza:

- pasos cortos y secuenciales
- resumen lateral siempre visible
- navegación directa desde el resumen hacia cualquier paso
- selección rápida de cantidad de comensales con autoavance
- horarios disponibles cargados dinámicamente según fecha, capacidad y reglas de negocio
- bloqueo de doble envío para evitar confirmaciones duplicadas
- sonido de confirmación al completar la reserva

### Confirmación pública
El estado exitoso no se limita a un mensaje verde. Se diseñó como una pieza de cierre del flujo, con:

- código de reserva corto
- datos clave de la reserva
- descarga en PDF
- compartir por email
- compartir por WhatsApp
- copiar al portapapeles

### Comprobante PDF
El PDF fue diseñado como un comprobante visual y no como una simple impresión de texto. Además, para reservas de trasnoche, utiliza una redacción más humana para aclarar mejor el contexto temporal.

---

## Vista Operativa

La pantalla `/occupancy` se rediseñó para funcionar como herramienta administrativa real:

- agrupación por sección y ubicación
- timeline por mesa
- próximos turnos destacados por ubicación
- resaltado visual de reservas con mesas combinadas
- popover con detalle ampliado al interactuar con cada bloque
- búsqueda por código o datos operativos

Esta decisión mantiene el desglose exigido por la consigna, pero lo presenta de una forma mucho más útil para operación.

---

## API REST

La aplicación expone una API simple orientada a dos flujos:

- consulta de disponibilidad y ocupación
- creación de reservas

Base local:

```text
http://localhost/api
```

### `GET /api/demo-settings`

Devuelve la configuración activa que impacta en la lógica de reservas.

**Response 200**

```json
{
  "data": {
    "last_call_buffer": 15,
    "allow_feriados": false,
    "timezone": "America/Argentina/Buenos_Aires",
    "current_time": "2026-03-20T13:20:00-03:00"
  }
}
```

### `PUT /api/demo-settings`

Actualiza la configuración de demo persistida en caché.

**Request**

```json
{
  "last_call_buffer": 30,
  "allow_feriados": false
}
```

**Response 200**

```json
{
  "message": "Configuracion demo actualizada correctamente.",
  "data": {
    "last_call_buffer": 30,
    "allow_feriados": false,
    "timezone": "America/Argentina/Buenos_Aires",
    "current_time": "2026-03-20T13:20:00-03:00"
  }
}
```

### `GET /api/availability?date=YYYY-MM-DD&people=N`

Devuelve únicamente los horarios realmente reservables para una fecha y cantidad de personas.

Este endpoint ya contempla:

- horario operativo según día
- buffer mínimo de anticipación
- duración fija de 2 horas
- disponibilidad real por ubicación
- feriados configurables
- límite de hasta 3 mesas

**Ejemplo**

```text
GET /api/availability?date=2026-03-21&people=4
```

**Response 200**

```json
{
  "date": "2026-03-21",
  "requested_people": 4,
  "available_slots": [
    "22:00",
    "22:30",
    "23:00",
    "23:30",
    "00:00"
  ],
  "message": "Horarios disponibles calculados exitosamente."
}
```

### `POST /api/reservations`

Crea una reserva y devuelve el comprobante operativo/público que usa el frontend.

**Request**

```json
{
  "customer_email": "cliente@mail.com",
  "reservation_date": "2026-03-21",
  "reservation_time": "22:30",
  "people_count": 4
}
```

**Response 201**

```json
{
  "message": "Tu mesa ya está confirmada.",
  "data": {
    "id": 12,
    "customer_email": "cliente@mail.com",
    "people_count": 4,
    "reservation_date": "2026-03-21",
    "start_time": "22:30:00",
    "end_time": "00:30:00",
    "location_id": 1,
    "location": {
      "id": 1,
      "code": "A"
    },
    "tables": [
      {
        "id": 3,
        "number": "A3",
        "capacity": 4
      }
    ]
  },
  "meta": {
    "reservation_code": "A210301"
  }
}
```

**Errores esperables**

- `409 Conflict`: no hay disponibilidad real para ese horario
- `422 Unprocessable Entity`: request inválido o fuera de reglas
- `500 Internal Server Error`: error inesperado

**Ejemplo de conflicto**

```json
{
  "message": "No se pudo completar la reserva",
  "error": "No hay disponibilidad para la cantidad de personas solicitada en este horario."
}
```

### `GET /api/occupancy?date=YYYY-MM-DD`

Devuelve la lectura operativa usada por la pantalla `/occupancy`.

Incluye:

- reservas de esa fecha
- código corto de reserva
- sección y ubicación
- mesas ocupadas explícitas
- catálogo completo de mesas para pintar el timeline

**Ejemplo**

```text
GET /api/occupancy?date=2026-03-20
```

**Response 200**

```json
{
  "date": "2026-03-20",
  "reservations": [
    {
      "reservation_id": 12,
      "reservation_code": "A200301",
      "customer_email": "cliente@mail.com",
      "people_count": 4,
      "reservation_date": "2026-03-20",
      "start_time": "20:30:00",
      "end_time": "22:30:00",
      "location_id": 1,
      "location_code": "A",
      "section_id": 1,
      "section_name": "Adentro",
      "tables_occupied": "A3,A4",
      "total_reserved_capacity": 8
    }
  ],
  "all_tables": [
    {
      "table_id": 1,
      "table_number": "A1",
      "capacity": 2,
      "location_id": 1,
      "location_code": "A",
      "section_id": 1,
      "section_name": "Adentro"
    }
  ]
}
```

### Notas de integración

- El frontend envía siempre `Accept: application/json`.
- Si se prueba la API manualmente, conviene enviar también ese header para evitar redirects HTML de Laravel en errores de validación.
- El endpoint de ocupación cumple la consigna de obtener el listado operativo desde una única consulta SQL optimizada para reservas, complementada con una consulta adicional del catálogo de mesas para construir el timeline visual.

---

## Seeders de Demo

El seeder principal ya no carga unos pocos ejemplos aislados. Ahora genera una agenda mucho más representativa para la demo:

- próximos 7 días completos desde la fecha actual
- distintos turnos según el día de la semana
- reservas distribuidas entre ubicaciones A, B, C y D
- casos con una mesa, dos mesas y combinaciones válidas
- casos de sábado noche cruzando medianoche

Esto permite demostrar mejor:

- el algoritmo de asignación
- la vista operativa
- el buscador de reservas
- los casos de madrugada y mesas combinadas

El archivo responsable de esta carga es:

- `database/seeders/ReservationSeeder.php`

---

## Instalación y Despliegue con Docker

### PowerShell / Windows

Importante: en PowerShell no conviene usar `./vendor/bin/sail ...` porque el wrapper de Sail depende de `bash` y puede fallar con rutas estilo `P:\...`. Para terminal de Windows, usar directamente `docker compose` y `docker compose exec`, que es el flujo validado en este proyecto.

1. Clonar el repositorio y copiar el entorno base:
```powershell
Copy-Item .env.example .env
```

2. Instalar dependencias PHP si `vendor` no estuviera presente o si faltaran paquetes de desarrollo:
```powershell
docker run --rm -v "${PWD}:/var/www/html" -w /var/www/html laravelsail/php84-composer:latest composer install
```

3. Levantar los contenedores:
```powershell
docker compose up -d --build
```

4. Generar la key de la aplicación:
```powershell
docker compose exec -T laravel.test php artisan key:generate
```

5. Instalar dependencias frontend y compilar assets:
```powershell
docker compose exec -T laravel.test npm install
docker compose exec -T laravel.test npm run build
```

6. Crear el enlace público de storage:
```powershell
docker compose exec -T laravel.test php artisan storage:link
```

7. Ejecutar migraciones y seeders:
```powershell
docker compose exec -T laravel.test php artisan migrate:fresh --seed
```

8. Abrir la aplicación:
```text
http://localhost
```

### Comandos útiles en PowerShell

```powershell
docker compose ps
docker compose logs -f laravel.test
docker compose down
```

### Nota sobre Sail

Si el proyecto se ejecuta desde WSL2 o Git Bash, `./vendor/bin/sail ...` puede funcionar normalmente. Para PowerShell puro en Windows, la opción robusta y recomendada para esta entrega es usar `docker compose ...`.

### 🐳 Credenciales de Docker y Base de Datos (Tests y Local)

El entorno incluye servicios configurados mediante `docker-compose.yml`. Las credenciales necesarias para conectar clientes SQL o para ejecutar entornos de pruebas ya se encuentran definidas en el archivo `.env.example` y se sincronizan con los contenedores.

**Base de Datos Principal:**
- **Host:** `127.0.0.1` o `localhost` (Puerto: `3306`)
- **Database:** `msi_reservations`
- **Username:** `sail`
- **Password:** `password`

**Base de Datos de Testing:**
- **Host:** `127.0.0.1` o `localhost` (Puerto: `3306`)
- **Database:** `testing`
- **Username:** `sail`
- **Password:** `password`

*Nota: Para acceder desde el anfitrión local hacia los contenedores de Sail, la IP de conexión debe ser `127.0.0.1`, pero dentro de la red del contenedor las variables `DB_HOST` y `DB_TESTING_HOST` están fijadas en `mysql`.*

###  Ejecución de Pruebas y Análisis Estático

Para validar el sistema desde PowerShell/Windows:

1. Ejecutar los tests:
```powershell
docker compose exec -T laravel.test php artisan test
```

2. Verificar análisis estático con PHPStan/Larastan:
```powershell
docker compose exec -T laravel.test ./vendor/bin/phpstan analyse
```

3. Si `phpstan` no estuviera disponible en `vendor/bin`, reinstalar dependencias con dev packages:
```powershell
docker compose exec -T laravel.test composer install
```

---

##  Posibles Mejoras Futuras

- **Best Fit por ubicación:** Como evolución natural del algoritmo actual, sería recomendable elegir dentro de cada ubicación la mesa individual o combinación de mesas que deje el menor excedente de capacidad posible. Esto evitaría, por ejemplo, asignar una mesa de 6 a una reserva de 2 personas si hay una mesa de 2 o 4 disponible.
- **Optimización de ocupación del salón:** Esa mejora permitiría preservar mejor las mesas chicas para futuras parejas o grupos pequeños, y reducir el uso innecesario de mesas grandes.
- **Razón por la que no se implementó en esta entrega:** Se decidió no incorporar esa heurística adicional para mantener una interpretación estricta del requerimiento original, que prioriza la asignación "por orden" de ubicación y la posibilidad de unir hasta 3 mesas, sin exigir explícitamente una estrategia de optimización fina dentro de cada ubicación.
