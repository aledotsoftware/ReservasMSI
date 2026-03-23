<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AvailabilityController extends Controller
{
    public function __construct(
        private readonly ReservationService $reservationService
    ) {}

    public function slots(Request $request)
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'people' => ['required', 'integer', 'min:1'],
        ]);

        return response()->json([
            'date' => $validated['date'],
            'requested_people' => (int) $validated['people'],
            'available_slots' => $this->reservationService->availableSlotsForDate(
                $validated['date'],
                (int) $validated['people']
            ),
            'message' => 'Horarios disponibles calculados exitosamente.',
        ]);
    }

    public function occupancy(Request $request)
    {
        $date = $request->query('date', date('Y-m-d'));

        $reservations = DB::select("
            SELECT
                r.id AS reservation_id,
                CONCAT(
                    l.code,
                    DATE_FORMAT(r.reservation_date, '%d%m'),
                    LPAD(
                        (
                            SELECT COUNT(*)
                            FROM reservations r2
                            WHERE r2.location_id = r.location_id
                              AND r2.reservation_date = r.reservation_date
                              AND r2.id <= r.id
                        ),
                        2,
                        '0'
                    )
                ) AS reservation_code,
                r.customer_email,
                r.people_count,
                r.reservation_date,
                r.start_time,
                r.end_time,
                l.id AS location_id,
                l.code AS location_code,
                s.id AS section_id,
                s.name AS section_name,
                GROUP_CONCAT(t.number) AS tables_occupied,
                SUM(t.capacity) AS total_reserved_capacity
            FROM
                reservations r
            JOIN
                locations l ON r.location_id = l.id
            JOIN
                sections s ON l.section_id = s.id
            JOIN
                reservation_table rt ON r.id = rt.reservation_id
            JOIN
                tables t ON rt.table_id = t.id
            WHERE
                r.reservation_date = ?
            GROUP BY
                r.id,
                l.id,
                s.id
            ORDER BY
                l.code ASC,
                r.start_time ASC;
        ", [$date]);

        $tables = DB::select('
            SELECT
                t.id AS table_id,
                t.number AS table_number,
                t.capacity,
                l.id AS location_id,
                l.code AS location_code,
                s.id AS section_id,
                s.name AS section_name
            FROM
                tables t
            JOIN
                locations l ON t.location_id = l.id
            JOIN
                sections s ON l.section_id = s.id
            ORDER BY
                l.code ASC,
                t.number ASC;
        ');

        return response()->json([
            'date' => $date,
            'reservations' => $reservations,
            'all_tables' => $tables,
        ]);
    }
}
