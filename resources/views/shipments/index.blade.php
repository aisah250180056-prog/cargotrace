@extends('layouts.app')

@section('title', 'Dashboard & Analitik Pengiriman - CargoTrace')

@section('content')
<div class="space-y-6">

    <!-- KPI Summary Cards (Slide 10) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <!-- Total Shipments -->
        <div class="bg-slate-900 border border-slate-800 rounded-xl p-3.5 shadow-sm">
            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Total Kargo</span>
            <div class="text-xl font-bold text-white mt-1">{{ $totalShipments }}</div>
            <p class="text-[9px] text-slate-500 mt-0.5">Tercatat di sistem</p>
        </div>

        <!-- In Transit -->
        <div class="bg-slate-900 border border-slate-800 rounded-xl p-3.5 shadow-sm">
            <span class="text-[10px] font-bold text-cyan-400 uppercase tracking-wider block">In Transit</span>
            <div class="text-xl font-bold text-cyan-300 mt-1">{{ $inTransitCount }}</div>
            <p class="text-[9px] text-slate-500 mt-0.5">Sedang jalan</p>
        </div>

        <!-- Delayed -->
        <div class="bg-slate-900 border border-amber-900/40 rounded-xl p-3.5 shadow-sm bg-amber-950/10">
            <span class="text-[10px] font-bold text-amber-400 uppercase tracking-wider block">Delayed</span>
            <div class="text-xl font-bold text-amber-300 mt-1">{{ $delayedCount }}</div>
            <p class="text-[9px] text-amber-300/60 mt-0.5">ETA > Expected</p>
        </div>

        <!-- Delivered -->
        <div class="bg-slate-900 border border-slate-800 rounded-xl p-3.5 shadow-sm">
            <span class="text-[10px] font-bold text-emerald-400 uppercase tracking-wider block">Delivered</span>
            <div class="text-xl font-bold text-emerald-300 mt-1">{{ $deliveredCount }}</div>
            <p class="text-[9px] text-slate-500 mt-0.5">Sukses diterima</p>
        </div>

        <!-- Open Exceptions (Slide 08) -->
        <div class="bg-slate-900 border border-rose-900/40 rounded-xl p-3.5 shadow-sm bg-rose-950/10">
            <span class="text-[10px] font-bold text-rose-400 uppercase tracking-wider block">Kendala Aktif</span>
            <div class="text-xl font-bold text-rose-300 mt-1">{{ $openExceptionsCount }}</div>
            <p class="text-[9px] text-rose-300/60 mt-0.5">Open Exceptions</p>
        </div>

        <!-- On-Time Rate (Slide 10) -->
        <div class="bg-slate-900 border border-slate-800 rounded-xl p-3.5 shadow-sm">
            <span class="text-[10px] font-bold text-indigo-400 uppercase tracking-wider block">On-Time Rate</span>
            <div class="text-xl font-bold text-indigo-300 mt-1">{{ $onTimeRate }}%</div>
            <p class="text-[9px] text-slate-500 mt-0.5">Target &gt;90%</p>
        </div>
    </div>

    <!-- ================================================================= -->
    <!-- ANALYTICS CHARTS SECTION (Chart.js - Slide 10 & 14)               -->
    <!-- ================================================================= -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        
        <!-- Chart 1: Status Lifecycle Distribution (Doughnut Chart) -->
        <div class="lg:col-span-5 bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-sm flex flex-col justify-between">
            <div class="border-b border-slate-800 pb-3 mb-2 flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-white">Distribusi Status Kargo</h3>
                    <p class="text-[10px] text-slate-400">Proporsi tahapan lifecycle pengiriman aktif</p>
                </div>
                <span class="text-[10px] px-2 py-0.5 rounded bg-blue-900/40 text-blue-300 border border-blue-700/40 font-mono">Chart.js</span>
            </div>
            <div class="relative h-60 flex items-center justify-center">
                <canvas id="statusChart"></canvas>
            </div>
        </div>

        <!-- Chart 2: Volume Kargo per Carrier (Bar Chart) -->
        <div class="lg:col-span-7 bg-slate-900 border border-slate-800 rounded-2xl p-5 shadow-sm flex flex-col justify-between">
            <div class="border-b border-slate-800 pb-3 mb-2 flex items-center justify-between">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-white">Volume Kargo per Maskapai (Carriers)</h3>
                    <p class="text-[10px] text-slate-400">Jumlah kontainer yang ditangani masing-masing operator</p>
                </div>
                <span class="text-[10px] px-2 py-0.5 rounded bg-indigo-900/40 text-indigo-300 border border-indigo-700/40 font-mono">Real Database</span>
            </div>
            <div class="relative h-60">
                <canvas id="carrierChart"></canvas>
            </div>
        </div>

    </div>

    <!-- ================================================================= -->
    <!-- SHIPMENT DATA TABLE WITH SEARCH & FILTERS (Slide 10)              -->
    <!-- ================================================================= -->
    <div class="bg-slate-900 border border-slate-800 rounded-2xl overflow-hidden shadow-sm">
        
        <!-- Controls Header -->
        <div class="p-4 border-b border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-white">Daftar Pengiriman Kargo (Live Database)</h2>
                <p class="text-xs text-slate-400">Menampilkan kargo aktif sesuai wewenang role Anda ({{ auth()->user()->role }})</p>
            </div>

            <!-- Filter & Search Form -->
            <form action="{{ route('shipments.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                <!-- Search -->
                <div class="relative">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari No. Resi..." class="bg-slate-800 border border-slate-700 text-xs rounded-lg pl-3 pr-3 py-1.5 text-slate-200 focus:outline-none focus:ring-1 focus:ring-blue-500 w-44">
                </div>

                <!-- Status Filter -->
                <select name="status" onchange="this.form.submit()" class="bg-slate-800 border border-slate-700 text-xs rounded-lg px-2.5 py-1.5 text-slate-200 focus:outline-none">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $st)
                        <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>

                <!-- Delay Condition Filter -->
                <select name="delay_status" onchange="this.form.submit()" class="bg-slate-800 border border-slate-700 text-xs rounded-lg px-2.5 py-1.5 text-slate-200 focus:outline-none">
                    <option value="">Semua Kondisi</option>
                    <option value="on_time" {{ request('delay_status') === 'on_time' ? 'selected' : '' }}>Tepat Waktu (On Time)</option>
                    <option value="delayed" {{ request('delay_status') === 'delayed' ? 'selected' : '' }}>Mengalami Keterlambatan</option>
                </select>

                <button type="submit" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-lg text-xs font-medium transition">
                    Cari
                </button>

                <!-- Tombol Buat Shipment Baru (Khusus Admin & Operator - Slide 05 & 13) -->
                @if (auth()->user()->isAdmin() || auth()->user()->isOperator())
                <a href="{{ route('shipments.create') }}" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-500 text-white rounded-lg text-xs font-semibold flex items-center space-x-1 shadow-sm transition">
                    <span>+ Buat Shipment</span>
                </a>
                @endif
            </form>
        </div>

        <!-- Table Data -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-300">
                <thead class="bg-slate-950 text-slate-400 uppercase tracking-wider text-[11px] border-b border-slate-800 font-semibold">
                    <tr>
                        <th class="px-4 py-3">Shipment No.</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Carrier / Route</th>
                        <th class="px-4 py-3">Expected vs ETA</th>
                        <th class="px-4 py-3">Status Lifecycle</th>
                        <th class="px-4 py-3">Delay Severity</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-800/60">
                    @forelse ($shipments as $shipment)
                    <tr class="hover:bg-slate-800/40 transition">
                        <td class="px-4 py-3.5 font-mono font-medium text-blue-400">
                            {{ $shipment->shipment_number }}
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="font-medium text-white">{{ $shipment->customer->name }}</div>
                            <div class="text-[11px] text-slate-500">{{ $shipment->items->count() }} item kargo tercatat</div>
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="text-slate-200 font-medium">{{ $shipment->carrier->name }}</div>
                            <div class="text-[11px] text-slate-400">
                                {{ $shipment->origin->unlocode }} ({{ $shipment->origin->city }}) ➔ {{ $shipment->destination->unlocode }} ({{ $shipment->destination->city }})
                            </div>
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="text-slate-400">Exp: {{ $shipment->expected_arrival->format('d M, H:i') }}</div>
                            @if ($shipment->is_delayed)
                                <div class="text-amber-400 font-semibold">
                                    ETA: {{ $shipment->estimated_arrival->format('d M, H:i') }} (+{{ $shipment->delay_hours }}h)
                                </div>
                            @else
                                <div class="text-emerald-400 font-medium">On Schedule ✓</div>
                            @endif
                        </td>
                        <td class="px-4 py-3.5">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold
                                {{ $shipment->status === 'DELIVERED' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/30' : 'bg-blue-500/10 text-blue-400 border border-blue-500/30' }}">
                                {{ $shipment->status }}
                            </span>
                        </td>
                        <td class="px-4 py-3.5">
                            @if ($shipment->is_delayed)
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold
                                    {{ $shipment->delay_severity === 'HIGH' ? 'bg-rose-500/20 text-rose-300 border border-rose-500/30' : 'bg-amber-500/20 text-amber-300 border border-amber-500/30' }}">
                                    {{ $shipment->delay_severity }} (+{{ $shipment->delay_hours }} Jam)
                                </span>
                            @else
                                <span class="text-slate-500 text-[11px]">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-right">
                            <a href="{{ route('shipments.show', $shipment->id) }}" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-blue-400 border border-slate-700 rounded-lg text-xs font-medium transition inline-block">
                                Detail & Peta ➔
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-8 text-slate-500 text-xs">
                            Tidak ditemukan data pengiriman yang sesuai filter.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Server-Side Pagination Footer (Slide 10) -->
        <div class="px-4 py-3 border-t border-slate-800 bg-slate-950/60 flex items-center justify-between text-xs text-slate-400">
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
        // CHART 1: DOUGHNUT CHART DISTRIBUSI STATUS (Slide 10 & 14)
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
                        '#818cf8', // BOOKED (indigo)
                        '#38bdf8', // PICKED_UP (sky)
                        '#3b82f6', // IN_TRANSIT (blue)
                        '#10b981'  // DELIVERED (emerald)
                    ],
                    borderColor: '#0f172a',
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
                            color: '#cbd5e1',
                            font: { size: 11 },
                            boxWidth: 12,
                            padding: 10
                        }
                    }
                },
                cutout: '68%'
            }
        });

        // -------------------------------------------------------------
        // CHART 2: BAR CHART VOLUME KARGO PER CARRIER (Slide 10 & 14)
        // -------------------------------------------------------------
        const carrierCtx = document.getElementById('carrierChart').getContext('2d');
        new Chart(carrierCtx, {
            type: 'bar',
            data: {
                labels: @json($carrierChartLabels),
                datasets: [{
                    label: 'Jumlah Kargo Kontainer',
                    data: @json($carrierChartData),
                    backgroundColor: 'rgba(59, 130, 246, 0.7)',
                    borderColor: '#3b82f6',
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
                        ticks: { color: '#94a3b8', font: { size: 11 } },
                        grid: { display: false }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { color: '#94a3b8', font: { size: 11 }, stepSize: 1 },
                        grid: { color: 'rgba(51, 65, 85, 0.4)' }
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