<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

use App\Models\Location;
use App\Models\Reservation;
use App\Models\Section;
use App\Models\Table;
use Carbon\Carbon;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

// Use SQLite for benchmarking
putenv('DB_CONNECTION=sqlite');
putenv('DB_DATABASE='.__DIR__.'/database/database.sqlite');
Config::set('database.default', 'sqlite');
Config::set('database.connections.sqlite.database', __DIR__.'/database/database.sqlite');
Artisan::call('migrate:fresh');

// Reset DB
DB::statement('PRAGMA foreign_keys = OFF;');
DB::table('reservation_table')->truncate();
DB::table('reservations')->truncate();
DB::table('tables')->truncate();
DB::table('locations')->truncate();
DB::table('sections')->truncate();
DB::statement('PRAGMA foreign_keys = ON;');

// Setup test data
$section = Section::create(['name' => 'Main']);
$location = Location::create(['code' => 'A', 'section_id' => $section->id]);

for ($i = 1; $i <= 50; $i++) {
    Table::create(['number' => "A{$i}", 'capacity' => 2, 'location_id' => $location->id]);
}

$tables = Table::all();

$dateStr = '2025-01-01';
$start = Carbon::parse("$dateStr 20:00");
$end = Carbon::parse("$dateStr 22:00");

// Create 500 reservations, each with 2 tables
for ($i = 1; $i <= 500; $i++) {
    $reservation = Reservation::create([
        'customer_email' => "user{$i}@test.com",
        'people_count' => 4,
        'reservation_date' => $dateStr,
        'start_time' => '19:00:00',
        'end_time' => '21:00:00',
        'location_id' => $location->id,
    ]);

    // Attach 2 random unique tables
    $randomTables = $tables->random(2)->pluck('id');
    $reservation->tables()->attach($randomTables);
}

// Ensure database query log is enabled
DB::enableQueryLog();

$previousDateStr = '2024-12-31';
$startDateStr = $dateStr;
$endDateStr = $dateStr;

// Run it once to warm up the cache
Reservation::where('location_id', $location->id)
    ->whereIn('reservation_date', array_unique([$previousDateStr, $startDateStr, $endDateStr]))
    ->get()
    ->filter(function ($reservation) use ($start, $end) {
        $existingStart = Carbon::parse($reservation->reservation_date->toDateString().' '.$reservation->start_time);
        $existingEnd = Carbon::parse($reservation->reservation_date->toDateString().' '.$reservation->end_time);
        if ($existingEnd->lessThan($existingStart)) {
            $existingEnd->addDay();
        }

        return max($start, $existingStart) < min($end, $existingEnd);
    })
    ->flatMap(function ($reservation) {
        return $reservation->tables->pluck('id');
    })
    ->unique();

DB::flushQueryLog();

$startTime = microtime(true);

$unavailableTableIds = Reservation::where('location_id', $location->id)
    ->whereIn('reservation_date', array_unique([$previousDateStr, $startDateStr, $endDateStr]))
    ->get()
    ->filter(function ($reservation) use ($start, $end) {
        $existingStart = Carbon::parse($reservation->reservation_date->toDateString().' '.$reservation->start_time);
        $existingEnd = Carbon::parse($reservation->reservation_date->toDateString().' '.$reservation->end_time);

        if ($existingEnd->lessThan($existingStart)) {
            $existingEnd->addDay();
        }

        return max($start, $existingStart) < min($end, $existingEnd);
    })
    ->flatMap(function ($reservation) {
        return $reservation->tables->pluck('id');
    })
    ->unique();

$endTime = microtime(true);
$executionTime = ($endTime - $startTime) * 1000; // in milliseconds

$queries = DB::getQueryLog();
$queryCount = count($queries);

echo "Benchmark Results:\n";
echo 'Execution Time: '.round($executionTime, 2)." ms\n";
echo 'Query Count: '.$queryCount."\n";
echo 'Unavailable Tables Count: '.$unavailableTableIds->count()."\n";
