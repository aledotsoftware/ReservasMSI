<?php

namespace App\Services;

use App\DTOs\ReservationDTO;
use App\Exceptions\ReservationUnavailableException;
use App\Models\Location;
use App\Models\Reservation;
use App\Models\Table;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class ReservationService
{
    public function normalizeRequestedDateTime(string $date, string $time): Carbon
    {
        $timezone = config('app.reservation_timezone');
        $startDateTime = Carbon::createFromFormat('Y-m-d H:i', "{$date} {$time}", $timezone);

        if ($startDateTime->dayOfWeek === 6 && $startDateTime->format('H:i') < '02:00') {
            $startDateTime->addDay();
        }

        return $startDateTime;
    }

    public function availableSlotsForDate(string $date, int $peopleCount): array
    {
        $timezone = config('app.reservation_timezone');
        $dateCarbon = Carbon::createFromFormat('Y-m-d', $date, $timezone)->startOfDay();

        if (! filter_var(config('app.allow_feriados', false), FILTER_VALIDATE_BOOLEAN) && $this->isHoliday($dateCarbon)) {
            return [];
        }

        $windows = $this->operatingWindowsForDate($dateCarbon);
        $now = Carbon::now($timezone)->addMinutes((int) config('app.last_call_buffer', 15));
        $slots = [];

        foreach ($windows as $window) {
            $cursor = $window['start']->copy();

            while ($cursor->copy()->addHours(2)->lessThanOrEqualTo($window['end'])) {
                if ($cursor->greaterThanOrEqualTo($now) && $this->canAccommodate($cursor, $cursor->copy()->addHours(2), $peopleCount)) {
                    $slots[] = $cursor->format('H:i');
                }

                $cursor->addMinutes(30);
            }
        }

        return array_values(array_unique($slots));
    }

    public function createReservation(ReservationDTO $dto): Reservation
    {
        $startDateTime = $this->normalizeRequestedDateTime($dto->date, $dto->time);
        $endDateTime = $startDateTime->copy()->addHours(2);

        // Calculate overlapping dynamically.
        // Handles the Saturday shift correctly: e.g. Saturday 23:30 -> Sunday 01:30.
        // The start_time and end_time will just store the times, but the date logic
        // for overlap might need to account for crossing midnight.
        // If a reservation starts on Saturday 23:30 and ends on Sunday 01:30,
        // a Sunday 12:00 reservation won't overlap because 01:30 is before 12:00.

        // Generate a lock key to avoid race conditions for the entire date.
        // E.g. User A requests 20:00, User B requests 20:15.
        // Both read the same availability. Locking the day prevents this overlap bug entirely.
        $lockKey = "reservation_lock_{$dto->date}";

        $lock = Cache::lock($lockKey, 10); // 10 seconds lock

        if (! $lock->get()) {
            throw new ReservationUnavailableException('El sistema está procesando muchas solicitudes. Intente nuevamente en unos segundos.');
        }

        try {
            // Find available tables
            $assignedData = $this->assignTables($startDateTime, $endDateTime, $dto->peopleCount);

            if (! $assignedData) {
                throw new ReservationUnavailableException('No hay disponibilidad para la cantidad de personas solicitada en este horario.');
            }

            // Create Reservation
            $reservation = Reservation::create([
                'customer_email' => $dto->email,
                'people_count' => $dto->peopleCount,
                'reservation_date' => $dto->date,
                'start_time' => $startDateTime->toTimeString(),
                'end_time' => $endDateTime->toTimeString(), // Note: crossing midnight means end_time < start_time
                'location_id' => $assignedData['location_id'],
            ]);

            // Attach tables
            $reservation->tables()->attach($assignedData['table_ids']);

            return $reservation;

        } finally {
            $lock->release();
        }
    }

    public function reservationCode(Reservation $reservation): string
    {
        $locationCode = $reservation->location?->code ?? 'X';
        $dailySequence = Reservation::query()
            ->where('location_id', $reservation->location_id)
            ->whereDate('reservation_date', $reservation->reservation_date)
            ->where('id', '<=', $reservation->id)
            ->count();

        return sprintf(
            '%s%s%02d',
            $locationCode,
            $reservation->reservation_date->format('dm'),
            $dailySequence
        );
    }

    private function canAccommodate(Carbon $start, Carbon $end, int $peopleCount): bool
    {
        return $this->assignTables($start, $end, $peopleCount) !== null;
    }

    private function operatingWindowsForDate(Carbon $date): array
    {
        $dayOfWeek = $date->dayOfWeek;

        if ($dayOfWeek >= 1 && $dayOfWeek <= 5) {
            return [[
                'start' => $date->copy()->setTime(10, 0),
                'end' => $date->copy()->addDay()->setTime(0, 0),
            ]];
        }

        if ($dayOfWeek === 6) {
            return [[
                'start' => $date->copy()->setTime(22, 0),
                'end' => $date->copy()->addDay()->setTime(2, 0),
            ]];
        }

        return [[
            'start' => $date->copy()->setTime(12, 0),
            'end' => $date->copy()->setTime(16, 0),
        ]];
    }

    private function isHoliday(Carbon $date): bool
    {
        $holidays = collect(Cache::get('demo_settings.holiday_dates', Cache::get('demo_settings', [])['holiday_dates'] ?? []))
            ->filter()
            ->map(fn ($value) => Carbon::parse($value, config('app.reservation_timezone'))->format('Y-m-d'))
            ->all();

        return in_array($date->format('Y-m-d'), $holidays, true);
    }

    private function assignTables(Carbon $start, Carbon $end, int $peopleCount): ?array
    {
        // Get all locations ordered by priority: A, B, C, D
        $locations = Location::orderBy('code')->get();
        $startTime = $start->toTimeString();
        $endTime = $end->toTimeString();

        $startDateStr = $start->toDateString();
        $endDateStr = $end->toDateString();
        $previousDateStr = $start->copy()->subDay()->toDateString();

        $locationIds = $locations->pluck('id');

        // ⚡ PERFORMANCE OPTIMIZATION: Fetch all relevant reservations and tables in one go
        // Use with('tables') to eager load the relationship and prevent N+1 queries.
        $dates = array_unique([$previousDateStr, $startDateStr, $endDateStr]);
        $allRelevantReservations = Reservation::with('tables')
            ->whereIn('location_id', $locationIds)
            ->where(function ($query) use ($dates) {
                foreach ($dates as $date) {
                    $query->orWhereDate('reservation_date', $date);
                }
            })
            ->get();

        // Pre-filter overlapping tables across all reservations
        $allUnavailableTableIds = $allRelevantReservations->filter(function ($reservation) use ($start, $end) {
            // Reconstruct exact carbon datetimes for existing reservation
            $existingStart = $this->normalizeRequestedDateTime(
                $reservation->reservation_date->toDateString(),
                substr($reservation->start_time, 0, 5)
            );
            $existingEnd = $this->normalizeRequestedDateTime(
                $reservation->reservation_date->toDateString(),
                substr($reservation->end_time, 0, 5)
            );

            if ($existingEnd->lessThan($existingStart)) {
                // It crosses midnight, add 1 day to end time
                $existingEnd->addDay();
            }

            // Check overlap: max(start1, start2) < min(end1, end2)
            return max($start, $existingStart) < min($end, $existingEnd);
        })->flatMap(function ($reservation) {
            return $reservation->tables->pluck('id');
        })->unique()->toArray();

        // Fetch all tables grouped by location
        $allTablesByLocation = Table::whereIn('location_id', $locationIds)
            ->orderBy('number')
            ->get()
            ->groupBy('location_id');

        foreach ($locations as $location) {
            // Negative Availability cache (ttl = 60s)
            $cacheKey = "availability_{$location->id}_{$startDateStr}_{$startTime}_{$endTime}_{$peopleCount}";
            $cachedResult = Cache::get($cacheKey);

            if ($cachedResult === false) {
                continue;
            }

            // Filter tables in memory for this specific location
            $availableTables = collect($allTablesByLocation->get($location->id, []))
                ->whereNotIn('id', $allUnavailableTableIds)
                ->values();

            // Try to find a single table or combine up to 3 tables
            $tablesCount = $availableTables->count();
            if ($tablesCount === 0) {
                continue; // Next location
            }

            // 1 Table
            foreach ($availableTables as $t1) {
                if ($t1->capacity >= $peopleCount) {
                    return [
                        'location_id' => $location->id,
                        'table_ids' => [$t1->id],
                    ];
                }
            }

            // 2 Tables (adjacent / contiguous numbers preferred if possible)
            // We just iterate linearly as they are ordered by number
            for ($i = 0; $i < $tablesCount - 1; $i++) {
                for ($j = $i + 1; $j < $tablesCount; $j++) {
                    $t1 = $availableTables[$i];
                    $t2 = $availableTables[$j];
                    if ($t1->capacity + $t2->capacity >= $peopleCount) {
                        return [
                            'location_id' => $location->id,
                            'table_ids' => [$t1->id, $t2->id],
                        ];
                    }
                }
            }

            // 3 Tables
            for ($i = 0; $i < $tablesCount - 2; $i++) {
                for ($j = $i + 1; $j < $tablesCount - 1; $j++) {
                    for ($k = $j + 1; $k < $tablesCount; $k++) {
                        $t1 = $availableTables[$i];
                        $t2 = $availableTables[$j];
                        $t3 = $availableTables[$k];
                        if ($t1->capacity + $t2->capacity + $t3->capacity >= $peopleCount) {
                            return [
                                'location_id' => $location->id,
                                'table_ids' => [$t1->id, $t2->id, $t3->id],
                            ];
                        }
                    }
                }
            }

            // If we exhaust combinations for this location, cache the miss.
            Cache::put($cacheKey, false, 60);
        }

        return null; // Could not fit in any location
    }
}
