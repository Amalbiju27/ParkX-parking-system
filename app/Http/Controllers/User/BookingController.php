<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

use App\Services\PricingService;
use Carbon\Carbon;

class BookingController extends Controller
{
    protected $pricingService;

    public function __construct(PricingService $pricingService)
    {
        $this->pricingService = $pricingService;
    }
    // Check availability dynamically
    public function checkAvailability(Request $request)
    {
        $spaceId = $request->query('space_id');

        $availableSlots = DB::table('parking_slots')
            ->where('parking_space_id', $spaceId)
            ->where('status', 'available')
            ->count();

        return response()->json([
            'available' => $availableSlots,
            'message' => $availableSlots > 0 ? 'Slots available' : 'No slots available'
        ]);
    }

    // Show booking form
    public function book($id)
    {
        $space = DB::table('parking_spaces')->where('id', $id)->first();

        if (!$space) {
            return redirect('/user')->with('error', 'Parking space not found.');
        }

        $slots = DB::table('parking_slots')
            ->where('parking_space_id', $id)
            ->where('status', 'available')
            ->get();

        $categories = DB::table('vehicle_categories')->get();

        return view('user.book', compact('space', 'slots', 'categories'));
    }
    
    // Explicit view routing alias to match user.book request payload target
    public function show($id) {
        $lot = DB::table('parking_spaces')->where('id', $id)->first();
        
        if (!$lot) {
            return redirect()->route('user.dashboard')->with('error', 'Parking location not found.');
        }

        // Ensure real slots exist in parking_slots up to lot capacity
        $slots = DB::table('parking_slots')
            ->where('parking_space_id', $id)
            ->get();

        if ($slots->count() < $lot->capacity) {
            $existingSlotNumbers = $slots->pluck('slot_number')
                ->map(fn($n) => strtoupper((string) $n))
                ->toArray();

            $needed = $lot->capacity - $slots->count();
            $index = 1;
            while ($needed > 0) {
                $candidate = 'S' . $index;
                if (!in_array($candidate, $existingSlotNumbers, true)) {
                    DB::table('parking_slots')->insert([
                        'parking_space_id' => $id,
                        'slot_number' => $candidate,
                        'status' => 'available',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $existingSlotNumbers[] = $candidate;
                    $needed--;
                }
                $index++;
            }

            $slots = DB::table('parking_slots')
                ->where('parking_space_id', $id)
                ->get();
        }

        $slots = $slots->sortBy(function ($slot) {
            return (int) preg_replace('/[^0-9]/', '', (string) $slot->slot_number);
        })->values();
        
        return view('user.book', compact('lot', 'slots')); 
    }

    // Store booking
    public function store(\Illuminate\Http\Request $request) 
    {
        // 1. Validate inputs strictly
        $request->validate([
            'parking_space_id' => 'required|integer|exists:parking_spaces,id',
            'slot_id' => 'required|integer|exists:parking_slots,id',
            'vehicle_number' => 'required|string|max:255',
            'vehicle_category_id' => 'required|integer|exists:vehicle_categories,id',
            'booking_date' => 'required|date|after_or_equal:today|before_or_equal:+1 day',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
        ]);
    
        try {
            // 2. Wrap in a database transaction for safety
            return \Illuminate\Support\Facades\DB::transaction(function () use ($request) {
                $slot = DB::table('parking_slots')
                    ->where('id', $request->slot_id)
                    ->where('parking_space_id', $request->parking_space_id)
                    ->lockForUpdate()
                    ->first();

                if (!$slot || $slot->status !== 'available') {
                    throw new \Exception('This slot is not available. Please choose another slot.');
                }

                $startTimeFormatted = Carbon::createFromFormat('H:i', $request->start_time)->format('H:i:s');
                $endTimeFormatted = Carbon::createFromFormat('H:i', $request->end_time)->format('H:i:s');
                
                // 3. Conflict Checking (Prevent Double Booking)
                $conflict = \Illuminate\Support\Facades\DB::table('bookings')
                    ->where('parking_space_id', $request->parking_space_id)
                    ->where('slot_id', $request->slot_id)
                    ->where('booking_date', $request->booking_date)
                    ->whereIn('status', ['active', 'booked', 'parked', 'occupied', 'reserved'])
                    ->where('start_time', '<', $endTimeFormatted)
                    ->where('end_time', '>', $startTimeFormatted)
                    ->exists();
                    
                if ($conflict) {
                    throw new \Exception('This slot is already booked during your selected time. Please choose another slot or time.');
                }
                
                // 4. Calculate actual duration and cost using PricingService
                $durationHours = $this->pricingService->calculateDurationInHours(
                    $request->booking_date, 
                    $request->start_time, 
                    $request->end_time
                );
                
                $category = \Illuminate\Support\Facades\DB::table('vehicle_categories')->where('id', $request->vehicle_category_id)->first();
                $ratePerHour = $category ? (float) $category->hourly_rate : (float) 50.0; 
                $baseCharge = $category ? (float) $category->base_charge : (float) 40.0;
                
                $totalAmount = $this->pricingService->calculateFee($durationHours, $ratePerHour, $baseCharge);
                
                // 5. Create the Booking entirely using DB table to bypass model classes
                $bookingId = \Illuminate\Support\Facades\DB::table('bookings')->insertGetId([
                    'user_id' => auth()->id(),
                    'parking_space_id' => $request->parking_space_id,
                    'slot_id' => $request->slot_id,
                    'vehicle_number' => strtoupper(trim($request->vehicle_number)),
                    'vehicle_category_id' => $request->vehicle_category_id,

                    'ticket_number' => strtoupper(Str::random(6)),
                    'amount' => $totalAmount,
                    'duration_hours' => $durationHours,
                    'booking_date' => $request->booking_date,
                    'start_time' => $startTimeFormatted,
                    'end_time' => $endTimeFormatted,
                    'status' => 'booked',
                    'payment_status' => 'pending',
                    'expires_at' => now()->addMinutes(15),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                
                // 6. Update slot status and sync space availability
                DB::table('parking_slots')->where('id', $request->slot_id)->update([
                    'status' => 'occupied',
                    'updated_at' => now(),
                ]);

                $this->syncSpaceAvailability((int) $request->parking_space_id);
                
                return redirect('/user/booking/' . $bookingId . '/ticket')->with('success', 'Space reserved! Total: ₹' . $totalAmount);
            });
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    // Show mock payment page
    public function payCheckout($id)
    {
        $booking = DB::table('bookings')
            ->where('id', $id)
            ->where('user_id', \Illuminate\Support\Facades\Auth::id())
            ->first();

        if (!$booking || $booking->payment_status === 'paid' || $booking->status === 'cancelled') {
            return redirect('/user')->with('error', 'Invalid or already paid booking.');
        }

        return view('user.payment', compact('booking'));
    }

    // Process mock payment
    public function processPayment(Request $request, $id)
    {
        $booking = DB::table('bookings')
            ->where('id', $id)
            ->where('user_id', \Illuminate\Support\Facades\Auth::id())
            ->first();

        if (!$booking || $booking->payment_status === 'paid' || $booking->status === 'cancelled') {
            return redirect('/user')->with('error', 'Invalid or already paid booking.');
        }

        $expiresAt = (!empty($booking->booking_date) && !empty($booking->end_time))
            ? $this->computeScheduledEnd($booking)
            : now()->addHours((int) ($booking->duration_hours ?? 1));

        // Mock payment logic - mark as paid and set expiry to scheduled booking end
        DB::table('bookings')->where('id', $id)->update([
            'payment_status' => 'paid',
            'expires_at' => $expiresAt,
            'updated_at' => now(),
        ]);

        return redirect('/user')->with('success', 'Payment successful!');
    }

    // Show QR code ticket
    public function ticket($id)
    {
        $booking = DB::table('bookings')
            ->join('parking_spaces', 'bookings.parking_space_id', '=', 'parking_spaces.id')
            ->leftJoin('parking_slots', 'bookings.slot_id', '=', 'parking_slots.id')
            ->select(
                'bookings.*',
                'parking_spaces.name as space_name',
                'parking_spaces.location as location',
                'parking_slots.slot_number'
            )
            ->where('bookings.id', $id)
            ->where('bookings.user_id', \Illuminate\Support\Facades\Auth::id())
            ->first();

        if (!$booking) {
            return redirect('/user')->with('error', 'Booking not found.');
        }

        return view('user.ticket', compact('booking'));
    }

    // Cancel Booking
    public function cancel($id)
    {
        $booking = DB::table('bookings')
            ->where('id', $id)
            ->where('user_id', \Illuminate\Support\Facades\Auth::id())
            ->whereIn('status', ['booked', 'reserved', 'occupied'])
            ->first();

        if (!$booking) {
            return redirect('/user')->with('error', 'Booking cannot be cancelled.');
        }

        DB::transaction(function () use ($id, $booking) {
            DB::table('bookings')->where('id', $id)->update([
                'status' => 'cancelled',
                'updated_at' => now(),
            ]);

            if ($booking->slot_id) {
                DB::table('parking_slots')->where('id', $booking->slot_id)->update([
                    'status' => 'available',
                    'updated_at' => now(),
                ]);
            }

            $this->syncSpaceAvailability((int) $booking->parking_space_id);
        });

        return redirect('/user')->with('success', 'Booking cancelled successfully.');
    }

    // Process a scanned QR code to display real-time mobile ticket
    public function showMobileTicket($id)
    {
        $booking = DB::table('bookings')
            ->join('parking_spaces', 'bookings.parking_space_id', '=', 'parking_spaces.id')
            ->leftJoin('parking_slots', 'bookings.slot_id', '=', 'parking_slots.id')
            ->select(
                'bookings.*',
                'parking_spaces.name as space_name',
                'parking_spaces.location as location',
                'parking_slots.slot_number'
            )
            ->where('bookings.id', $id)
            ->first();

        if (!$booking) {
            abort(404, 'Ticket not found.');
        }

        return view('ticket.mobile', compact('booking'));
    }

    // Apply 10 minute grace period for late arrivals
    public function applyLateGracePeriod($id)
    {
        $booking = DB::table('bookings')
            ->where('id', $id)
            ->where('user_id', \Illuminate\Support\Facades\Auth::id())
            ->whereIn('status', ['booked', 'reserved', 'occupied'])
            ->first();

        if (!$booking) {
            return redirect('/user')->with('error', 'Booking not found.');
        }

        if ($booking->scanned_at !== null) {
            return redirect('/user')->with('error', 'You have already arrived at the parking lot.');
        }

        if ($booking->extended_minutes >= 10) {
            return redirect('/user')->with('error', 'You have already used your grace period extension.');
        }

        $now = Carbon::now();
        $endDateTime = $this->computeScheduledEnd($booking);
        if ($now->greaterThan($endDateTime)) {
            return redirect('/user')->with('error', 'Booking window has already ended.');
        }

        // Add 10 minutes to start_time, end_time, and expires_at when applicable
        $newStartTime = Carbon::parse($booking->start_time)->addMinutes(10)->format('H:i:s');
        $newEndTime = Carbon::parse($booking->end_time)->addMinutes(10)->format('H:i:s');

        $updateData = [
            'start_time' => $newStartTime,
            'end_time' => $newEndTime,
            'extended_minutes' => 10,
            'fine_amount' => (float) ($booking->fine_amount ?? 0) + 50,
            'updated_at' => now(),
        ];

        if ($booking->expires_at) {
            $shiftedExpiry = Carbon::parse($booking->expires_at)->addMinutes(10);
            if ($booking->payment_status === 'paid') {
                $scheduledNewEnd = $endDateTime->copy()->addMinutes(10);
                if ($scheduledNewEnd->greaterThan($shiftedExpiry)) {
                    $shiftedExpiry = $scheduledNewEnd;
                }
            }
            $updateData['expires_at'] = $shiftedExpiry;
        }

        DB::table('bookings')->where('id', $id)->update($updateData);

        return redirect('/user')->with('success', '10 minute grace period applied. A fine of ₹50 has been added.');
    }

    // Extend parking duration (Step 1: Save to session and redirect)
    public function extendDuration(Request $request, $id)
    {
        $request->validate([
            'extra_hours' => 'required|numeric|min:1|max:24',
        ]);
        
        // Strictly cast to integer to prevent Carbon TypeError with string "1"
        $hours = (int) $request->input('extra_hours');

        $booking = DB::table('bookings')
            ->where('id', $id)
            ->where('user_id', \Illuminate\Support\Facades\Auth::id())
            ->whereIn('status', ['booked', 'reserved', 'occupied'])
            ->first();

        if (!$booking) {
            return redirect('/user')->with('error', 'Booking cannot be extended.');
        }

        $category = DB::table('vehicle_categories')->where('id', $booking->vehicle_category_id)->first();
        $ratePerHour = $category ? (float) $category->hourly_rate : (float) 50.0;
        
        $extraCost = $this->pricingService->calculateExtensionCost($hours, $ratePerHour);

        // Save to session for checkout
        session(['extension_data' => [
            'booking_id' => $id,
            'hours' => $hours,
            'cost' => $extraCost
        ]]);

        return redirect()->route('user.extension.checkout');
    }
    
    // Show Extension Checkout Page (Step 2)
    public function extensionCheckout()
    {
        $extensionData = session('extension_data');
        
        if (!$extensionData) {
            return redirect()->route('user.dashboard')->with('error', 'No pending extension request found.');
        }
        
        $booking = DB::table('bookings')
            ->where('id', $extensionData['booking_id'])
            ->where('user_id', \Illuminate\Support\Facades\Auth::id())
            ->first();
            
        if (!$booking) {
            session()->forget('extension_data');
            return redirect()->route('user.dashboard')->with('error', 'Invalid booking for extension.');
        }

        return view('user.extension_checkout', compact('booking', 'extensionData'));
    }
    
    // Process Extension Payment (Step 3: Finalize DB)
    public function processExtensionPayment(Request $request)
    {
        $extensionData = session('extension_data');
        
        if (!$extensionData) {
            return redirect()->route('user.dashboard')->with('error', 'Extension session expired. Please try again.');
        }
        
        $id = $extensionData['booking_id'];
        $hours = (int) $extensionData['hours'];
        $cost = (float) $extensionData['cost'];
        
        $booking = DB::table('bookings')
            ->where('id', $id)
            ->where('user_id', \Illuminate\Support\Facades\Auth::id())
            ->whereIn('status', ['booked', 'reserved', 'occupied'])
            ->first();
            
        if (!$booking) {
            session()->forget('extension_data');
            return redirect()->route('user.dashboard')->with('error', 'Booking cannot be extended.');
        }

        $baseEnd = $this->computeScheduledEnd($booking);
        if (!empty($booking->expires_at) && $booking->payment_status === 'paid') {
            $parsedExpiry = Carbon::parse($booking->expires_at);
            if ($parsedExpiry->greaterThan($baseEnd)) {
                $baseEnd = $parsedExpiry;
            }
        }

        $newExpiresAt = $baseEnd->copy()->addHours($hours);
        $newEndTime = $newExpiresAt->format('H:i:s');
        $newDuration = (int) $booking->duration_hours + $hours;

        DB::table('bookings')->where('id', $id)->update([
            'end_time' => $newEndTime,
            'expires_at' => $newExpiresAt,
            'duration_hours' => $newDuration,
            'additional_charges' => (float) ($booking->additional_charges ?? 0) + $cost,
            'updated_at' => now(),
        ]);
        
        // Clear session after successful extension
        session()->forget('extension_data');

        return redirect()->route('user.dashboard')->with('success', 'Payment successful! Duration extended by ' . $hours . ' hour(s).');
    }

    private function computeScheduledEnd(object $booking): Carbon
    {
        if (!empty($booking->booking_date) && !empty($booking->end_time)) {
            $end = Carbon::parse($booking->booking_date . ' ' . $booking->end_time);
            if (!empty($booking->start_time)) {
                $start = Carbon::parse($booking->booking_date . ' ' . $booking->start_time);
                if ($end->lessThanOrEqualTo($start)) {
                    $end->addDay();
                }
            }
            return $end;
        }

        if (!empty($booking->expires_at)) {
            return Carbon::parse($booking->expires_at);
        }

        return Carbon::parse($booking->created_at ?? now())->addHours((int) ($booking->duration_hours ?? 1));
    }

    private function syncSpaceAvailability(int $parkingSpaceId): void
    {
        $available = DB::table('parking_slots')
            ->where('parking_space_id', $parkingSpaceId)
            ->where('status', 'available')
            ->count();

        DB::table('parking_spaces')
            ->where('id', $parkingSpaceId)
            ->update([
                'available_slots' => $available,
                'updated_at' => now(),
            ]);
    }
}