<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CancelUnpaidBookings extends Command
{
    protected $signature = 'bookings:cancel-unpaid';
    protected $description = 'Cancel bookings that have not been paid within 15 minutes of creation';

    public function handle()
    {
        $expirationTime = Carbon::now()->subMinutes(15);

        $expiredBookings = DB::table('bookings')
            ->where('payment_status', 'pending')
            ->whereNull('scanned_at')
            ->where('created_at', '<', $expirationTime)
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->get();

        $count = 0;
        $affectedSpaces = [];
        foreach ($expiredBookings as $booking) {
            DB::table('bookings')
                ->where('id', $booking->id)
                ->update(['status' => 'cancelled', 'updated_at' => Carbon::now()]);

            if ($booking->slot_id) {
                DB::table('parking_slots')
                    ->where('id', $booking->slot_id)
                    ->update(['status' => 'available', 'updated_at' => Carbon::now()]);
            }

            if ($booking->parking_space_id) {
                $affectedSpaces[$booking->parking_space_id] = true;
            }
            $count++;
        }

        foreach (array_keys($affectedSpaces) as $spaceId) {
            $available = DB::table('parking_slots')
                ->where('parking_space_id', $spaceId)
                ->where('status', 'available')
                ->count();
            DB::table('parking_spaces')->where('id', $spaceId)->update([
                'available_slots' => $available,
                'updated_at' => Carbon::now(),
            ]);
        }

        $this->info("Cancelled {$count} unpaid bookings.");
    }
}
