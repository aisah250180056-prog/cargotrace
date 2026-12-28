@extends('layouts.app')

@section('title', 'Dashboard & Analitik Pengiriman - CargoTrace')

@section('content')
<div class="space-y-6">

    <!-- KPI Summary Cards (Warna Pendamping: Hitam, Biru Tua, Kuning, Hijau, Merah) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <!-- 1. Total Kargo: Aksen Hitam -->
        <div class="bg-white border-2 border-slate-300 rounded-xl p-4 shadow-sm hover:border-slate-900 transition">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-extrabold text-slate-600 uppercase tracking-wider block">Total Kargo</span>
                <span class="w-2.5 h-2.5 rounded-full bg-slate-900"></span>
            </div>
            <div class="text-2xl font-black text-slate-900 mt-1">{{ $totalShipments }}</div>
            <p class="text-[10px] text-slate-500 mt-0.5 font-medium">Tercatat di sistem</p>
        </div>

        <!-- 2. In Transit: Aksen Biru Tua (Deep Navy) -->
        <div class="bg-white border-2 border-blue-300 rounded-xl p-4 shadow-sm hover:border-blue-900 transition">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-extrabold text-blue-900 uppercase tracking-wider block">In Transit</span>
                <span class="w-2.5 h-2.5 rounded-full bg-blue-900"></span>
            </div>
            <div class="text-2xl font-black text-blue-950 mt-1">{{ $inTransitCount }}</div>
            <p class="text-[10px] text-blue-700 mt-0.5 font-medium">Sedang berlayar</p>
        </div>

        <!-- 3. Delayed: Aksen Kuning / Amber Tegas -->
        <div class="bg-amber-50/80 border-2 border-amber-400 rounded-xl p-4 shadow-sm hover:border-amber-600 transition">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-extrabold text-amber-900 uppercase tracking-wider block">Delayed</span>
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 animate-pulse"></span>
            </div>
            <div class="text-2xl font-black text-amber-900 mt-1">{{ $delayedCount }}</div>
            <p class="text-[10px] text-amber-800 mt-0.5 font-bold">Delay Rate: {{ $delayRate }}%</p>
        </div>

        <!-- 4. Delivered: Aksen Hijau Emerald -->
        <div class="bg-emerald-50/80 border-2 border-emerald-400 rounded-xl p-4 shadow-sm hover:border-emerald-600 transition">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-extrabold text-emerald-900 uppercase tracking-wider block">Delivered</span>
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>
            </div>
            <div class="text-2xl font-black text-emerald-900 mt-1">{{ $deliveredCount }}</div>
            <p class="text-[10px] text-emerald-800 mt-0.5 font-medium">Sukses diterima</p>
        </div>

        <!-- 5. Open Exceptions: Aksen Merah Menyala -->
        <div class="bg-red-50/80 border-2 border-red-400 rounded-xl p-4 shadow-sm hover:border-red-600 transition">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-extrabold text-red-900 uppercase tracking-wider block">Kendala Aktif</span>
                <span class="w-2.5 h-2.5 rounded-full bg-red-600 animate-ping"></span>
            </div>
            <div class="text-2xl font-black text-red-900 mt-1">{{ $openExceptionsCount }}</div>
            <p class="text-[10px] text-red-800 mt-0.5 font-bold">Exception Rate: {{ $exceptionRate }}%</p>
        </div>

        <!-- 6. On-Time Rate: Aksen Hitam & Hijau -->
        <div class="bg-white border-2 border-slate-300 rounded-xl p-4 shadow-sm hover:border-slate-900 transition">
            <div class="flex items-center justify-between">
                <span class="text-[10px] font-extrabold text-slate-700 uppercase tracking-wider block">On-Time Rate</span>
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
            </div>
            <div class="text-2xl font-black text-slate-900 mt-1">{{ $onTimeRate }}%</div>
            <p class="text-[10px] text-slate-500 mt-0.5 font-medium">Target &gt;90%</p>
        </div>
    </div>

    <!-- ================================================================= -->
    <!-- ANALYTICS CHARTS SECTION (Chart.js)                              -->
    <!-- ================================================================= -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        
        <!-- Chart 1: Status Lifecycle Distribution (Doughnut Chart) -->
        <div class="lg:col-span-5 bg-white border-2 border-slate-200 rounded-2xl p-5 shadow-sm flex flex-col justify-between">
            <div class="border-b border-slate-200 pb-3 mb-2 flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-900">Distribusi Status Kargo</h3>
                    <p class="text-[11px] text-slate-500 font-medium">Proporsi tahapan lifecycle pengiriman aktif</p>
                </div>
                <span class="text-[10px] px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-950 font-bold border border-blue-300">Chart.js</span>
            </div>
            <div class="relative h-60 flex items-center justify-center">
                <canvas id="statusChart"></canvas>
            </div>
        </div>

        <!-- Chart 2: Volume Kargo per Carrier (Bar Chart Biru Tua) -->
        <div class="lg:col-span-7 bg-white border-2 border-slate-200 rounded-2xl p-5 shadow-sm flex flex-col justify-between">
            <div class="border-b border-slate-200 pb-3 mb-2 flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-black uppercase tracking-wider text-slate-900">Volume Kargo per Maskapai (Carriers)</h3>
                    <p class="text-[11px] text-slate-500 font-medium">Jumlah kontainer yang ditangani masing-masing operator</p>
                </div>
                <span class="text-[10px] px-2.5 py-0.5 rounded-full bg-slate-900 text-white font-bold">Real Database</span>
            </div>
            <div class="relative h-60">
                <canvas id="carrierChart"></canvas>
            </div>
        </div>

    </div>

    <!-- ================================================================= -->
    <!-- SHIPMENT DATA TABLE WITH SEARCH & FILTERS                        -->
    <!-- ================================================================= -->
    <div class="bg-white border-2 border-slate-200 rounded-2xl overflow-hidden shadow-sm">
        
        <!-- Controls Header -->
        <div class="p-4 border-b-2 border-slate-200 space-y-3 bg-slate-50">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-black text-blue-950">Daftar Pengiriman Kargo</h2>
                    <p class="text-xs text-slate-500 font-medium">Menampilkan kargo aktif sesuai wewenang role: <strong class="text-black uppercase">{{ auth()->user()->role }}</strong></p>
                </div>

                <!-- Tombol Buat Shipment Baru (Biru Tua) -->
                @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
                <a href="{{ route('shipments.create') }}" class="px-4 py-2 bg-blue-950 hover:bg-black text-white rounded-xl text-xs font-black inline-flex items-center space-x-1 shadow-md transition border border-slate-900 self-start sm:self-auto">
                    <span>➕ Buat Shipment</span>
                </a>
                @endif
            </div>

            <!-- Filter, Search, Date Range & Sorting Form (Slide 10) -->
            <form action="{{ route('shipments.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2">
                <!-- Search Input -->
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari No. Resi / Catatan..." class="bg-white border-2 border-slate-300 text-xs font-medium rounded-xl px-3 py-2 text-black focus:outline-none focus:border-blue-950 transition">

                <!-- Status Filter -->
                <select name="status" class="bg-white border-2 border-slate-300 text-xs font-bold rounded-xl px-3 py-2 text-slate-800 focus:outline-none focus:border-blue-950">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>

                <!-- Carrier Filter -->
                <select name="carrier_id" class="bg-white border-2 border-slate-300 text-xs font-bold rounded-xl px-3 py-2 text-slate-800 focus:outline-none focus:border-blue-950">
                    <option value="">Semua Maskapai</option>
                    @foreach ($carriers as $carrier)
                        <option value="{{ $carrier->id }}" {{ (string) request('carrier_id') === (string) $carrier->id ? 'selected' : '' }}>{{ $carrier->name }}</option>
                    @endforeach
                </select>

                <!-- Origin Filter -->
                <select name="origin_id" class="bg-white border-2 border-slate-300 text-xs font-bold rounded-xl px-3 py-2 text-slate-800 focus:outline-none focus:border-blue-950">
                    <option value="">Semua Pelabuhan Asal</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" {{ (string) request('origin_id') === (string) $loc->id ? 'selected' : '' }}>{{ $loc->unlocode }} - {{ $loc->city }}</option>
                    @endforeach
                </select>

                <!-- Destination Filter -->
                <select name="destination_id" class="bg-white border-2 border-slate-300 text-xs font-bold rounded-xl px-3 py-2 text-slate-800 focus:outline-none focus:border-blue-950">
                    <option value="">Semua Pelabuhan Tujuan</option>
                    @foreach ($locations as $loc)
                        <option value="{{ $loc->id }}" {{ (string) request('destination_id') === (string) $loc->id ? 'selected' : '' }}>{{ $loc->unlocode }} - {{ $loc->city }}</option>
                    @endforeach
                </select>

                <!-- Delay Condition Filter -->
                <select name="delay_status" class="bg-white border-2 border-slate-300 text-xs font-bold rounded-xl px-3 py-2 text-slate-800 focus:outline-none focus:border-blue-950">
                    <option value="">Semua Kondisi Delay</option>
                    <option value="on_time" {{ request('delay_status') === 'on_time' ? 'selected' : '' }}>Tepat Waktu (On Time)</option>
                    <option value="delayed" {{ request('delay_status') === 'delayed' ? 'selected' : '' }}>Mengalami Keterlambatan</option>
                </select>

                <!-- Date From -->
                <input type="date" name="date_from" value="{{ request('date_from') }}" title="Tanggal Berangkat Dari" class="bg-white border-2 border-slate-300 text-xs font-bold rounded-xl px-3 py-2 text-slate-800 focus:outline-none focus:border-blue-950">

                <!-- Date To -->
                <input type="date" name="date_to" value="{{ request('date_to') }}" title="Tanggal Berangkat Sampai" class="bg-white border-2 border-slate-300 text-xs font-bold rounded-xl px-3 py-2 text-slate-800 focus:outline-none focus:border-blue-950">

                <!-- Sorting -->
                <div class="flex gap-1.5">
                    <select name="sort_by" class="flex-1 bg-white border-2 border-slate-300 text-xs font-bold rounded-xl px-2.5 py-2 text-slate-800 focus:outline-none focus:border-blue-950">
                        <option value="created_at" {{ $sortBy === 'created_at' ? 'selected' : '' }}>Urut: Terbaru</option>
                        <option value="expected_departure" {{ $sortBy === 'expected_departure' ? 'selected' : '' }}>Urut: Tgl Berangkat</option>
                        <option value="expected_arrival" {{ $sortBy === 'expected_arrival' ? 'selected' : '' }}>Urut: Expected Arrival</option>
                        <option value="delay_hours" {{ $sortBy === 'delay_hours' ? 'selected' : '' }}>Urut: Durasi Delay</option>
                        <option value="shipment_number" {{ $sortBy === 'shipment_number' ? 'selected' : '' }}>Urut: No. Resi</option>
                    </select>
                    <select name="sort_dir" class="bg-white border-2 border-slate-300 text-xs font-bold rounded-xl px-2 py-2 text-slate-800 focus:outline-none focus:border-blue-950">
                        <option value="desc" {{ $sortDir === 'desc' ? 'selected' : '' }}>↓ Desc</option>
                        <option value="asc" {{ $sortDir === 'asc' ? 'selected' : '' }}>↑ Asc</option>
                    </select>
                </div>

                <!-- Action Buttons -->
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 px-4 py-2 bg-slate-900 hover:bg-black text-white rounded-xl text-xs font-bold transition shadow-sm">
                        🔍 Terapkan
                    </button>
                    @if(request()->hasAny(['q','status','carrier_id','origin_id','destination_id','delay_status','date_from','date_to','sort_by','sort_dir']))
                    <a href="{{ route('shipments.index') }}" class="px-3 py-2 bg-white hover:bg-slate-100 text-slate-700 border-2 border-slate-300 rounded-xl text-xs font-bold transition">
                        Reset
                    </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Table Data -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-800">
                <thead class="bg-slate-900 text-white uppercase tracking-wider text-[11px] font-extrabold">
                    <tr>
                        <th class="px-4 py-3.5">Shipment No.</th>
                        <th class="px-4 py-3.5">Customer</th>
                        <th class="px-4 py-3.5">Carrier / Route</th>
                        <th class="px-4 py-3.5">Expected vs ETA</th>
                        <th class="px-4 py-3.5">Status Lifecycle</th>
                        <th class="px-4 py-3.5">Delay Severity</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse ($shipments as $shipment)
                    <tr class="hover:bg-amber-50/30 transition">
                        <td class="px-4 py-3.5 font-mono font-black text-blue-950">
                            {{ $shipment->shipment_number }}
                        </td>
                        
                        <td class="px-4 py-3.5">
                            <div class="font-bold text-slate-900">{{ $shipment->customer->name }}</div>
                            <div class="text-[11px] text-slate-500 font-medium">{{ $shipment->items->count() }} item kargo tercatat</div>
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="text-slate-900 font-bold">{{ $shipment->carrier->name }}</div>
                            <div class="text-[11px] text-slate-600 font-medium">
                                {{ $shipment->origin->unlocode }} ({{ $shipment->origin->city }}) ➔ {{ $shipment->destination->unlocode }} ({{ $shipment->destination->city }})
                            </div>
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="text-slate-600 font-medium">Exp: {{ $shipment->expected_arrival->format('d M, H:i') }}</div>
                            @if ($shipment->is_delayed)
                                <div class="text-amber-900 font-black">
                                    ETA: {{ $shipment->estimated_arrival->format('d M, H:i') }} (+{{ $shipment->delay_hours }}h)
                                </div>
                            @else
                                <div class="text-emerald-700 font-bold">On Schedule ✓</div>
                            @endif
                        </td>
                        <td class="px-4 py-3.5">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-extrabold
                                {{ $shipment->status === 'DELIVERED' ? 'bg-emerald-100 text-emerald-950 border border-emerald-400' : 'bg-blue-100 text-blue-950 border border-blue-400' }}">
                                {{ $shipment->status }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5">
                            @if ($shipment->is_delayed)
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-black
                                    {{ $shipment->delay_severity === 'HIGH' ? 'bg-red-100 text-red-950 border border-red-400' : 'bg-amber-100 text-amber-950 border border-amber-400' }}">
                                    {{ $shipment->delay_severity }} (+{{ $shipment->delay_hours }} Jam)
                                </span>
                            @else
                                <span class="text-slate-400 text-[11px] font-bold">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-right">
                            <a href="{{ route('shipments.show', $shipment->id) }}" class="px-3.5 py-1.5 bg-blue-950 hover:bg-black text-white rounded-lg text-xs font-bold transition shadow-sm inline-block">
                                Detail & Peta ➔
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-8 text-slate-500 text-xs font-medium">
                            Tidak ditemukan data pengiriman yang sesuai filter.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Server-Side Pagination Footer -->
        <div class="px-4 py-3 border-t-2 border-slate-200 bg-slate-50 flex items-center justify-between text-xs text-slate-600 font-medium">
            <div>
                Menampilkan data ke-<strong>{{ $shipments->firstItem() ?? 0 }}</strong> sampai <strong>{{ $shipments->lastItem() ?? 0 }}</strong> dari total <strong>{{ $shipments->total() }}</strong> shipment
            </div>
            <div>
                {{ $shipments->links() }}
            </div>
        </div>

    </div>

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // -------------------------------------------------------------
        // CHART 1: DOUGHNUT CHART DISTRIBUSI STATUS
        // -------------------------------------------------------------
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: @json($statuses),
                datasets: [{
                    data: @json($statusChartData),
                    backgroundColor: [
                        '#64748b', // CREATED (slate)
                        '#0284c7', // BOOKED (sky)
                        '#f59e0b', // PICKED_UP (amber)
                        '#172554', // IN_TRANSIT (deep navy)
                        '#10b981'  // DELIVERED (emerald)
                    ],
                    borderColor: '#ffffff',
                    borderWidth: 3,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            color: '#1e293b',
                            font: { size: 11, weight: 'bold' },
                            boxWidth: 12,
                            padding: 10
                        }
                    }
                },
                cutout: '68%'
            }
        });

        // -------------------------------------------------------------
        // CHART 2: BAR CHART VOLUME KARGO PER CARRIER (Deep Navy)
        // -------------------------------------------------------------
        const carrierCtx = document.getElementById('carrierChart').getContext('2d');
        new Chart(carrierCtx, {
            type: 'bar',
            data: {
                labels: @json($carrierChartLabels),
                datasets: [{
                    label: 'Jumlah Kargo Kontainer',
                    data: @json($carrierChartData),
                    backgroundColor: '#172554',
                    borderColor: '#0f172a',
                    borderWidth: 1.5,
                    borderRadius: 6,
                    maxBarThickness: 38
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        ticks: { color: '#334155', font: { size: 11, weight: 'bold' } },
                        grid: { display: false }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { color: '#334155', font: { size: 11, weight: 'bold' }, stepSize: 1 },
                        grid: { color: '#e2e8f0' }
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    });
</script>
@endpush
