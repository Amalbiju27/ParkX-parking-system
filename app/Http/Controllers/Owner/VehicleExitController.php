<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

use App\Services\PricingService;

class VehicleExitController extends Controller
{
    protected $pricingService;

    public function __construct(PricingService $pricingService)
    {
        $this->pricingService = $pricingService;
    }

    // 1. Show the Exit Form with List of Parked Vehicles
    public function index()
    {
        $ownerId = Auth::id();

        // Fetch only 'parked' vehicles belonging to this owner
        $vehicles = DB::table('vehicles')
            ->join('parking_spaces', 'vehicles.parking_space_id', '=', 'parking_spaces.id')
            ->where('parking_spaces.owner_id', $ownerId)
            ->where('vehicles.status', 'parked')
            ->select('vehicles.*', 'parking_spaces.name as space_name')
            ->orderBy('vehicles.entry_time', 'desc')
            ->get();

        return view('owner.vehicle_exit.index', compact('vehicles'));
    }

    // 2. Process the Exit (Legacy Form Entry)
    public function exit(Request $request)
    {
        $request->validate([
            'vehicle_number' => 'required|string'
        ]);

        $ownerSpaceIds = DB::table('parking_spaces')
            ->where('owner_id', Auth::id())
            ->pluck('id')
            ->toArray();

        $vehicle = DB::table('vehicles')
            ->whereRaw('LOWER(vehicle_number) = ?', [strtolower(trim($request->vehicle_number))])
            ->whereIn('parking_space_id', $ownerSpaceIds)
            ->where('status', 'parked')
            ->first();

        if (!$vehicle) {
            return back()->with('error', 'Vehicle not found or is not currently parked.');
        }

        // Reroute to the new unified processor
        return $this->processExit($request, $vehicle->id, 'manual');
    }

    // 3. Unified Exit Processor (Handles Dashboard Card clicks)
    public function processExit(Request $request, $id, $type)
    {
        $ownerSpaceIds = DB::table('parking_spaces')
            ->where('owner_id', Auth::id())
            ->pluck('id')
            ->toArray();

        DB::beginTransaction();

        try {
            $now = Carbon::now();
            $baseCharge = 20; // Default fallback
            $hourlyRate = 20; // Default fallback
            $penaltyPerMinute = 2; // ₹2 flat per minute overstay
            
            // --- A. Process User Booking ($type === 'booking') ---
            if ($type === 'booking' && class_exists('\App\Models\Booking')) {
                $record = \App\Models\Booking::leftJoin('vehicle_categories', 'bookings.vehicle_category_id', '=', 'vehicle_categories.id')
                    ->where('bookings.id', $id)
                    ->whereIn('bookings.parking_space_id', $ownerSpaceIds)
                    ->select('bookings.*', 'vehicle_categories.base_charge', 'vehicle_categories.hourly_rate')
                    ->first();
                    
                if (!$record || !in_array($record->status, ['booked', 'occupied', 'parked', 'active'])) {
                    DB::rollback();
                    return back()->with('error', 'Booking not found or already completed.');
                }
                
                $baseCharge = $record->base_charge ?? $baseCharge;
                $hourlyRate = $record->hourly_rate ?? $hourlyRate;

                if (!empty($record->booking_date) && !empty($record->end_time)) {
                    $expectedExit = Carbon::parse($record->booking_date . ' ' . $record->end_time);
                    if (!empty($record->start_time)) {
                        $scheduledStart = Carbon::parse($record->booking_date . ' ' . $record->start_time);
                        if ($expectedExit->lessThanOrEqualTo($scheduledStart)) {
                            $expectedExit->addDay();
                        }
                    }
                    if (!empty($record->expires_at) && $record->payment_status === 'paid') {
                        $paidExpiry = Carbon::parse($record->expires_at);
                        if ($paidExpiry->greaterThan($expectedExit)) {
                            $expectedExit = $paidExpiry;
                        }
                    }
                } else {
                    $expectedExit = Carbon::parse($record->expires_at ?? Carbon::parse($record->created_at)->addHours((int) ($record->duration_hours ?? 1)));
                }

                $bookedHours = max(1, (int) ($record->duration_hours ?? 1));

                $standardFee = $this->pricingService->calculateFee($bookedHours, (float)$hourlyRate, (float)$baseCharge);
                $penalty = $this->pricingService->calculatePenalty($expectedExit, $now, (float)$penaltyPerMinute);
                $priorFine = (float) ($record->fine_amount ?? 0);
                
                $totalCharge = $this->pricingService->calculateTotalWithPenalty($standardFee, $penalty + $priorFine);
                
                DB::table('bookings')->where('id', $id)->update([
                    'status' => 'completed',
                    'amount' => $totalCharge,
                    'fine_amount' => $priorFine + $penalty,
                    'updated_at' => $now
                ]);
                
                if ($record->slot_id) {
                    DB::table('parking_slots')->where('id', $record->slot_id)->update([
                        'status' => 'available',
                        'updated_at' => $now,
                    ]);
                }

                $this->syncSpaceAvailability((int) $record->parking_space_id, $now);

                $overtimeMinutes = $penalty > 0 ? (int) round($expectedExit->diffInMinutes($now)) : 0;
                $message = $penalty > 0 
                    ? "Checkout successful with Penalty! Overtime: {$overtimeMinutes} mins. Total: ₹{$totalCharge}" 
                    : "Checkout successful. Total: ₹{$totalCharge}";

            } 
            // --- B. Process Manual Entry ($type === 'manual') ---
            else if ($type === 'manual') {
                $vehicle = DB::table('vehicles')
                    ->join('vehicle_categories', 'vehicles.category_id', '=', 'vehicle_categories.id')
                    ->where('vehicles.id', $id)
                    ->whereIn('vehicles.parking_space_id', $ownerSpaceIds)
                    ->select('vehicles.*', 'vehicle_categories.base_charge', 'vehicle_categories.hourly_rate')
                    ->first();

                if (!$vehicle || $vehicle->status !== 'parked') {
                    DB::rollback();
                    return back()->with('error', 'Vehicle record not found or already exited.');
                }
                
                $baseCharge = $vehicle->base_charge ?? $baseCharge;
                $hourlyRate = $vehicle->hourly_rate ?? $hourlyRate;
                $entryTime = Carbon::parse($vehicle->entry_time);
                
                $expectedExit = $vehicle->expected_exit_time 
                    ? Carbon::parse($vehicle->expected_exit_time) 
                    : $entryTime->copy()->addHour();
                    
                if (isset($vehicle->duration) && $vehicle->duration > 0) {
                    $bookedHours = (int) $vehicle->duration;
                } elseif ($expectedExit->greaterThan($entryTime)) {
                    $bookedHours = max(1, (int) ceil($entryTime->diffInMinutes($expectedExit) / 60));
                } else {
                    $bookedHours = 1;
                }
                
                $standardFee = $this->pricingService->calculateFee($bookedHours, (float)$hourlyRate, (float)$baseCharge);
                $penalty = $this->pricingService->calculatePenalty($expectedExit, $now, (float)$penaltyPerMinute);
                
                $totalCharge = $this->pricingService->calculateTotalWithPenalty($standardFee, $penalty);
                
                DB::table('vehicles')->where('id', $id)->update([
                    'exit_time' => $now,
                    'status'    => 'exited',
                    'charge'    => $totalCharge,
                    'penalty'   => $penalty, 
                    'updated_at'=> $now
                ]);
                
                if ($vehicle->slot_id) {
                    DB::table('parking_slots')->where('id', $vehicle->slot_id)->update([
                        'status' => 'available',
                        'updated_at' => $now,
                    ]);
                }

                $this->syncSpaceAvailability((int) $vehicle->parking_space_id, $now);

                $overtimeMinutes = $penalty > 0 ? (int) round($expectedExit->diffInMinutes($now)) : 0;
                $message = $penalty > 0 
                    ? "Vehicle exited with PENALTY! Overtime: {$overtimeMinutes} mins. Total Bill: ₹{$totalCharge}" 
                    : "Vehicle exited successfully. Total Bill: ₹{$totalCharge}";
                    
            } else {
                DB::rollback();
                return back()->with('error', 'Invalid checkout type specified.');
            }

            DB::commit();
            return redirect()->route('owner.dashboard')->with('success', $message);

        } catch (\Exception $e) {
            DB::rollback();
            return back()->with('error', 'Something went wrong: ' . $e->getMessage());
        }
    }

    private function syncSpaceAvailability(int $parkingSpaceId, Carbon $now): void
    {
        $available = DB::table('parking_slots')
            ->where('parking_space_id', $parkingSpaceId)
            ->where('status', 'available')
            ->count();

        DB::table('parking_spaces')
            ->where('id', $parkingSpaceId)
            ->update([
                'available_slots' => $available,
                'updated_at' => $now,
            ]);
    }
}