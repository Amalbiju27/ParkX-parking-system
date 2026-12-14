<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BookingFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed necessary data
        DB::table('vehicle_categories')->insert([
            'id' => 1,
            'name' => 'Car',
            'base_charge' => 40,
            'hourly_rate' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Create an owner user
        DB::table('users')->insert([
            'id' => 2,
            'name' => 'Owner User',
            'email' => 'owner@example.com',
            'password' => bcrypt('password'),
            'role' => 'owner',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('parking_spaces')->insert([
            'id' => 1,
            'owner_id' => 2,
            'name' => 'Main Street Parking',
            'location' => '123 Main St',
            'capacity' => 10,
            'available_slots' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('parking_slots')->insert([
            'id' => 1,
            'parking_space_id' => 1,
            'slot_number' => 'A1',
            'slot_type' => 'car',
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** @test */
    public function a_user_can_book_a_parking_slot()
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user);

        $response = $this->post('/user/book', [
            'parking_space_id' => 1,
            'slot_id' => 1,
            'vehicle_number' => 'ABC-1234',
            'vehicle_category_id' => 1,
            'booking_date' => now()->format('Y-m-d'),
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]);

        // Assert booking exists
        $this->assertDatabaseHas('bookings', [
            'user_id' => $user->id,
            'slot_id' => 1,
            'vehicle_number' => 'ABC-1234',
        ]);

        // Assert slot is now occupied
        $this->assertDatabaseHas('parking_slots', [
            'id' => 1,
            'status' => 'occupied',
        ]);

        $response->assertRedirect();
    }

    /** @test */
    public function a_regular_user_cannot_access_owner_dashboard()
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user);

        // Assuming /owner is the prefix for owner dashboard
        $response = $this->get('/owner');
        
        // Assert redirected or forbidden (depending on your middleware)
        $response->assertStatus(302); // Laravel usually redirects unauthorized roles
    }

    /** @test */
    public function a_user_can_search_for_parking_spaces()
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user);

        // The dashboard shows all spaces by default
        $response = $this->get('/user');

        $response->assertStatus(200);
        $response->assertSee('Main Street Parking');
    }

    /** @test */
    public function a_user_can_view_their_booking_history()
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user);

        // Create a booking with correct columns
        DB::table('bookings')->insert([
            'user_id' => $user->id,
            'parking_space_id' => 1,
            'slot_id' => 1,
            'vehicle_number' => 'HIST-999',
            'status' => 'confirmed',
            'booking_date' => now()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '10:00',
            'amount' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->get('/user');

        $response->assertStatus(200);
        $response->assertSee('HIST-999');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function paying_advance_booking_sets_expires_at_to_scheduled_end_time()
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user);

        $tomorrow = now()->addDay()->toDateString();
        $bookingId = DB::table('bookings')->insertGetId([
            'user_id' => $user->id,
            'parking_space_id' => 1,
            'slot_id' => 1,
            'vehicle_category_id' => 1,
            'vehicle_number' => 'ADV-101',
            'duration_hours' => 2,
            'amount' => 100,
            'status' => 'booked',
            'payment_status' => 'pending',
            'booking_date' => $tomorrow,
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'expires_at' => now()->addMinutes(15),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->post("/user/booking/{$bookingId}/pay");
        $response->assertRedirect('/user');

        $updated = DB::table('bookings')->where('id', $bookingId)->first();
        $this->assertEquals('paid', $updated->payment_status);
        $this->assertEquals($tomorrow . ' 12:00:00', $updated->expires_at);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function cancel_no_shows_respects_booking_date_for_future_bookings()
    {
        $user = User::factory()->create(['role' => 'user']);
        $tomorrow = now()->addDay()->toDateString();

        $futureBookingId = DB::table('bookings')->insertGetId([
            'user_id' => $user->id,
            'parking_space_id' => 1,
            'slot_id' => 1,
            'vehicle_number' => 'FUT-202',
            'status' => 'booked',
            'payment_status' => 'paid',
            'booking_date' => $tomorrow,
            'start_time' => '00:01:00',
            'end_time' => '01:01:00',
            'amount' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->artisan('bookings:cancel-no-shows')->assertExitCode(0);

        $this->assertDatabaseHas('bookings', [
            'id' => $futureBookingId,
            'status' => 'booked',
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function cancel_unpaid_does_not_cancel_checked_in_bookings()
    {
        $user = User::factory()->create(['role' => 'user']);

        $checkedInId = DB::table('bookings')->insertGetId([
            'user_id' => $user->id,
            'parking_space_id' => 1,
            'slot_id' => 1,
            'vehicle_number' => 'CHK-303',
            'status' => 'occupied',
            'payment_status' => 'pending',
            'scanned_at' => now()->subMinutes(5),
            'booking_date' => now()->toDateString(),
            'start_time' => now()->subMinutes(10)->format('H:i:s'),
            'end_time' => now()->addHour()->format('H:i:s'),
            'amount' => 50,
            'created_at' => now()->subMinutes(30),
            'updated_at' => now(),
        ]);

        $this->artisan('bookings:cancel-unpaid')->assertExitCode(0);

        $this->assertDatabaseHas('bookings', [
            'id' => $checkedInId,
            'status' => 'occupied',
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function mobile_ticket_displays_slot_number_instead_of_raw_id()
    {
        $user = User::factory()->create(['role' => 'user']);
        $bookingId = DB::table('bookings')->insertGetId([
            'user_id' => $user->id,
            'parking_space_id' => 1,
            'slot_id' => 1,
            'vehicle_number' => 'MOB-404',
            'ticket_number' => 'ABC123',
            'status' => 'booked',
            'payment_status' => 'paid',
            'booking_date' => now()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'amount' => 100,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->get("/ticket/{$bookingId}");
        $response->assertStatus(200);
        $response->assertSee('A1');
    }

}
