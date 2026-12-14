<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OwnerFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Setup Owner and Parking Space
        $this->owner = User::factory()->create(['role' => 'owner']);
        
        $this->category = DB::table('vehicle_categories')->insertGetId([
            'name' => 'Car',
            'base_charge' => 40,
            'hourly_rate' => 50,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->space = DB::table('parking_spaces')->insertGetId([
            'owner_id' => $this->owner->id,
            'name' => 'Owner Space',
            'location' => 'Business District',
            'capacity' => 10,
            'available_slots' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->slot = DB::table('parking_slots')->insertGetId([
            'parking_space_id' => $this->space,
            'slot_number' => 'O1',
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** @test */
    public function an_owner_can_record_a_manual_vehicle_entry()
    {
        $this->actingAs($this->owner);

        $response = $this->post('/owner/vehicle-entry', [
            'vehicle_number' => 'OWN-777',
            'category_id' => $this->category,
            'parking_space_id' => $this->space,
            'slot_id' => $this->slot,
            'start_time' => now()->toDateTimeString(),
            'end_time' => now()->addHours(2)->toDateTimeString(),
            'total_amount' => 100,
        ]);

        $this->assertDatabaseHas('vehicles', [
            'vehicle_number' => 'OWN-777',
            'status' => 'parked',
        ]);
        
        $response->assertRedirect();
    }

    /** @test */
    public function an_owner_can_process_vehicle_exit()
    {
        $this->actingAs($this->owner);

        // First enter
        $vehicleId = DB::table('vehicles')->insertGetId([
            'vehicle_number' => 'EXIT-123',
            'category_id' => $this->category,
            'parking_space_id' => $this->space,
            'slot_id' => $this->slot,
            'entry_time' => now()->subHours(2),
            'expected_exit_time' => now()->subHours(1),
            'status' => 'parked',
            'created_at' => now()->subHours(2),
        ]);

        $response = $this->post("/owner/vehicle-exit/{$vehicleId}/manual");

        $response->assertSessionMissing('error');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicleId,
            'status' => 'exited',
        ]);

        $response->assertRedirect();
    }

    /** @test */
    public function an_owner_can_view_the_receipt_printing_page()
    {
        $this->actingAs($this->owner);

        $vehicleId = DB::table('vehicles')->insertGetId([
            'vehicle_number' => 'RCP-123',
            'category_id' => $this->category,
            'parking_space_id' => $this->space,
            'slot_id' => $this->slot,
            'entry_time' => now(),
            'status' => 'parked',
            'created_at' => now(),
        ]);

        $response = $this->get("/owner/print-receipt/manual/{$vehicleId}");

        $response->assertStatus(200);
        $response->assertViewIs('owner.receipt.thermal');
        $response->assertSee('RCP-123');
    }

    /** @test */
    public function owner_dashboard_calculates_available_slots_correctly()
    {
        $this->actingAs($this->owner);

        // Current occupied: 0, Capacity: 10
        $response = $this->get('/owner');
        $response->assertSee('10'); // Total capacity
        $response->assertSee('10'); // Available slots

        // Occupy one slot
        DB::table('parking_slots')->where('id', $this->slot)->update(['status' => 'occupied']);

        $response = $this->get('/owner');
        // Available should be 9
        $response->assertSee('9');
    }

    /** @test */
    public function a_regular_user_cannot_access_owner_dashboard()
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($user);

        $response = $this->get('/owner');
        $response->assertStatus(302);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function owner_check_in_rejects_tomorrow_booking_as_too_early()
    {
        $user = User::factory()->create(['role' => 'user']);
        $this->actingAs($this->owner);

        $tomorrow = now()->addDay()->toDateString();
        $bookingId = DB::table('bookings')->insertGetId([
            'user_id' => $user->id,
            'parking_space_id' => $this->space,
            'slot_id' => $this->slot,
            'vehicle_number' => 'TMR-555',
            'ticket_number' => 'TMR555',
            'status' => 'booked',
            'payment_status' => 'paid',
            'booking_date' => $tomorrow,
            'start_time' => now()->format('H:i:s'),
            'end_time' => now()->addHours(2)->format('H:i:s'),
            'amount' => 100,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->postJson("/owner/booking/check-in/{$bookingId}");
        $response->assertStatus(200)
            ->assertJson(['status' => 'error']);
        $this->assertStringContainsString('Too early', $response->json('message'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function vehicle_exit_syncs_available_slots_without_exceeding_capacity()
    {
        $this->actingAs($this->owner);

        // Make total slots match capacity=10, with 1 occupied
        for ($i = 2; $i <= 10; $i++) {
            DB::table('parking_slots')->insert([
                'parking_space_id' => $this->space,
                'slot_number' => 'O' . $i,
                'status' => 'available',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $vehicleId = DB::table('vehicles')->insertGetId([
            'vehicle_number' => 'CAP-999',
            'category_id' => $this->category,
            'parking_space_id' => $this->space,
            'slot_id' => $this->slot,
            'entry_time' => now()->subHour(),
            'expected_exit_time' => now()->addHour(),
            'status' => 'parked',
            'created_at' => now()->subHour(),
        ]);

        DB::table('parking_slots')->where('id', $this->slot)->update(['status' => 'occupied']);

        $this->post("/owner/vehicle-exit/{$vehicleId}/manual");

        $space = DB::table('parking_spaces')->where('id', $this->space)->first();
        $this->assertEquals(10, $space->available_slots);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function get_slots_does_not_create_duplicate_slot_numbers()
    {
        $this->actingAs($this->owner);

        // Add S3 when O1 exists and capacity is 10
        DB::table('parking_slots')->insert([
            'parking_space_id' => $this->space,
            'slot_number' => 'S3',
            'status' => 'available',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->getJson("/owner/get-slots/{$this->space}");
        $response->assertStatus(200);

        $slotNumbers = collect($response->json())->pluck('slot_number')->toArray();
        $this->assertCount(10, $slotNumbers);
        $this->assertCount(10, array_unique($slotNumbers));
    }

}
