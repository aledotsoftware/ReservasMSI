<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\Reservation;
use App\Models\Section;
use App\Models\Table;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReservationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('reservation_table')->delete();
        Reservation::query()->delete();

        // Sections
        $sections = [
            'Adentro' => Section::firstOrCreate(['name' => 'Adentro']),
            'Patio' => Section::firstOrCreate(['name' => 'Patio']),
            'Terraza VIP' => Section::firstOrCreate(['name' => 'Terraza VIP']),
        ];

        // Locations mapped to sections
        $locationsData = [
            'A' => $sections['Adentro']->id,
            'B' => $sections['Adentro']->id,
            'C' => $sections['Patio']->id,
            'D' => $sections['Terraza VIP']->id,
        ];

        $locations = [];
        foreach ($locationsData as $code => $sectionId) {
            $locations[$code] = Location::firstOrCreate([
                'code' => $code,
            ], [
                'section_id' => $sectionId,
            ]);
        }

        // Tables for each location
        $tableConfigs = [
            // Tables for Location A
            'A' => [
                ['number' => 'A1', 'capacity' => 2],
                ['number' => 'A2', 'capacity' => 2],
                ['number' => 'A3', 'capacity' => 4],
                ['number' => 'A4', 'capacity' => 4],
                ['number' => 'A5', 'capacity' => 6],
            ],
            // Tables for Location B
            'B' => [
                ['number' => 'B1', 'capacity' => 2],
                ['number' => 'B2', 'capacity' => 4],
                ['number' => 'B3', 'capacity' => 6],
            ],
            // Tables for Location C
            'C' => [
                ['number' => 'C1', 'capacity' => 4],
                ['number' => 'C2', 'capacity' => 4],
                ['number' => 'C3', 'capacity' => 4],
                ['number' => 'C4', 'capacity' => 4],
            ],
            // Tables for Location D
            'D' => [
                ['number' => 'D1', 'capacity' => 2],
                ['number' => 'D2', 'capacity' => 6],
            ],
        ];

        $tablesMap = [];
        foreach ($tableConfigs as $locCode => $tables) {
            foreach ($tables as $t) {
                $table = Table::firstOrCreate([
                    'number' => $t['number'],
                ], [
                    'capacity' => $t['capacity'],
                    'location_id' => $locations[$locCode]->id,
                ]);
                $tablesMap[$t['number']] = $table;
            }
        }

        $today = Carbon::today(config('app.reservation_timezone', config('app.timezone')));

        $dailySchedules = [
            0 => [ // Sunday
                ['location' => 'A', 'start' => '12:00', 'tables' => ['A5'], 'email' => 'domingo.familia@mailinator.com', 'people' => 5],
                ['location' => 'B', 'start' => '12:30', 'tables' => ['B2'], 'email' => 'domingo.almuerzo@mailinator.com', 'people' => 4],
                ['location' => 'C', 'start' => '13:00', 'tables' => ['C1', 'C2'], 'email' => 'domingo.grupo@mailinator.com', 'people' => 8],
                ['location' => 'A', 'start' => '14:00', 'tables' => ['A3'], 'email' => 'domingo.tarde@mailinator.com', 'people' => 4],
            ],
            1 => [ // Monday
                ['location' => 'A', 'start' => '10:00', 'tables' => ['A1'], 'email' => 'lunes.apertura@mailinator.com', 'people' => 2],
                ['location' => 'A', 'start' => '12:00', 'tables' => ['A3'], 'email' => 'lunes.ejecutivo@mailinator.com', 'people' => 4],
                ['location' => 'B', 'start' => '13:30', 'tables' => ['B3'], 'email' => 'lunes.grupo@mailinator.com', 'people' => 6],
                ['location' => 'C', 'start' => '17:30', 'tables' => ['C2'], 'email' => 'lunes.merienda@mailinator.com', 'people' => 3],
                ['location' => 'D', 'start' => '20:00', 'tables' => ['D2'], 'email' => 'lunes.cena@mailinator.com', 'people' => 6],
                ['location' => 'A', 'start' => '21:30', 'tables' => ['A4'], 'email' => 'lunes.noche@mailinator.com', 'people' => 4],
            ],
            2 => [ // Tuesday
                ['location' => 'A', 'start' => '10:30', 'tables' => ['A2'], 'email' => 'martes.temprano@mailinator.com', 'people' => 2],
                ['location' => 'B', 'start' => '12:30', 'tables' => ['B2'], 'email' => 'martes.negocios@mailinator.com', 'people' => 4],
                ['location' => 'C', 'start' => '14:00', 'tables' => ['C3'], 'email' => 'martes.almuerzo@mailinator.com', 'people' => 4],
                ['location' => 'A', 'start' => '16:30', 'tables' => ['A5'], 'email' => 'martes.familia@mailinator.com', 'people' => 6],
                ['location' => 'C', 'start' => '19:00', 'tables' => ['C1', 'C4'], 'email' => 'martes.evento@mailinator.com', 'people' => 8],
                ['location' => 'D', 'start' => '21:00', 'tables' => ['D1'], 'email' => 'martes.pareja@mailinator.com', 'people' => 2],
            ],
            3 => [ // Wednesday
                ['location' => 'A', 'start' => '11:00', 'tables' => ['A1', 'A2'], 'email' => 'miercoles.desayuno@mailinator.com', 'people' => 4],
                ['location' => 'B', 'start' => '13:00', 'tables' => ['B1', 'B2'], 'email' => 'miercoles.reunion@mailinator.com', 'people' => 6],
                ['location' => 'C', 'start' => '15:30', 'tables' => ['C2'], 'email' => 'miercoles.tarde@mailinator.com', 'people' => 4],
                ['location' => 'A', 'start' => '18:00', 'tables' => ['A4'], 'email' => 'miercoles.after@mailinator.com', 'people' => 4],
                ['location' => 'D', 'start' => '20:30', 'tables' => ['D2'], 'email' => 'miercoles.vip@mailinator.com', 'people' => 5],
                ['location' => 'B', 'start' => '22:00', 'tables' => ['B3'], 'email' => 'miercoles.cierre@mailinator.com', 'people' => 6],
            ],
            4 => [ // Thursday
                ['location' => 'A', 'start' => '10:00', 'tables' => ['A3'], 'email' => 'jueves.brunch@mailinator.com', 'people' => 3],
                ['location' => 'B', 'start' => '12:00', 'tables' => ['B3'], 'email' => 'jueves.grupo@mailinator.com', 'people' => 5],
                ['location' => 'C', 'start' => '14:30', 'tables' => ['C1'], 'email' => 'jueves.terraza@mailinator.com', 'people' => 4],
                ['location' => 'A', 'start' => '17:45', 'tables' => ['A4'], 'email' => 'jueves.tarde@mailinator.com', 'people' => 4],
                ['location' => 'C', 'start' => '20:00', 'tables' => ['C2', 'C3'], 'email' => 'jueves.equipo@mailinator.com', 'people' => 8],
                ['location' => 'D', 'start' => '21:30', 'tables' => ['D2'], 'email' => 'jueves.chef@mailinator.com', 'people' => 6],
            ],
            5 => [ // Friday
                ['location' => 'A', 'start' => '10:00', 'tables' => ['A1'], 'email' => 'viernes.temprano@mailinator.com', 'people' => 2],
                ['location' => 'A', 'start' => '12:30', 'tables' => ['A5'], 'email' => 'viernes.familia@mailinator.com', 'people' => 6],
                ['location' => 'B', 'start' => '14:00', 'tables' => ['B2'], 'email' => 'viernes.almuerzo@mailinator.com', 'people' => 4],
                ['location' => 'C', 'start' => '18:00', 'tables' => ['C4'], 'email' => 'viernes.sunset@mailinator.com', 'people' => 4],
                ['location' => 'A', 'start' => '20:30', 'tables' => ['A3', 'A4'], 'email' => 'viernes.cumple@mailinator.com', 'people' => 8],
                ['location' => 'D', 'start' => '22:00', 'tables' => ['D2'], 'email' => 'viernes.premium@mailinator.com', 'people' => 6],
            ],
            6 => [ // Saturday
                ['location' => 'A', 'start' => '22:00', 'tables' => ['A5'], 'email' => 'sabado.opening@mailinator.com', 'people' => 6],
                ['location' => 'B', 'start' => '22:30', 'tables' => ['B2'], 'email' => 'sabado.primera@mailinator.com', 'people' => 4],
                ['location' => 'C', 'start' => '23:00', 'tables' => ['C1', 'C2'], 'email' => 'sabado.grupo@mailinator.com', 'people' => 8],
                ['location' => 'D', 'start' => '23:30', 'tables' => ['D2'], 'email' => 'sabado.noche@mailinator.com', 'people' => 6],
            ],
        ];

        foreach (range(0, 6) as $offset) {
            $date = $today->copy()->addDays($offset);
            $schedule = $dailySchedules[$date->dayOfWeek] ?? [];

            foreach ($schedule as $index => $reservationData) {
                $start = Carbon::createFromFormat(
                    'Y-m-d H:i',
                    $date->format('Y-m-d').' '.$reservationData['start'],
                    config('app.reservation_timezone', config('app.timezone'))
                );

                $reservation = Reservation::create([
                    'customer_email' => $this->datedEmail($reservationData['email'], $date, $index),
                    'people_count' => $reservationData['people'],
                    'reservation_date' => $date->toDateString(),
                    'start_time' => $start->format('H:i:s'),
                    'end_time' => $start->copy()->addHours(2)->format('H:i:s'),
                    'location_id' => $locations[$reservationData['location']]->id,
                ]);

                $reservation->tables()->attach(
                    collect($reservationData['tables'])
                        ->map(fn (string $tableNumber) => $tablesMap[$tableNumber]->id)
                        ->all()
                );
            }
        }
    }

    private function datedEmail(string $baseEmail, Carbon $date, int $index): string
    {
        [$local, $domain] = explode('@', $baseEmail);

        return sprintf('%s.%s.%d@%s', $local, $date->format('dm'), $index + 1, $domain);
    }
}
