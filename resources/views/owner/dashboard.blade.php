@extends('layouts.app')

@section('title', 'Owner Dashboard')

@section('content')
        <div class="card-minimal p-8 lg:p-12 mb-8 animate-slide-up">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-8">
                <div class="flex items-center gap-6">
                    <div class="w-16 h-16 bg-black rounded-full flex items-center justify-center overflow-hidden p-2">
                        <img src="{{ asset('parkx-logo.svg') }}" alt="ParkX Logo" class="w-full h-full object-contain">
                    </div>
                    <div>
                        <h1 class="text-5xl font-black text-black tracking-tighter uppercase mb-1">PARKX</h1>
                        <p class="text-lg text-gray-500 font-medium uppercase tracking-widest">OWNER DASHBOARD</p>
                    </div>
                </div>
                
                <div class="flex flex-col sm:flex-row gap-4">
                    <button id="start-scanner" class="btn-primary px-8 py-4 text-sm flex items-center justify-center gap-2">
                        <i class="fas fa-qrcode"></i> SCAN TICKET
                    </button>
                    <a href="{{ url('/owner/vehicle-entry') }}" 
                       class="btn-secondary px-8 py-4 text-sm flex items-center justify-center gap-2 border-black border-2 bg-transparent text-black hover:bg-black hover:text-white transition-all font-black uppercase tracking-widest relative overflow-hidden group">
                        <i class="fas fa-plus relative z-10"></i> <span class="relative z-10">ENTRY</span>
                    </a>
                    <a href="{{ url('/owner/vehicle-exit') }}" 
                       class="btn-secondary px-8 py-4 text-sm flex items-center justify-center gap-2 border-black border-2 bg-transparent text-black hover:bg-black hover:text-white transition-all font-black uppercase tracking-widest relative overflow-hidden group">
                        <i class="fas fa-sign-out-alt relative z-10"></i> <span class="relative z-10">EXIT</span>
                    </a>
                </div>
            </div>
            
            <div class="mt-8 pt-8 border-t border-gray-200">
                <p class="text-2xl font-bold text-black uppercase tracking-tight">WELCOME BACK, <span class="font-display font-black tracking-tighter">{{ auth()->user()->name }}</span></p>
            </div>
        </div>

        @if(session('success'))
            <div class="mb-8 p-6 bg-green-50 border border-green-200 flex items-center gap-4 animate-slide-up">
                <i class="fas fa-check-circle text-green-600 text-2xl"></i>
                <span class="text-green-800 font-bold uppercase tracking-wider text-sm">{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-8 p-6 bg-red-50 border border-red-200 flex items-center gap-4 animate-slide-up">
                <i class="fas fa-exclamation-circle text-red-600 text-2xl"></i>
                <span class="text-red-800 font-bold uppercase tracking-wider text-sm">{{ session('error') }}</span>
            </div>
        @endif

        <!-- Scanner Container -->
        <div id="scanner-container" class="card-minimal p-8 lg:p-12 mb-8 animate-slide-up" style="display: none; animation-delay: 0.05s;">
            <div class="flex flex-col items-center justify-center">
                <h3 class="text-3xl font-black text-black mb-6 flex items-center gap-3 uppercase tracking-tighter">
                    <i class="fas fa-camera text-black text-2xl"></i> SCAN QR TICKET
                </h3>
                <div id="reader" class="rounded-xl overflow-hidden border-[6px] border-black shadow-lg" style="width: 100%; max-width: 500px; display: none;"></div>
                <div id="scan-result" class="mt-6 w-full max-w-lg text-center"></div>

                <div class="w-full max-w-lg">
                    <div class="flex items-center my-6">
                        <div class="flex-grow border-t border-gray-300"></div>
                        <span class="px-4 text-sm text-gray-400 font-bold uppercase">OR</span>
                        <div class="flex-grow border-t border-gray-300"></div>
                    </div>

                    <form id="manual-pin-form" action="{{ route('owner.checkin.manual') }}" method="POST" class="flex gap-2">
                        @csrf
                        <input type="text" name="ticket_number" placeholder="Enter 6-Digit PIN" 
                               class="bg-gray-50 border border-gray-300 text-gray-800 text-center font-bold tracking-[0.2em] uppercase rounded-lg p-3 w-full outline-none focus:ring-2 focus:ring-blue-500" 
                               maxlength="6" required>
                        <button type="submit" class="bg-[#111] text-white font-bold px-6 py-3 rounded-lg hover:bg-gray-800 transition">VERIFY</button>
                    </form>
                </div>

                <button id="stop-scanner" class="btn-secondary mt-6 px-10 py-4 text-sm flex items-center gap-3 font-bold uppercase tracking-widest text-white bg-black hover:bg-red-600 border-none relative overflow-hidden transition-all" style="display: none;">
                    <i class="fas fa-times"></i> CLOSE SCANNER
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8 animate-slide-up" style="animation-delay: 0.1s;">
            <div class="card-minimal p-8 transition-colors hover:border-black hover:bg-gray-50">
                <div class="flex items-center gap-4 mb-6">
                    <div class="w-14 h-14 bg-black text-white rounded-full flex items-center justify-center">
                        <i class="fas fa-chart-line text-lg"></i>
                    </div>
                    <div>
                        <p class="text-gray-500 uppercase tracking-widest font-bold text-xs mb-1">TODAY</p>
                        <p class="text-black font-black uppercase tracking-tight text-xl">REVENUE</p>
                    </div>
                </div>
                <div class="text-5xl font-black text-black tracking-tighter">₹{{ number_format($todayRevenue, 0) }}</div>
            </div>
            
            <div class="card-minimal p-8 transition-colors hover:border-black hover:bg-gray-50" style="animation-delay: 0.2s;">
                <div class="flex items-center gap-4 mb-6">
                    <div class="w-14 h-14 bg-white border-2 border-black text-black rounded-full flex items-center justify-center">
                        <i class="fas fa-wallet text-lg"></i>
                    </div>
                    <div>
                        <p class="text-gray-500 uppercase tracking-widest font-bold text-xs mb-1">TOTAL</p>
                        <p class="text-black font-black uppercase tracking-tight text-xl">REVENUE</p>
                    </div>
                </div>
                <div class="text-5xl font-black text-black tracking-tighter">₹{{ number_format($totalRevenue, 0) }}</div>
            </div>
        </div>

        <div class="card-minimal p-8 lg:p-12 mb-8 animate-slide-up" style="animation-delay: 0.2s;">
            <h2 class="text-3xl font-black text-black mb-8 flex items-center gap-3 uppercase tracking-tighter">
                <i class="fas fa-car text-black text-2xl"></i>
                LIVE SLOT AVAILABILITY
            </h2>
            
            <div class="space-y-6">
                @foreach($parkingSpaces as $space)
                <div class="card-light p-8 border-l-4 border-l-black hover:shadow-sm transition-all">
                    <div class="flex flex-col lg:flex-row lg:items-center gap-6 mb-6 pb-6 border-b border-gray-200">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-white border border-gray-300 rounded-full flex items-center justify-center text-black">
                                <i class="fas fa-parking text-lg"></i>
                            </div>
                            <div>
                                <h3 class="text-3xl font-black text-black tracking-tighter uppercase">{{ $space->name }}</h3>
                                <p class="text-gray-500 font-medium uppercase tracking-widest text-sm">{{ $space->location }}</p>
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-4 text-center">
                            <div class="p-4 bg-white border border-gray-200">
                                <p class="text-gray-500 text-xs font-bold uppercase tracking-widest mb-1">CAPACITY</p>
                                <p class="text-2xl font-black text-black tracking-tighter">{{ $space->capacity }}</p>
                            </div>
                            <div class="p-4 status-available">
                                <p class="text-green-700 text-xs font-bold uppercase tracking-widest mb-1">AVAILABLE</p>
                                <p class="text-2xl font-black tracking-tighter">{{ $space->available_slots_count }}</p>
                            </div>
                            <div class="p-4 status-occupied">
                                <p class="text-red-700 text-xs font-bold uppercase tracking-widest mb-1">OCCUPIED</p>
                                <p class="text-2xl font-black tracking-tighter">{{ $space->occupied_slots }}</p>
                            </div>
                        </div>
                    </div>
                    
                    @if(!empty($slots[$space->id] ?? []))
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <p class="font-bold text-green-600 mb-4 flex items-center gap-2 text-xs uppercase tracking-widest">
                                <i class="fas fa-check-circle"></i> AVAILABLE SLOTS
                            </p>
                            <div class="flex flex-wrap gap-2">
                                @foreach($slots[$space->id] ?? [] as $slot)
                                    @if($slot->status === 'available')
                                    <span class="px-3 py-2 bg-white border border-gray-300 text-black text-sm font-bold font-mono tracking-widest hover:border-black transition-all cursor-default">{{ $slot->slot_number }}</span>
                                    @endif
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <p class="font-bold text-red-600 mb-4 flex items-center gap-2 text-xs uppercase tracking-widest">
                                <i class="fas fa-times-circle"></i> OCCUPIED SLOTS
                            </p>
                            <div class="flex flex-wrap gap-2">
                                @foreach($slots[$space->id] ?? [] as $slot)
                                    @if($slot->status !== 'available')
                                    
    @php
        // 1. Identify the Active Record (Checked-in Booking, Manual Entry, or Upcoming Reserved Booking)
        $activeRecord = null;
        $recordType = null;
        
        // Hunt for a physically checked-in booking
        $activeRecord = \Illuminate\Support\Facades\DB::table('bookings')
            ->where('slot_id', $slot->id)
            ->whereNotNull('scanned_at')
            ->whereIn('status', ['active', 'booked', 'parked', 'occupied'])
            ->latest()
            ->first();
            
        if ($activeRecord) {
            $recordType = 'booking';
        }
        
        // If no checked-in booking, hunt for a manual owner entry
        if (!$activeRecord) {
            $activeRecord = \Illuminate\Support\Facades\DB::table('vehicles')->where('slot_id', $slot->id)
                ->where('status', 'parked') 
                ->latest()->first();
            if ($activeRecord) $recordType = 'manual';
        }

        // If still none, hunt for an upcoming reserved booking awaiting arrival
        if (!$activeRecord) {
            $activeRecord = \Illuminate\Support\Facades\DB::table('bookings')
                ->where('slot_id', $slot->id)
                ->whereNull('scanned_at')
                ->whereIn('status', ['active', 'booked', 'reserved'])
                ->latest()
                ->first();
            if ($activeRecord) $recordType = 'upcoming';
        }
    @endphp
    
    @if($activeRecord && $recordType === 'upcoming')
    <div class="card bg-amber-50 text-black rounded-none border border-amber-300 shadow-sm mt-3" style="width: 250px; border-left: 4px solid #f59e0b !important;">
        <div class="border-b border-amber-200 py-3 px-4 flex justify-between items-center">
            <span class="font-bold font-mono tracking-widest text-lg">
                {{ str_replace('SLOT ', '', strtoupper($slot->slot_number ?? 'S'.$slot->id)) }}
            </span>
            <span class="px-2 py-1 bg-amber-500 text-white text-[10px] font-bold tracking-widest uppercase rounded-sm">RESERVED</span>
        </div>
        <div class="py-4 px-4">
            <div class="mb-4">
                <div class="flex justify-between items-center mb-1">
                    <span class="text-[10px] text-gray-500 uppercase tracking-widest">REG NO:</span>
                    <span class="font-bold text-sm font-mono tracking-wider">{{ $activeRecord->vehicle_number ?? 'UNKNOWN' }}</span>
                </div>
                <div class="flex justify-between items-center mb-1">
                    <span class="text-[10px] text-gray-500 uppercase tracking-widest">ARRIVAL:</span>
                    <span class="font-bold text-amber-700 text-xs font-mono">{{ \Carbon\Carbon::parse(($activeRecord->booking_date ?? date('Y-m-d')) . ' ' . $activeRecord->start_time)->format('M d, h:i A') }}</span>
                </div>
            </div>
            <form action="{{ route('owner.booking.manual-check-in', $activeRecord->id) }}" method="POST">
                @csrf
                <button type="submit" class="w-full bg-black hover:bg-gray-800 text-white transition-colors duration-200 py-2 text-xs font-bold tracking-widest uppercase">
                    CHECK IN NOW
                </button>
            </form>
        </div>
    </div>
    @elseif($activeRecord)
    @php
        // 2. Extract Data Safely
        $vehicleNo = $activeRecord->vehicle_number ?? 'UNKNOWN';
        
        if ($recordType === 'manual' && isset($activeRecord->entry_time)) {
             $entryTime = \Carbon\Carbon::parse($activeRecord->entry_time)->format('h:i A');
        } else {
             $entryTime = \Carbon\Carbon::parse($activeRecord->scanned_at ?? $activeRecord->created_at)->format('h:i A');
        }
        
        $recordId = $activeRecord->id ?? null;
        
        $endTime = null;
        if ($recordType === 'booking' && isset($activeRecord->end_time)) {
            $bDate = $activeRecord->booking_date ?? \Carbon\Carbon::parse($activeRecord->created_at)->toDateString();
            $bStart = !empty($activeRecord->start_time) ? \Carbon\Carbon::parse($bDate . ' ' . $activeRecord->start_time) : null;
            $bEnd = \Carbon\Carbon::parse($bDate . ' ' . $activeRecord->end_time);
            if ($bStart && $bEnd->lessThanOrEqualTo($bStart)) {
                $bEnd->addDay();
            }
            if (!empty($activeRecord->expires_at) && $activeRecord->payment_status === 'paid') {
                $exp = \Carbon\Carbon::parse($activeRecord->expires_at);
                if ($exp->greaterThan($bEnd)) {
                    $bEnd = $exp;
                }
            }
            $endTime = $bEnd;
        } elseif ($recordType === 'manual' && isset($activeRecord->expected_exit_time)) {
            $endTime = \Carbon\Carbon::parse($activeRecord->expected_exit_time);
        }
    @endphp
    
    <div class="card bg-black text-white rounded-none border-0 shadow-sm mt-3" style="width: 250px; border-left: 4px solid #ef4444 !important;">
        <div class="card-header border-b border-gray-800 py-3 px-4 flex justify-between items-center">
            <span class="font-bold font-mono tracking-widest text-lg">
                {{ str_replace('SLOT ', '', strtoupper($slot->slot_number ?? 'S'.$slot->id)) }}
            </span>
            @if($recordType === 'booking')
                <span class="px-2 py-1 bg-blue-600 text-white text-[10px] font-bold tracking-widest uppercase rounded-sm">ONLINE APP</span>
            @else
                <span class="px-2 py-1 bg-gray-600 text-white text-[10px] font-bold tracking-widest uppercase rounded-sm">GATE ENTRY</span>
            @endif
        </div>
        <div class="card-body py-4 px-4 bg-gray-900 border-x border-gray-800">
            <div class="mb-4">
                <p class="mb-2 text-xs text-gray-400 font-bold tracking-widest flex items-center gap-2"><i class="fas fa-car text-gray-500"></i> VEHICLE DETAILS</p>
                <div class="flex justify-between items-center mb-1">
                    <span class="text-[10px] text-gray-500 uppercase tracking-widest">REG NO:</span>
                    <span class="font-bold text-sm font-mono tracking-wider">{{ $vehicleNo }}</span>
                </div>
                <div class="flex justify-between items-center mb-1">
                    <span class="text-[10px] text-gray-500 uppercase tracking-widest">ENTRY:</span>
                    <span class="font-bold text-green-500 text-sm font-mono">{{ $entryTime }}</span>
                </div>
                @if($endTime)
                <div class="flex justify-between items-center mb-1">
                    <span class="text-[10px] text-gray-500 uppercase tracking-widest">EXIT:</span>
                    <span class="font-bold text-gray-400 text-sm font-mono">{{ $endTime->format('h:i A') }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-[10px] text-gray-500 uppercase tracking-widest">TIME LEFT:</span>
                    <span class="text-sm font-mono countdown-timer" data-end-time="{{ $endTime->toIso8601String() }}">Computing...</span>
                </div>
                @endif
            </div>
            
            @if($recordId)
                <form action="{{ route('owner.vehicle.exit.process', ['id' => $recordId, 'type' => $recordType]) }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full bg-red-600 hover:bg-red-700 text-white transition-colors duration-200 py-2 text-xs font-bold tracking-widest uppercase">
                        CHECKOUT / EXIT
                    </button>
                </form>
            @else
                <button class="w-full bg-gray-800 text-gray-500 cursor-not-allowed py-2 text-xs font-bold tracking-widest uppercase" disabled>
                    DATA ERROR
                </button>
            @endif
        </div>
        <div class="h-1 w-full bg-gray-800"></div>
    </div>
    @else
        <span class="px-3 py-2 bg-red-50 border border-red-300 text-red-700 text-sm font-bold font-mono tracking-widest cursor-default">{{ $slot->slot_number }}</span>
    @endif
    
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
                @endforeach
            </div>
        </div>

        <div class="card-minimal p-8 lg:p-12 mb-8 animate-slide-up" style="animation-delay: 0.3s;">
            <h2 class="text-3xl font-black text-black mb-8 flex items-center gap-3 uppercase tracking-tighter">
                <i class="fas fa-table-cells text-black text-2xl"></i>
                PARKING SUMMARY
            </h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="border-b-2 border-black">
                            <th class="py-4 px-6 font-bold text-black uppercase tracking-widest bg-light">SPACE</th>
                            <th class="py-4 px-6 font-bold text-black uppercase tracking-widest bg-light text-center">CAPACITY</th>
                            <th class="py-4 px-6 font-bold text-black uppercase tracking-widest bg-light text-center">AVAILABLE</th>
                            <th class="py-4 px-6 font-bold text-black uppercase tracking-widest bg-light text-center">OCCUPIED</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @foreach($parkingSpaces as $space)
                        <tr class="hover:bg-gray-50 transition-colors h-16">
                            <td class="py-4 px-6 font-bold text-black text-lg">{{ $space->name }}</td>
                            <td class="py-4 px-6 text-center text-gray-800 font-bold text-lg">{{ $space->capacity }}</td>
                            <td class="py-4 px-6 text-center">
                                <span class="inline-flex px-4 py-1 border border-green-200 text-green-700 bg-green-50 rounded-full font-bold text-sm tracking-widest">
                                    {{ $space->available_slots_count }}
                                </span>
                            </td>
                            <td class="py-4 px-6 text-center">
                                <span class="inline-flex px-4 py-1 border border-red-200 text-red-700 bg-red-50 rounded-full font-bold text-sm tracking-widest">
                                    {{ $space->occupied_slots }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-minimal p-8 lg:p-12 mb-8 animate-slide-up" style="animation-delay: 0.35s;">
            <div class="flex justify-between items-center mb-8">
                <h2 class="text-3xl font-black text-black flex items-center gap-3 uppercase tracking-tighter">
                    <i class="fas fa-clock text-blue-600 text-2xl"></i>
                    UPCOMING BOOKINGS
                </h2>
                <span class="px-3 py-1 bg-blue-100 text-blue-800 text-xs font-bold tracking-widest rounded-full uppercase">{{ isset($upcomingBookings) ? $upcomingBookings->count() : 0 }} WAITING</span>
            </div>
            
            @if(isset($upcomingBookings) && $upcomingBookings->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($upcomingBookings as $ub)
                    <div class="bg-white border-2 border-gray-200 hover:border-blue-500 transition-all rounded p-6 shadow-sm relative overflow-hidden">
                        <div class="absolute top-0 right-0 w-16 h-16 bg-blue-50 flex items-center justify-center rounded-bl-3xl border-b border-l border-blue-100">
                            <i class="fas fa-ticket-alt text-blue-500 text-xl"></i>
                        </div>
                        
                        <div class="mb-4">
                            <p class="text-[10px] text-gray-500 uppercase tracking-widest font-bold mb-1">EXPECTED ARRIVAL</p>
                            <p class="text-xl font-black text-black tracking-tight">{{ \Carbon\Carbon::parse($ub->start_time)->format('h:i A') }}</p>
                            <p class="text-xs font-bold text-gray-400 mt-1">{{ \Carbon\Carbon::parse($ub->booking_date)->format('M d, Y') }}</p>
                        </div>
                        
                        <div class="space-y-3 pt-4 border-t border-gray-100">
                            <div class="flex justify-between items-center">
                                <span class="text-xs text-gray-500 font-bold uppercase tracking-widest">VEHICLE</span>
                                <span class="font-mono font-bold text-black bg-gray-100 px-2 py-1 rounded text-sm">{{ $ub->vehicle_number }}</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-xs text-gray-500 font-bold uppercase tracking-widest">ASSIGNED SLOT</span>
                                <span class="font-bold text-blue-600 text-sm">{{ $ub->slot_name }}</span>
                            </div>
                            <div class="flex justify-between items-center pt-2">
                                <span class="text-xs text-gray-500 font-bold uppercase tracking-widest">PAYMENT</span>
                                @if($ub->payment_status === 'paid')
                                    <span class="text-xs font-bold text-green-600"><i class="fas fa-check-circle"></i> PAID</span>
                                @else
                                    <span class="text-xs font-bold text-orange-600"><i class="fas fa-exclamation-circle"></i> PENDING</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            @else
            <div class="text-center py-12 border-2 border-dashed border-gray-200 bg-gray-50 rounded-lg">
                <i class="fas fa-calendar-times text-4xl text-gray-400 mb-4"></i>
                <p class="text-gray-500 text-sm font-bold uppercase tracking-widest">NO VEHICLES AWAITING ARRIVAL</p>
            </div>
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8 animate-slide-up" style="animation-delay: 0.4s;">
            <div class="card-minimal p-8">
                <h3 class="text-2xl font-black text-black mb-8 flex items-center gap-3 uppercase tracking-tighter">
                    <i class="fas fa-search text-black text-xl"></i>
                    SEARCH VEHICLES
                </h3>
                <form method="GET" action="{{ url('/owner') }}" class="space-y-6">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-widest text-gray-500 mb-2">VEHICLE NUMBER</label>
                        <input type="text" name="vehicle_number" 
                               placeholder="KL-01-AB-1234" value="{{ request('vehicle_number') }}"
                               class="w-full h-14 px-4 border border-gray-300 bg-white text-black placeholder-gray-400 font-mono focus:border-black transition-all">
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-widest text-gray-500 mb-2">FROM</label>
                            <input type="date" name="from_date" value="{{ request('from_date') }}"
                                   class="w-full h-14 px-4 border border-gray-300 bg-white text-black font-mono focus:border-black transition-all">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-widest text-gray-500 mb-2">TO</label>
                            <input type="date" name="to_date" value="{{ request('to_date') }}"
                                   class="w-full h-14 px-4 border border-gray-300 bg-white text-black font-mono focus:border-black transition-all">
                        </div>
                    </div>
                    <button type="submit" class="w-full btn-primary py-4 text-sm font-bold tracking-widest mt-2">
                        SEARCH RECORDS
                    </button>
                </form>
            </div>

            <div class="card-minimal p-8 bg-gray-50">
                <h3 class="text-2xl font-black text-black mb-8 flex items-center gap-3 uppercase tracking-tighter">
                    <i class="fas fa-history text-black text-xl"></i>
                    RECENT HISTORY
                </h3>
                @if($vehicleHistory->isEmpty())
                    <div class="text-center py-12">
                        <i class="fas fa-car text-4xl text-gray-300 mb-4"></i>
                        <p class="text-gray-500 font-bold uppercase tracking-widest text-sm">NO RECORDS FOUND</p>
                    </div>
                @else
                    <div class="space-y-3 max-h-80 overflow-y-auto pr-2">
                        @foreach($vehicleHistory->take(5) as $v)
                        <div class="bg-white border border-gray-200 p-4 hover:border-black transition-colors flex items-center gap-4">
                            <div class="w-12 h-12 bg-black rounded-full flex items-center justify-center flex-shrink-0 text-white">
                                <i class="fas fa-car text-sm"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="font-mono font-black text-black tracking-widest text-lg truncate">{{ $v->vehicle_number }}</div>
                                <div class="text-gray-500 text-xs font-bold uppercase tracking-wider mt-1">{{ $v->parking_name }} • {{ $v->slot_number ?? '-' }}</div>
                            </div>
                            <div class="text-right">
                                <div class="font-mono font-black text-black text-xl">₹{{ $v->charge ?? 0 }}</div>
                                <div class="text-xs font-bold tracking-widest uppercase mt-1 {{ $v->status === 'completed' ? 'text-green-600' : 'text-gray-500' }}">{{ ucfirst($v->status) }}</div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const startScannerBtn = document.getElementById('start-scanner');
        const stopScannerBtn = document.getElementById('stop-scanner');
        const scannerContainer = document.getElementById('scanner-container');
        const scanResult = document.getElementById('scan-result');
        const reader = document.getElementById('reader');
        let html5QrcodeScanner;

        startScannerBtn.addEventListener('click', function() {
            scannerContainer.style.display = 'block';
            stopScannerBtn.style.display = 'inline-flex';
            reader.style.display = 'block';
            scanResult.innerHTML = '';
            
            if(!html5QrcodeScanner) {
                html5QrcodeScanner = new Html5QrcodeScanner(
                    "reader", { fps: 10, qrbox: {width: 250, height: 250} }, false);
            }
                
            html5QrcodeScanner.render(onScanSuccess, onScanFailure);
        });

        stopScannerBtn.addEventListener('click', function() {
            if (html5QrcodeScanner) {
                html5QrcodeScanner.clear().then(() => {
                    scannerContainer.style.display = 'none';
                    stopScannerBtn.style.display = 'none';
                    reader.style.display = 'none';
                }).catch(error => {
                    console.error("Failed to clear html5QrcodeScanner. ", error);
                });
            }
        });

        function onScanSuccess(decodedText, decodedResult) {
            const cleaned = decodedText.replace(/\/+$/, '');
            const parts = cleaned.split('/');
            const rawId = parts[parts.length - 1];
            const id = rawId.split('?')[0];
            
            if (!id || isNaN(id)) {
                scanResult.innerHTML = '<div class="p-6 bg-red-50 text-red-700 font-bold border-2 border-red-300 rounded text-xl uppercase tracking-widest"><i class="fas fa-exclamation-triangle mr-2"></i> Invalid QR Format</div>';
                return;
            }

            // Pause scanning visually
            if (html5QrcodeScanner) {
                html5QrcodeScanner.pause(true);
            }

            scanResult.innerHTML = '<div class="p-6 bg-blue-50 text-blue-700 font-bold border-2 border-blue-300 rounded text-xl uppercase tracking-widest"><i class="fas fa-circle-notch fa-spin mr-3"></i> Validating Check-In...</div>';

            // Send AJAX POST
            fetch(`/owner/booking/check-in/${id}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    // Play a scanner bip
                    let audio = new Audio('https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3');
                    audio.play().catch(e => console.log('Audio error:', e));

                    let alertClass = data.payment_status === 'paid' ? 'bg-green-50 text-green-800 border-green-400' : 'bg-orange-50 text-orange-800 border-orange-400';
                    let paymentMsg = data.payment_status === 'paid' ? '<i class="fas fa-check-double text-green-500 mr-2"></i> ONLINE PAYMENT CLEARED' : '<i class="fas fa-hand-holding-dollar text-orange-500 mr-2"></i> UNPAID TICKET - COLLECT PAYMENT NOW';

                    scanResult.innerHTML = `
                    <div class="p-8 ${alertClass} font-bold border-2 rounded">
                        <i class="fas fa-check-circle text-5xl mb-4 block"></i>
                        <div class="text-3xl tracking-tighter uppercase font-black mb-3 text-black">${data.message}</div>
                        <div class="text-lg uppercase tracking-widest flex items-center justify-center">${paymentMsg}</div>
                    </div>`;
                    
                    setTimeout(() => {
                        window.location.reload();
                    }, 4000);
                } else {
                    scanResult.innerHTML = `<div class="p-6 bg-red-50 text-red-800 font-bold border-2 border-red-400 rounded text-xl"><i class="fas fa-times-circle text-2xl mr-2 text-red-600"></i> ${data.message}</div>`;
                    
                    // Resume scanning after 3s error
                    setTimeout(() => {
                        if (html5QrcodeScanner) {
                            html5QrcodeScanner.resume();
                            scanResult.innerHTML = '';
                        }
                    }, 3000);
                }
            })
            .catch(error => {
                console.error(error);
                scanResult.innerHTML = `<div class="p-6 bg-red-50 text-red-800 font-bold border-2 border-red-400 rounded text-xl uppercase tracking-widest"><i class="fas fa-wifi text-2xl mr-2"></i> Network Error. Try Again.</div>`;
                setTimeout(() => {
                    if (html5QrcodeScanner) {
                        html5QrcodeScanner.resume();
                        scanResult.innerHTML = '';
                    }
                }, 3000);
            });
        }

        function onScanFailure(error) {
            // keep scanning silently
        }

        // --- MANUAL PIN AJAX HANDLER ---
        const manualPinForm = document.getElementById('manual-pin-form');
        if (manualPinForm) {
            manualPinForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                const pin = (formData.get('ticket_number') || '').toString().trim();
                
                if (pin.length !== 6) {
                    scannerContainer.style.display = 'block';
                    scanResult.innerHTML = '<div class="p-6 bg-red-50 text-red-700 font-bold border-2 border-red-300 rounded text-sm uppercase tracking-widest"><i class="fas fa-exclamation-triangle mr-2"></i> Please enter a valid 6-character Ticket PIN.</div>';
                    return;
                }
                
                // Show loading state in the scanner's result area
                scannerContainer.style.display = 'block';
                scanResult.innerHTML = '<div class="p-6 bg-blue-50 text-blue-700 font-bold border-2 border-blue-300 rounded text-xl uppercase tracking-widest"><i class="fas fa-circle-notch fa-spin mr-3"></i> Validating PIN...</div>';
                
                fetch(this.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest', // Force expectsJson() in Laravel
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        // Play a scanner bip
                        let audio = new Audio('https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3');
                        audio.play().catch(e => console.log('Audio error:', e));

                        let alertClass = data.payment_status === 'paid' ? 'bg-green-50 text-green-800 border-green-400' : 'bg-orange-50 text-orange-800 border-orange-400';
                        let paymentMsg = data.payment_status === 'paid' ? '<i class="fas fa-check-double text-green-500 mr-2"></i> ONLINE PAYMENT CLEARED' : '<i class="fas fa-hand-holding-dollar text-orange-500 mr-2"></i> UNPAID TICKET - COLLECT PAYMENT NOW';

                        scanResult.innerHTML = `
                        <div class="p-8 ${alertClass} font-bold border-2 rounded">
                            <i class="fas fa-check-circle text-5xl mb-4 block"></i>
                            <div class="text-3xl tracking-tighter uppercase font-black mb-3 text-black">${data.message}</div>
                            <div class="text-lg uppercase tracking-widest flex items-center justify-center">${paymentMsg}</div>
                        </div>`;
                        
                        setTimeout(() => {
                            window.location.reload();
                        }, 4000);
                    } else {
                        scanResult.innerHTML = `<div class="p-6 bg-red-50 text-red-800 font-bold border-2 border-red-400 rounded text-xl"><i class="fas fa-times-circle text-2xl mr-2 text-red-600"></i> ${data.message}</div>`;
                    }
                })
                .catch(error => {
                    console.error(error);
                    scanResult.innerHTML = `<div class="p-6 bg-red-50 text-red-800 font-bold border-2 border-red-400 rounded text-xl uppercase tracking-widest"><i class="fas fa-wifi text-2xl mr-2"></i> Connection Error.</div>`;
                });
            });
        }
    });

    // Countdown Timer Logic
    setInterval(function() {
        const timers = document.querySelectorAll('.countdown-timer');
        const now = new Date().getTime();

        timers.forEach(timer => {
            const endTimeStr = timer.getAttribute('data-end-time');
            if (!endTimeStr) return;

            const endTime = new Date(endTimeStr).getTime();
            const distance = endTime - now;

            if (distance < 0) {
                timer.innerHTML = "EXPIRED";
                timer.className = "text-sm font-mono countdown-timer text-red-500 font-bold animate-pulse";
            } else {
                const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((distance % (1000 * 60)) / 1000);

                const formattedTime =
                    String(hours).padStart(2, '0') + "h " +
                    String(minutes).padStart(2, '0') + "m " +
                    String(seconds).padStart(2, '0') + "s";

                timer.innerHTML = formattedTime;

                if (distance < 15 * 60 * 1000) {
                    timer.className = "text-sm font-mono countdown-timer text-orange-400 font-bold";
                } else {
                    timer.className = "text-sm font-mono countdown-timer text-green-400 font-bold";
                }
            }
        });
    }, 1000);
</script>

<!-- Payment Collection Modal -->
@if(session('collect_amount'))
<div id="payment-modal" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm">
    <div class="bg-white max-w-md w-full p-10 text-center shadow-2xl border-t-8 border-black animate-scale-up">
        <div class="mb-6">
            <div class="w-24 h-24 bg-green-50 text-green-600 rounded-full flex items-center justify-center mx-auto mb-4 border-2 border-green-100">
                <i class="fas fa-hand-holding-dollar text-4xl"></i>
            </div>
            <h3 class="text-xs font-bold uppercase tracking-widest text-gray-500 mb-2 font-mono">ENTRY CONFIRMED</h3>
            <h2 class="text-5xl font-black text-black tracking-tighter uppercase mb-2">COLLECT ₹{{ session('collect_amount') }}</h2>
            <div class="inline-block px-4 py-1 bg-yellow-400 text-black font-black text-[10px] tracking-widest uppercase text-center">
                VEHICLE: {{ session('collect_vehicle') }}
            </div>
        </div>

        <div class="space-y-3">
            <a href="{{ route('owner.print.receipt', ['type' => session('collect_type', 'manual'), 'id' => session('collect_id', 0)]) }}" 
               target="_blank" 
               class="w-full bg-black text-white py-4 text-sm font-bold tracking-widest uppercase hover:bg-gray-800 transition-all flex items-center justify-center gap-3">
                <i class="fas fa-print"></i> PRINT RECEIPT
            </a>
            <button onclick="document.getElementById('payment-modal').remove()" class="w-full bg-white border-2 border-black text-black py-4 text-sm font-bold tracking-widest uppercase hover:bg-gray-50 transition-all">
                CLOSE
            </button>
        </div>
        
        <p class="mt-10 text-[10px] font-bold text-gray-400 uppercase tracking-widest font-mono text-center">PARKX SECURE GATE CONTROL</p>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const audio = new Audio('/sounds/success.wav');
        audio.play().catch(e => console.warn('Sound blocked by browser policy:', e));
    });
</script>

<style>
    @keyframes scale-up {
        from { transform: scale(0.95); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }
    .animate-scale-up {
        animation: scale-up 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    }
</style>
@endif
@endsection