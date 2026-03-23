<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Section;
use App\Models\Table;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationOverlapTest extends TestCase
{
    use RefreshDatabase;

    public function test_sunday_early_booking_is_blocked_by_saturday_night_booking(): void
    {
        $section = Section::create(['name' => 'Adentro']);
        $location = Location::create(['code' => 'A', 'section_id' => $section->id]);
        Table::create(['number' => 'A1', 'capacity' => 4, 'location_id' => $location->id]);

        $nextSaturday = Carbon::parse('next Saturday');
        $saturdayDate = $nextSaturday->toDateString();
        $sundayDate = $nextSaturday->copy()->addDay()->toDateString();

        // 1. Book Saturday 23:30 to 01:30 (Sunday)
        $responseSaturday = $this->postJson('/api/reservations', [
            'email' => 'saturday@example.com',
            'people_count' => 4,
            'date' => $saturdayDate,
            'time' => '23:30',
        ]);
        $responseSaturday->assertStatus(201);

        // 2. Try booking Sunday at 00:00 (should be blocked as it overlaps with 23:30 - 01:30)
        $responseSunday = $this->postJson('/api/reservations', [
            'email' => 'sunday@example.com',
            'people_count' => 4,
            'date' => $sundayDate,
            'time' => '00:00',
        ]);

        // This fails if the bug is present, meaning it creates the reservation when it shouldn't
        $responseSunday->assertStatus(409);
    }
}
