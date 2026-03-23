# Query Optimization - Punto 4 (Nivel Senior)

## Objetivo
El requerimiento número 4 exige el diseño de una **única consulta SQL** (Raw SQL) para obtener la disponibilidad, cruzando datos de Reservas, Ubicaciones (A, B, C, D), Secciones (Adentro, Patio, Terraza VIP) y el estado de las Mesas.

Para cumplir con este requisito de manera óptima, se ha diseñado una estructura relacional sólida y se aprovecha el motor de MySQL 8 utilizando *Aggregations* y *Joins* precisos.

## La Consulta SQL Óptima

La siguiente consulta devuelve todas las reservas de una fecha específica (`?`), calculando dinámicamente cuántas mesas y qué capacidad total se asignó a cada reserva, cruzando la información con la ubicación y sección del restaurante.

```sql
SELECT
    r.id AS reservation_id,
    r.customer_email,
    r.people_count,
    r.reservation_date,
    r.start_time,
    r.end_time,
    l.code AS location_code,
    s.name AS section_name,
    COUNT(t.id) AS assigned_tables_count,
    SUM(t.capacity) AS total_assigned_capacity,
    GROUP_CONCAT(t.number ORDER BY t.number ASC SEPARATOR ', ') AS table_numbers
FROM reservations r
INNER JOIN locations l ON r.location_id = l.id
INNER JOIN sections s ON l.section_id = s.id
LEFT JOIN reservation_table rt ON r.id = rt.reservation_id
LEFT JOIN tables t ON rt.table_id = t.id
WHERE r.reservation_date = ?  -- El índice compuesto en 'reservations' (reservation_date, location_id) acelera este filtro.
GROUP BY
    r.id,
    r.customer_email,
    r.people_count,
    r.reservation_date,
    r.start_time,
    r.end_time,
    l.code,
    s.name
ORDER BY r.start_time ASC, l.code ASC;
```

## Justificación y Optimización (Seniority)

1. **Uso de Índices (`Index`):**
   - En la migración de `reservations`, se creó un índice compuesto: `$table->index(['reservation_date', 'location_id']);`. Esto permite que el filtro primario (`WHERE r.reservation_date = ?`) no escanee toda la tabla (*Full Table Scan*), sino que acceda directamente a las reservas del día, haciendo la consulta **O(log N)** en la búsqueda inicial.
2. **`GROUP_CONCAT` y `SUM` (Agregación SQL):**
   - En lugar de traer filas duplicadas por cada mesa asignada a una misma reserva (y luego tener que agruparlas iterando arreglos en PHP), delegamos la carga computacional al motor de base de datos.
   - `GROUP_CONCAT` unifica los números de mesa en un solo string (ej. `"12, 13"`).
   - `SUM(t.capacity)` calcula la capacidad real que el sistema bloqueó para ese cliente.
3. **Estrategia de `JOIN`s:**
   - Utilizamos `INNER JOIN` para `locations` y `sections` porque es obligatorio que toda reserva tenga una ubicación definida.
   - Utilizamos `LEFT JOIN` para `reservation_table` y `tables` previendo casos borde donde, por algún error de concurrencia, una reserva quede insertada sin mesas, evitando que la fila entera desaparezca del reporte y permitiendo a auditoría detectar la anomalía.
4. **Reducción de Latencia (Single Query):**
   - El ORM de Eloquent (Laravel) suele resolver este tipo de relaciones usando el problema de **N+1 Queries** (una query para la reserva, y N queries para buscar sus mesas). Al escribir esto en Raw SQL, garantizamos **un solo viaje de red (1 Round-Trip Time - RTT)** hacia el servidor de base de datos, lo que resulta crítico en picos de tráfico (ej: Viernes a la noche).
