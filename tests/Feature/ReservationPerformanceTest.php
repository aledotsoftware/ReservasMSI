<?php

namespace Tests\Feature;

use App\DTOs\ReservationDTO;
use App\Models\Location;
use App\Models\Reservation;
use App\Models\Section;
use App\Models\Table;
use App\Services\ReservationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReservationPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_assign_tables_performance(): void
    {
        // Create 50 locations to really amplify the N+1 loop issue
        $section = Section::create(['name' => 'Main']);
        for ($i = 1; $i <= 50; $i++) {
            $location = Location::create(['code' => 'L'.$i, 'section_id' => $section->id]);
            // Create 5 tables per location
            for ($t = 1; $t <= 5; $t++) {
                Table::create(['number' => 'T'.$i.'-'.$t, 'capacity' => 4, 'location_id' => $location->id]);
            }
        }

        // Create some overlapping reservations
        $date = Carbon::parse('next Friday');

        $locations = Location::all();
        foreach ($locations as $location) {
            $table = Table::where('location_id', $location->id)->first();
            $reservation = Reservation::create([
                'customer_email' => 'test@example.com',
                'people_count' => 2,
                'reservation_date' => $date->toDateString(),
                'start_time' => '19:00:00',
                'end_time' => '21:00:00',
                'location_id' => $location->id,
            ]);
            $reservation->tables()->attach($table->id);
        }

        DB::enableQueryLog();
        $startTime = microtime(true);

        $service = new ReservationService;
        $dto = new ReservationDTO($date->toDateString(), '20:00', 4, 'new@example.com');

        $service->createReservation($dto);

        $endTime = microtime(true);
        $queries = DB::getQueryLog();

        $timeMs = ($endTime - $startTime) * 1000;
        $queryCount = count($queries);

        echo "\nPerformance: {$timeMs} ms, {$queryCount} queries\n";

        // Assert we don't have N queries anymore (where N = number of locations)
        // With 50 locations, the unoptimized version would run 100+ queries (2 per location).
        // The optimized version should run roughly 5.
        $this->assertLessThan(10, $queryCount);
    }
}
