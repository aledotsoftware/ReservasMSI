<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Section;
use App\Models\Table;
use Carbon\Carbon;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Ensure Redis logic doesn't fail tests if Redis isn't connected.
        // But if possible, tests should use real redis or mock it if needed.
        // For the scope of these test, we'll try to use real Redis.
    }

    public function test_saturday_night_cross_midnight_booking_does_not_block_sunday_noon(): void
    {
        // 1. Setup a basic location and table
        $section = Section::create(['name' => 'Adentro']);
        $location = Location::create(['code' => 'A', 'section_id' => $section->id]);
        Table::create(['number' => 'A1', 'capacity' => 4, 'location_id' => $location->id]);

        // Next Saturday
        $nextSaturday = Carbon::parse('next Saturday');
        $saturdayDate = $nextSaturday->toDateString();

        // Sunday
        $sundayDate = $nextSaturday->copy()->addDay()->toDateString();

        // 2. Book Saturday 23:30 to 01:30 (Sunday)
        $responseSaturday = $this->postJson('/api/reservations', [
            'email' => 'saturday@example.com',
            'people_count' => 4,
            'date' => $saturdayDate,
            'time' => '23:30',
        ]);

        $responseSaturday->assertStatus(201);

        // 3. Try booking Sunday at 12:00
        $responseSunday = $this->postJson('/api/reservations', [
            'email' => 'sunday@example.com',
            'people_count' => 4,
            'date' => $sundayDate,
            'time' => '12:00',
        ]);

        $responseSunday->assertStatus(201);
    }

    public function test_business_rule_allows_combining_up_to_3_tables_successfully(): void
    {
        $section = Section::create(['name' => 'Adentro']);
        $location = Location::create(['code' => 'B', 'section_id' => $section->id]);

        // Create 3 tables of capacity 2
        Table::create(['number' => 'B1', 'capacity' => 2, 'location_id' => $location->id]);
        Table::create(['number' => 'B2', 'capacity' => 2, 'location_id' => $location->id]);
        Table::create(['number' => 'B3', 'capacity' => 2, 'location_id' => $location->id]);

        $nextFriday = Carbon::parse('next Friday')->toDateString();

        // We try to book for 6 people. It will require all 3 tables of 2.
        $response = $this->postJson('/api/reservations', [
            'email' => '6people@example.com',
            'people_count' => 6,
            'date' => $nextFriday,
            'time' => '20:00',
        ]);

        $response->assertStatus(201);
    }

    public function test_business_rule_limit_of_3_tables_per_reservation(): void
    {
        $section = Section::create(['name' => 'Patio']);
        $location = Location::create(['code' => 'C', 'section_id' => $section->id]);

        // Create 4 tables of capacity 2
        Table::create(['number' => 'C1', 'capacity' => 2, 'location_id' => $location->id]);
        Table::create(['number' => 'C2', 'capacity' => 2, 'location_id' => $location->id]);
        Table::create(['number' => 'C3', 'capacity' => 2, 'location_id' => $location->id]);
        Table::create(['number' => 'C4', 'capacity' => 2, 'location_id' => $location->id]);

        $nextFriday = Carbon::parse('next Friday')->toDateString();

        // We try to book for 8 people. It would require 4 tables of 2.
        // The business rule allows a max of 3 tables combined.
        // So it should fail to find availability.
        $response = $this->postJson('/api/reservations', [
            'email' => '8people@example.com',
            'people_count' => 8,
            'date' => $nextFriday,
            'time' => '20:00',
        ]);

        $response->assertStatus(409)
            ->assertJsonPath('message', 'No se pudo completar la reserva')
            ->assertJsonPath('error', 'No hay disponibilidad para la cantidad de personas solicitada en este horario.');
    }

    public function test_concurrency_race_condition(): void
    {
        $section = Section::create(['name' => 'Adentro']);
        $location = Location::create(['code' => 'A', 'section_id' => $section->id]);

        // Only ONE table of capacity 2
        Table::create(['number' => 'A1', 'capacity' => 2, 'location_id' => $location->id]);

        $nextFriday = Carbon::parse('next Friday')->toDateString();

        // Ensure Redis logic is active. Since testing uses `array` or `database` cache driver locally by default,
        // the Cache::lock() method will still function synchronously.
        // For a true async race condition test in PHP we usually mock the lock or use Process.
        // But we can simulate a collision by mocking Cache::lock to return false on the second call.

        $mockLock = \Mockery::mock(Lock::class);
        $mockLock->shouldReceive('get')->andReturn(false); // Fails to acquire lock
        $mockLock->shouldReceive('release')->andReturn(true);

        // We only mock the specific call for the lock key, but it's easier to mock Cache facade
        // to return our mock lock ONLY when it's the second request.

        // First request: success
        $response1 = $this->postJson('/api/reservations', [
            'email' => 'user1@example.com',
            'people_count' => 2,
            'date' => $nextFriday,
            'time' => '20:00',
        ]);

        $response1->assertStatus(201);

        // Second request: We inject the mock to simulate another process already holding the lock
        Cache::shouldReceive('lock')
            ->once()
            ->andReturn($mockLock);

        $response2 = $this->postJson('/api/reservations', [
            'email' => 'user2@example.com',
            'people_count' => 2,
            'date' => $nextFriday,
            'time' => '20:00',
        ]);

        // Should fail because of the lock
        $response2->assertStatus(409)
            ->assertJsonPath('message', 'No se pudo completar la reserva')
            ->assertJsonPath('error', 'El sistema está procesando muchas solicitudes. Intente nuevamente en unos segundos.');

        // Cleanup mockery
        \Mockery::close();
    }

    public function test_business_rule_15_minute_buffer(): void
    {
        $section = Section::create(['name' => 'Terraza VIP']);
        $location = Location::create(['code' => 'D', 'section_id' => $section->id]);
        Table::create(['number' => 'D1', 'capacity' => 4, 'location_id' => $location->id]);

        // Suppose current time is next Friday 20:00:00
        $nextFriday = Carbon::parse('next Friday');
        Carbon::setTestNow($nextFriday->copy()->setTime(20, 0, 0));

        $today = $nextFriday->toDateString();

        // If we try to book for 20:10 (less than 15 minutes away), it should fail.
        $response = $this->postJson('/api/reservations', [
            'email' => 'too_late@example.com',
            'people_count' => 4,
            'date' => $today,
            'time' => '20:10',
        ]);

        $response->assertStatus(422);
        // It's a validation error
        $response->assertJsonValidationErrors(['time']);

        // Reset time
        Carbon::setTestNow();
    }

    public function test_cannot_book_on_holidays(): void
    {
        $section = Section::create(['name' => 'Adentro']);
        $location = Location::create(['code' => 'A', 'section_id' => $section->id]);
        Table::create(['number' => 'A1', 'capacity' => 4, 'location_id' => $location->id]);

        // Explicitly set the configuration to not allow holidays
        config(['app.allow_feriados' => false]);

        // Mock current time so 'today' rule doesn't fail
        $now = Carbon::parse('2024-12-01 10:00:00');
        Carbon::setTestNow($now);

        // Attempt to book on Christmas (12-25)
        $holidayDate = '2024-12-25';

        $response = $this->postJson('/api/reservations', [
            'email' => 'holiday@example.com',
            'people_count' => 4,
            'date' => $holidayDate,
            'time' => '20:00',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['date']);
        $response->assertJsonFragment(['date' => ['No se permiten reservas en días feriados.']]);

        // Reset time
        Carbon::setTestNow();
    }

    public function test_can_book_on_holidays_if_allowed(): void
    {
        $section = Section::create(['name' => 'Adentro']);
        $location = Location::create(['code' => 'A', 'section_id' => $section->id]);
        Table::create(['number' => 'A1', 'capacity' => 4, 'location_id' => $location->id]);

        // Explicitly set the configuration to allow holidays
        config(['app.allow_feriados' => true]);

        // Mock current time so 'today' rule doesn't fail
        $now = Carbon::parse('2024-12-01 10:00:00');
        Carbon::setTestNow($now);

        // Attempt to book on Christmas (12-25), ensuring valid time schedule
        // 2024-12-25 is a Wednesday. Valid shifts: Mon-Fri: 10:00 - 24:00
        $holidayDate = '2024-12-25';

        $response = $this->postJson('/api/reservations', [
            'email' => 'holiday_allowed@example.com',
            'people_count' => 4,
            'date' => $holidayDate,
            'time' => '20:00',
        ]);

        $response->assertStatus(201);

        // Reset time
        Carbon::setTestNow();
    }
}
