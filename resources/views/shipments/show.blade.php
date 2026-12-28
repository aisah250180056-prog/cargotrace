@extends('layouts.app')

@section('title', "Pelacakan Kargo {$shipment->shipment_number} - CargoTrace")

@section('content')
<div class="space-y-6">

    <!-- Top Shipment Header Card (Putih Bersih dengan Aksen Biru Tua & Kuning/Hijau) -->
    <div class="bg-white border-2 border-slate-200 rounded-2xl p-6 shadow-sm space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b-2 border-slate-100 pb-4">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-black font-mono text-blue-950">{{ $shipment->shipment_number }}</h1>
                    <span class="px-3 py-1 rounded-full text-xs font-black bg-blue-100 text-blue-950 border border-blue-400">
                        {{ $shipment->status }}
                    </span>
                    @if ($shipment->is_delayed)
                        <span class="px-3 py-1 rounded-full text-xs font-black bg-amber-200 text-amber-950 border border-amber-500 animate-pulse">
                            ⚠️ Delayed: +{{ $shipment->delay_hours }} Jam ({{ $shipment->delay_severity }})
                        </span>
                    @else
                        <span class="px-3 py-1 rounded-full text-xs font-black bg-emerald-200 text-emerald-950 border border-emerald-500">
                            ✓ On Schedule
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-600 font-medium mt-1.5">
                    Customer: <strong class="text-slate-900 font-bold">{{ $shipment->customer->name }}</strong> &bull; 
                    Carrier: <strong class="text-slate-900 font-bold">{{ $shipment->carrier->name }}</strong> ({{ $shipment->carrier->transport_mode }})
                </p>
            </div>

            <!-- Quick Metrics & External Weather API Card -->
            <div class="flex flex-wrap items-center gap-2.5 text-xs">
                <div class="bg-slate-50 px-3.5 py-2 rounded-xl border-2 border-slate-200">
                    <span class="text-slate-500 block text-[10px] font-bold uppercase">Expected Arrival:</span>
                    <span class="font-extrabold text-slate-800">{{ $shipment->expected_arrival->format('d M Y, H:i') }} UTC</span>
                </div>

                <div class="bg-amber-50 px-3.5 py-2 rounded-xl border-2 border-amber-300">
                    <span class="text-amber-900 block text-[10px] font-bold uppercase">Calculated ETA:</span>
                    <span class="font-black text-amber-950">
                        {{ $shipment->estimated_arrival ? $shipment->estimated_arrival->format('d M Y, H:i') : $shipment->expected_arrival->format('d M Y, H:i') }} UTC
                    </span>
                </div>

                <!-- Weather Card dari Open-Meteo API -->
                @if ($weather)
                <div class="bg-sky-50 px-3.5 py-2 rounded-xl border-2 border-sky-300 flex items-center space-x-2.5">
                    <span class="text-xl">🌤️</span>
                    <div>
                        <span class="text-sky-900 block text-[10px] font-bold uppercase">Live Maritime Weather:</span>
                        <span class="font-black text-sky-950">{{ $weather['temperature'] }}°C • {{ $weather['condition'] }} • Angin {{ $weather['wind_speed'] }} km/h</span>
                    </div>
                </div>
                @endif
            </div>
        </div>

        <!-- Shipment Lifecycle Stepper (State Machine) -->
        <div>
            <h4 class="text-xs font-black text-slate-800 uppercase tracking-wider mb-2.5">Lifecycle Progression (State Machine):</h4>
            @php
                $steps = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];
                $currentIndex = array_search($shipment->status, $steps);
            @endphp
            <div class="grid grid-cols-5 gap-2">
                @foreach ($steps as $index => $step)
                    @php
                        $isPassed = $index < $currentIndex;
                        $isCurrent = $index === $currentIndex;
                    @endphp
                    <div class="p-3 rounded-xl text-center border-2 transition
                        {{ $isCurrent ? 'bg-blue-950 text-white border-slate-900 shadow-md' : '' }}
                        {{ $isPassed ? 'bg-emerald-50 text-emerald-950 border-emerald-400' : '' }}
                        {{ !$isPassed && !$isCurrent ? 'bg-slate-50 text-slate-400 border-slate-200 opacity-60' : '' }}">
                        <div class="text-[11px] font-black tracking-tight">
                            {{ $step }}
                        </div>
                        <div class="text-[9px] font-bold mt-0.5 {{ $isCurrent ? 'text-amber-300' : 'text-slate-500' }}">
                            @if ($isPassed) Selesai ✓ @elseif ($isCurrent) Posisi Saat Ini @else Belum Tercapai @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Main Content: 2-Columns (Left: Leaflet Map | Right: Timeline & Actions) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- Left Column: Interactive Map -->
        <div class="lg:col-span-7 space-y-4">
            <div class="bg-white border-2 border-slate-200 rounded-2xl overflow-hidden shadow-sm flex flex-col h-[560px]">
                <div class="px-4 py-3 bg-slate-900 text-white flex items-center justify-between text-xs">
                    <div class="flex items-center space-x-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span class="font-extrabold text-white">Visualisasi Rute Geografis (Leaflet.js + OpenStreetMap)</span>
                    </div>
                    <span class="text-slate-300 text-[11px] font-bold">
                        {{ $shipment->origin->name }} ➔ {{ $shipment->destination->name }}
                    </span>
                </div>

                <!-- Leaflet Map Container (dilengkapi grid maritim agar tetap rapi saat offline) -->
                <div id="map" class="flex-1 w-full bg-sky-50 z-10" style="background-image: linear-gradient(to right, rgba(14,116,144,0.10) 1px, transparent 1px), linear-gradient(to bottom, rgba(14,116,144,0.10) 1px, transparent 1px); background-size: 32px 32px;"></div>
            </div>

            <!-- Cargo Manifest Items Table -->
            <div class="bg-white border-2 border-slate-200 rounded-2xl p-4 shadow-sm space-y-2">
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-800">Manifest Barang Kargo (Items)</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-slate-800">
                        <thead class="bg-slate-900 text-white text-[11px] font-extrabold uppercase">
                            <tr>
                                <th class="py-2.5 px-3">Nama Barang</th>
                                <th class="py-2.5 px-3">Jumlah</th>
                                <th class="py-2.5 px-3">Berat (kg)</th>
                                <th class="py-2.5 px-3">Volume (CBM)</th>
                                <th class="py-2.5 px-3">Dangerous Goods</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @foreach ($shipment->items as $item)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-2.5 px-3 font-bold text-slate-900">{{ $item->item_name }}</td>
                                <td class="py-2.5 px-3 font-semibold">{{ $item->quantity }} unit</td>
                                <td class="py-2.5 px-3 font-mono font-bold">{{ number_format($item->weight_kg, 2) }} kg</td>
                                <td class="py-2.5 px-3 font-mono">{{ $item->volume_cbm ?? '-' }} CBM</td>
                                <td class="py-2.5 px-3">
                                    @if ($item->is_dangerous_goods)
                                        <span class="text-[10px] px-2 py-0.5 rounded bg-red-100 text-red-900 border border-red-400 font-extrabold">⚠️ Dangerous Goods</span>
                                    @else
                                        <span class="text-slate-500 font-medium">Normal</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right Column: Timeline & Operational Actions -->
        <div class="lg:col-span-5 space-y-4">
            
            <!-- Operator Quick Action Panel (Khusus Admin & Operator) -->
            @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
            <div class="bg-white border-2 border-blue-300 rounded-2xl p-4 shadow-sm space-y-3">
                <h3 class="text-xs font-black uppercase tracking-wider text-blue-950 flex items-center justify-between">
                    <span>⚡ Tindakan Operasional (Operator)</span>
                    <span class="text-[10px] px-2 py-0.5 rounded-full bg-blue-100 text-blue-900 font-bold">Authorized</span>
                </h3>

                <!-- Update Status Lifecycle Form -->
                <form action="{{ route('shipments.updateStatus', $shipment->id) }}" method="POST" class="flex gap-2">
                    @csrf
                    @method('PATCH')
                    <select name="status" class="bg-slate-50 border-2 border-slate-300 text-xs font-bold rounded-xl px-2.5 py-2 text-slate-900 flex-1 focus:outline-none focus:border-blue-950">
                        <option value="CREATED" {{ $shipment->status === 'CREATED' ? 'selected' : '' }}>Set: CREATED</option>
                        <option value="BOOKED" {{ $shipment->status === 'BOOKED' ? 'selected' : '' }}>Set: BOOKED</option>
                        <option value="PICKED_UP" {{ $shipment->status === 'PICKED_UP' ? 'selected' : '' }}>Set: PICKED_UP</option>
                        <option value="IN_TRANSIT" {{ $shipment->status === 'IN_TRANSIT' ? 'selected' : '' }}>Set: IN_TRANSIT</option>
                        <option value="DELIVERED" {{ $shipment->status === 'DELIVERED' ? 'selected' : '' }}>Set: DELIVERED (Terminal)</option>
                    </select>
                    <button type="submit" class="px-4 py-2 bg-blue-950 hover:bg-black text-white rounded-xl text-xs font-extrabold shadow-sm transition border border-slate-900">
                        Update Status
                    </button>
                </form>

                <!-- Tombol Buka Modal Form Event & Exception -->
                <div class="grid grid-cols-2 gap-2 pt-2 border-t-2 border-slate-100 text-xs">
                    <button onclick="document.getElementById('modal-event').classList.remove('hidden')" class="py-2 px-3 bg-slate-900 hover:bg-black text-white rounded-xl font-bold text-center transition shadow-sm">
                        + Tambah Event
                    </button>
                    <button onclick="document.getElementById('modal-exception').classList.remove('hidden')" class="py-2 px-3 bg-red-600 hover:bg-red-700 text-white rounded-xl font-bold text-center transition shadow-sm">
                        ⚠️ Laporkan Kendala
                    </button>
                </div>
            </div>
            @endif

            <!-- Chronological Timeline -->
            <div class="bg-white border-2 border-slate-200 rounded-2xl p-5 shadow-sm flex flex-col h-[460px]">
                <div class="border-b-2 border-slate-100 pb-2 mb-3">
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-900">Riwayat Perjalanan (Tracking Timeline)</h3>
                    <p class="text-[10px] text-slate-500 font-medium">Data historis kronologis (Immutable)</p>
                </div>

                <div class="flex-1 overflow-y-auto space-y-3 pr-1 text-xs">
                    
                    <!-- Tampilkan Exception Aktif Terlebih Dahulu Bila Ada (Aksen Merah & Kuning) -->
                    @foreach ($shipment->exceptions as $exc)
                    <div class="relative pl-5 pb-2 border-l-2 border-red-500">
                        <div class="absolute -left-1.5 top-0 w-3 h-3 rounded-full bg-red-600 border-2 border-white"></div>
                        <div class="bg-red-50 border-2 border-red-300 rounded-xl p-3 space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-extrabold text-red-900 text-xs">⚠️ {{ $exc->exception_type }}</span>
                                <span class="text-[10px] text-slate-500 font-semibold">{{ $exc->detected_at->format('d M Y, H:i') }}</span>
                            </div>
                            <p class="text-[11px] text-slate-800 font-medium">{{ $exc->root_cause }}</p>
                            <div class="flex items-center justify-between text-[10px] pt-1">
                                <span class="text-amber-900 font-black font-mono">Dampak: +{{ $exc->delay_impact_hours }} Jam ({{ $exc->severity }})</span>
                                <span class="px-2 py-0.5 rounded-full bg-red-200 text-red-950 font-black uppercase border border-red-400">{{ $exc->status }}</span>
                            </div>
                        </div>
                    </div>
                    @endforeach

                    <!-- Tampilkan Tracking Events Kronologis (Aksen Biru Tua & Hitam) -->
                    @forelse ($shipment->trackingEvents->reverse() as $event)
                    <div class="relative pl-5 pb-2 border-l-2 border-blue-950">
                        <div class="absolute -left-1.5 top-0 w-3 h-3 rounded-full bg-blue-950 border-2 border-white"></div>
                        <div class="bg-slate-50 border border-slate-300 rounded-xl p-3">
                            <div class="flex items-center justify-between">
                                <span class="font-black text-blue-950 text-xs">{{ $event->event_type }}</span>
                                <span class="text-[10px] text-slate-500 font-semibold">{{ $event->event_time->format('d M Y, H:i') }}</span>
                            </div>
                            <p class="text-[11px] text-slate-700 mt-0.5 font-medium">{{ $event->description }}</p>
                            <div class="mt-1.5 text-[10px] text-slate-600 flex items-center justify-between font-medium">
                                <span>📍 {{ $event->location_name }}</span>
                                <span class="text-slate-500 font-normal">Oleh: {{ $event->creator->name ?? 'System' }}</span>
                            </div>
                        </div>
                    </div>
                    @empty
                    <p class="text-slate-500 text-center py-6 text-xs font-medium">Belum ada riwayat tracking event.</p>
                    @endforelse

                </div>
            </div>

        </div>

    </div>

</div>

<!-- ========================================== -->
<!-- MODAL 1: TAMBAH EVENT TRACKING            -->
<!-- ========================================== -->
<div id="modal-event" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white border-2 border-slate-300 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl">
        <div class="flex items-center justify-between border-b-2 border-slate-100 pb-2">
            <h3 class="text-sm font-black text-blue-950">Tambah Milestone Tracking Baru</h3>
            <button onclick="document.getElementById('modal-event').classList.add('hidden')" class="text-slate-400 hover:text-black font-bold">✕</button>
        </div>
        <form action="{{ route('tracking.store', $shipment->id) }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-800 mb-1">Event Type</label>
                <select name="event_type" required class="w-full bg-slate-50 border-2 border-slate-300 rounded-xl p-2.5 text-black font-semibold">
                    <option value="PICKED_UP">PICKED_UP</option>
                    <option value="DEPARTED_PORT">DEPARTED_PORT</option>
                    <option value="PORT_CALL">PORT_CALL (Transit Singgah)</option>
                    <option value="IN_TRANSIT">IN_TRANSIT</option>
                    <option value="CUSTOMS_CLEARED">CUSTOMS_CLEARED</option>
                    <option value="ARRIVED_PORT">ARRIVED_PORT</option>
                    <option value="DELIVERED">DELIVERED (Final)</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-800 mb-1">Nama Lokasi</label>
                <input type="text" name="location_name" placeholder="Contoh: Port of Singapore" required class="w-full bg-slate-50 border-2 border-slate-300 rounded-xl p-2.5 text-black font-medium">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-bold text-slate-800 mb-1">Latitude (Peta)</label>
                    <input type="number" step="any" name="latitude" placeholder="1.2902700" class="w-full bg-slate-50 border-2 border-slate-300 rounded-xl p-2.5 text-black font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-800 mb-1">Longitude (Peta)</label>
                    <input type="number" step="any" name="longitude" placeholder="103.8519590" class="w-full bg-slate-50 border-2 border-slate-300 rounded-xl p-2.5 text-black font-mono">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-800 mb-1">Waktu Kejadian (UTC)</label>
                <input type="datetime-local" name="event_time" required value="{{ date('Y-m-d\TH:i') }}" class="w-full bg-slate-50 border-2 border-slate-300 rounded-xl p-2.5 text-black font-medium">
            </div>
            <div>
                <label class="block font-bold text-slate-800 mb-1">Keterangan / Deskripsi</label>
                <textarea name="description" rows="2" placeholder="Detail milestone perjalanan..." class="w-full bg-slate-50 border-2 border-slate-300 rounded-xl p-2.5 text-black font-medium"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-event').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition">Batal</button>
                <button type="submit" class="px-4 py-2 bg-blue-950 hover:bg-black text-white font-extrabold rounded-xl transition shadow-md">Simpan Event</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================== -->
<!-- MODAL 2: LAPORKAN EXCEPTION                -->
<!-- ========================================== -->
<div id="modal-exception" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white border-2 border-slate-300 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-2xl">
        <div class="flex items-center justify-between border-b-2 border-slate-100 pb-2">
            <h3 class="text-sm font-black text-red-600">Laporkan Kendala Kargo (Exception)</h3>
            <button onclick="document.getElementById('modal-exception').classList.add('hidden')" class="text-slate-400 hover:text-black font-bold">✕</button>
        </div>
        <form action="{{ route('exceptions.store', $shipment->id) }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-800 mb-1">Jenis Kendala</label>
                <select name="exception_type" required class="w-full bg-slate-50 border-2 border-slate-300 rounded-xl p-2.5 text-black font-semibold">
                    <option value="PORT_CONGESTION">PORT_CONGESTION (Kepadatan Pelabuhan)</option>
                    <option value="CUSTOMS_HOLD">CUSTOMS_HOLD (Tertahan Bea Cukai)</option>
                    <option value="WEATHER_DELAY">WEATHER_DELAY (Cuaca Buruk / Badai)</option>
                    <option value="DAMAGED">DAMAGED (Kerusakan Fisik)</option>
                    <option value="MISROUTED">MISROUTED (Salah Rute)</option>
                    <option value="DOCUMENTATION_ISSUE">DOCUMENTATION_ISSUE (Izin/Dokumen)</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-800 mb-1">Dampak Keterlambatan (Jam)</label>
                <input type="number" name="delay_impact_hours" value="12" min="0" required class="w-full bg-slate-50 border-2 border-slate-300 rounded-xl p-2.5 text-black font-mono font-bold">
            </div>
            <div>
                <label class="block font-bold text-slate-800 mb-1">Penyebab Utama (Root Cause)</label>
                <textarea name="root_cause" rows="2" placeholder="Jelaskan alasan kendala..." required class="w-full bg-slate-50 border-2 border-slate-300 rounded-xl p-2.5 text-black font-medium"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal-exception').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition">Batal</button>
                <button type="submit" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-extrabold rounded-xl transition shadow-md">Laporkan Exception</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Inisialisasi Peta Leaflet.js
        const map = L.map('map');

        // Tile Layer OpenStreetMap + Attribution Wajib + Offline Fallback Tile Transparan
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            errorTileUrl: 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7',
            attribution: '© <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a> contributors | CargoTrace'
        }).addTo(map);

        const routeCoordinates = [];

        // 1. Marker Origin (Pelabuhan Asal - Hijau)
        @if ($shipment->origin && $shipment->origin->latitude && $shipment->origin->longitude)
            const originCoord = [{{ $shipment->origin->latitude }}, {{ $shipment->origin->longitude }}];
            routeCoordinates.push(originCoord);
            L.circleMarker(originCoord, {
                color: '#16a34a',
                fillColor: '#22c55e',
                fillOpacity: 1,
                radius: 8,
                weight: 2
            }).addTo(map).bindPopup("<strong>Origin (Asal):</strong><br>{{ $shipment->origin->name }} ({{ $shipment->origin->unlocode }})");
        @endif

        // 2. Marker Waypoints / Tracking Events (Biru Tua)
        @foreach ($shipment->trackingEvents as $ev)
            @if ($ev->latitude && $ev->longitude)
                const evCoord_{{ $ev->id }} = [{{ $ev->latitude }}, {{ $ev->longitude }}];
                routeCoordinates.push(evCoord_{{ $ev->id }});
                L.circleMarker(evCoord_{{ $ev->id }}, {
                    color: '#172554',
                    fillColor: '#1e40af',
                    fillOpacity: 0.9,
                    radius: 7,
                    weight: 2
                }).addTo(map).bindPopup("<strong>{{ $ev->event_type }}</strong><br>{{ $ev->location_name }}<br><small>{{ $ev->event_time->format('d M Y, H:i') }}</small>");
            @endif
        @endforeach

        // 3. Marker Destination (Pelabuhan Tujuan - Merah)
        @if ($shipment->destination && $shipment->destination->latitude && $shipment->destination->longitude)
            const destCoord = [{{ $shipment->destination->latitude }}, {{ $shipment->destination->longitude }}];
            routeCoordinates.push(destCoord);
            L.circleMarker(destCoord, {
                color: '#dc2626',
                fillColor: '#ef4444',
                fillOpacity: 1,
                radius: 8,
                weight: 2
            }).addTo(map).bindPopup("<strong>Destination (Tujuan):</strong><br>{{ $shipment->destination->name }} ({{ $shipment->destination->unlocode }})");
        @endif

        // 4. Gambar Garis Rute Pelayaran (Polyline Biru Tua / Navy)
        if (routeCoordinates.length > 1) {
            const polyline = L.polyline(routeCoordinates, {
                color: '#172554',
                weight: 4,
                opacity: 0.9,
                dashArray: '8, 6'
            }).addTo(map);

            // Auto-fit batas peta agar seluruh rute terlihat sempurna
            map.fitBounds(polyline.getBounds(), { padding: [40, 40] });
        } else if (routeCoordinates.length === 1) {
            map.setView(routeCoordinates[0], 5);
        } else {
            map.setView([0, 0], 2);
        }
    });
</script>
@endpush
