<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CancelExpiredBookings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'bookings:cancel-expired';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cancel bookings that are not paid or occupied within 15 minutes of creation';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $expiredBookings = \Illuminate\Support\Facades\DB::table('bookings')
            ->whereIn('status', ['booked', 'reserved'])
            ->where('payment_status', 'pending')
            ->whereNull('scanned_at')
            ->where('created_at', '<', now()->subMinutes(15))
            ->get();

        $affectedSpaces = [];
        foreach ($expiredBookings as $booking) {
            \Illuminate\Support\Facades\DB::table('bookings')
                ->where('id', $booking->id)
                ->update(['status' => 'cancelled', 'updated_at' => now()]);

            \Illuminate\Support\Facades\DB::table('parking_slots')
                ->where('id', $booking->slot_id)
                ->update(['status' => 'available', 'updated_at' => now()]);

            if ($booking->parking_space_id) {
                $affectedSpaces[$booking->parking_space_id] = true;
            }
        }

        foreach (array_keys($affectedSpaces) as $spaceId) {
            $available = \Illuminate\Support\Facades\DB::table('parking_slots')
                ->where('parking_space_id', $spaceId)
                ->where('status', 'available')
                ->count();
            \Illuminate\Support\Facades\DB::table('parking_spaces')->where('id', $spaceId)->update([
                'available_slots' => $available,
                'updated_at' => now(),
            ]);
        }

        $this->info(count($expiredBookings) . ' expired bookings cancelled.');
    }
}
