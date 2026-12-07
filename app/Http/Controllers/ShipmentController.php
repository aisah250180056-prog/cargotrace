<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\ShipmentService;
use App\Services\WeatherService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ShipmentController extends Controller
{
    /**
     * Dependency Injection: Menghubungkan Service Layer ke Controller (Slide 15)
     */
    public function __construct(
        protected ShipmentService $shipmentService,
        protected WeatherService $weatherService
    ) {}

    /**
     * Menampilkan daftar pengiriman & data analitik dashboard (Slide 05, 10, 13)
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $baseQuery = Shipment::query();

        // ATURAN HAK AKSES SERVER-SIDE (Slide 05 & 13)
        // Jika login sebagai Customer, HANYA TAMPILKAN data kargo miliknya sendiri
        if ($user && $user->isCustomer()) {
            $baseQuery->where('customer_id', $user->id);
        }

        // =====================================================================
        // 1. DATA AGREGAT ANALITIK REAL-TIME DARI DATABASE (Slide 10)
        // =====================================================================
        $totalShipments = (clone $baseQuery)->count();
        $inTransitCount = (clone $baseQuery)->where('status', 'IN_TRANSIT')->count();
        $deliveredCount = (clone $baseQuery)->where('status', 'DELIVERED')->count();
        $delayedCount   = (clone $baseQuery)->where('is_delayed', true)->count();

        // Hitung On-Time, Delay Rate & Exception Rate (%) (Slide 10)
        $onTimeRate = $totalShipments > 0
            ? round((($totalShipments - $delayedCount) / $totalShipments) * 100, 1)
            : 100.0;
        $delayRate = $totalShipments > 0
            ? round(($delayedCount / $totalShipments) * 100, 1)
            : 0.0;

        // Hitung Kendala / Exceptions yang Masih Terbuka (OPEN / INVESTIGATING) & Exception Rate
        $scopedShipmentIds = (clone $baseQuery)->pluck('id');
        $openExceptionsCount = ShipmentException::whereIn('shipment_id', $scopedShipmentIds)
            ->whereIn('status', ['OPEN', 'INVESTIGATING'])
            ->count();
        $shipmentsWithExceptionCount = ShipmentException::whereIn('shipment_id', $scopedShipmentIds)
            ->distinct('shipment_id')
            ->count('shipment_id');
        $exceptionRate = $totalShipments > 0
            ? round(($shipmentsWithExceptionCount / $totalShipments) * 100, 1)
            : 0.0;

        // =====================================================================
        // 2. DATA UNTUK CHART 1: DISTRIBUSI STATUS (Doughnut Chart)
        // =====================================================================
        $statuses = ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'];
        $statusChartData = [];
        foreach ($statuses as $st) {
            $statusChartData[] = (clone $baseQuery)->where('status', $st)->count();
        }

        // =====================================================================
        // 3. DATA UNTUK CHART 2: VOLUME KARGO PER CARRIER (Bar Chart)
        // =====================================================================
        $carrierCounts = Carrier::withCount(['shipments' => function ($q) use ($user) {
            if ($user && $user->isCustomer()) {
                $q->where('customer_id', $user->id);
            }
        }])->get();

        $carrierChartLabels = $carrierCounts->pluck('name')->toArray();
        $carrierChartData   = $carrierCounts->pluck('shipments_count')->toArray();

        // =====================================================================
        // 4. FILTER PENCARIAN & TABEL SHIPMENTS (Slide 10)
        // =====================================================================
        $query = (clone $baseQuery)->with(['customer', 'carrier', 'origin', 'destination']);

        // Filter No Resi / Notes
        if ($request->filled('q')) {
            $search = $request->q;
            $query->where(function ($q) use ($search) {
                $q->where('shipment_number', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        // Filter Status Lifecycle
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter Carrier
        if ($request->filled('carrier_id')) {
            $query->where('carrier_id', $request->carrier_id);
        }

        // Filter Origin & Destination Port (Slide 10)
        if ($request->filled('origin_id')) {
            $query->where('origin_id', $request->origin_id);
        }

        if ($request->filled('destination_id')) {
            $query->where('destination_id', $request->destination_id);
        }

        // Filter Date Range Keberangkatan (Slide 10)
        if ($request->filled('date_from')) {
            $query->whereDate('expected_departure', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('expected_departure', '<=', $request->date_to);
        }

        // Filter Keterlambatan
        if ($request->filled('delay_status')) {
            if ($request->delay_status === 'delayed') {
                $query->where('is_delayed', true);
            } elseif ($request->delay_status === 'on_time') {
                $query->where('is_delayed', false);
            }
        }

        // Sorting & Server-Side Pagination (Slide 10)
        $allowedSorts = ['created_at', 'expected_departure', 'expected_arrival', 'estimated_arrival', 'delay_hours', 'shipment_number', 'status'];
        $sortBy = in_array($request->get('sort_by'), $allowedSorts, true) ? $request->get('sort_by') : 'created_at';
        $sortDir = strtolower((string) $request->get('sort_dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $shipments = $query->orderBy($sortBy, $sortDir)->paginate(10)->withQueryString();

        // Format REST API JSON (Slide 12)
        if ($request->wantsJson()) {
            return response()->json([
                'analytics' => [
                    'total_shipments'  => $totalShipments,
                    'in_transit'       => $inTransitCount,
                    'delivered'        => $deliveredCount,
                    'delayed'          => $delayedCount,
                    'on_time_rate'     => $onTimeRate,
                    'delay_rate'       => $delayRate,
                    'exception_rate'   => $exceptionRate,
                    'open_exceptions'  => $openExceptionsCount,
                ],
                'charts' => [
                    'status_distribution' => array_combine($statuses, $statusChartData),
                    'carrier_volume'      => array_combine($carrierChartLabels, $carrierChartData),
                ],
                'shipments' => $shipments,
            ]);
        }

        $carriers = $carrierCounts;
        $locations = Location::orderBy('name')->get();

        return view('shipments.index', compact(
            'shipments',
            'totalShipments',
            'inTransitCount',
            'deliveredCount',
            'delayedCount',
            'onTimeRate',
            'delayRate',
            'exceptionRate',
            'openExceptionsCount',
            'statuses',
            'statusChartData',
            'carrierChartLabels',
            'carrierChartData',
            'carriers',
            'locations',
            'sortBy',
            'sortDir'
        ));
    }

    /**
     * Form tambah shipment baru (Hanya Admin / Operator)
     */
    public function create()
    {
        Gate::authorize('create', Shipment::class);

        $carriers = Carrier::where('is_active', true)->get();
        $locations = Location::orderBy('name')->get();
        $customers = User::where('role', 'customer')->get();

        return view('shipments.create', compact('carriers', 'locations', 'customers'));
    }

    /**
     * Menyimpan data shipment & items menggunakan ShipmentService (Slide 15)
     */
    public function store(StoreShipmentRequest $request)
    {
        $shipmentData = $request->safe()->except('items');
        $itemsData    = $request->safe()->only('items')['items'];

        $shipment = $this->shipmentService->createShipment(
            $shipmentData,
            $itemsData,
            $request->user()->id
        );

        if ($request->wantsJson()) {
            return response()->json([
                'message'  => 'Shipment berhasil dibuat!',
                'shipment' => $shipment->load('items'),
            ], 201);
        }

        return redirect()->route('shipments.show', $shipment->id)
                         ->with('success', "Shipment {$shipment->shipment_number} berhasil dibuat!");
    }

    /**
     * Menampilkan detail pengiriman, rute peta, dan riwayat tracking (Slide 07 & 09)
     */
    public function show(Request $request, Shipment $shipment)
    {
        Gate::authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'origin',
            'destination',
            'items',
            'trackingEvents.creator',
            'exceptions.logger',
        ]);

        $latestEvent = $shipment->latestTrackingEvent;
        $lat = $latestEvent->latitude ?? $shipment->origin->latitude;
        $lon = $latestEvent->longitude ?? $shipment->origin->longitude;

        // Ambil data cuaca dari Open-Meteo API
        $weather = ($lat && $lon) ? $this->weatherService->getWeather((float) $lat, (float) $lon) : null;

        if ($request->wantsJson()) {
            return response()->json([
                'shipment' => $shipment,
                'weather'  => $weather,
            ]);
        }

        return view('shipments.show', compact('shipment', 'weather'));
    }

    /**
     * Memperbarui Status Pengiriman dengan Validasi State Machine (Slide 06)
     */
    public function updateStatus(Request $request, Shipment $shipment)
    {
        Gate::authorize('update', $shipment);

        $request->validate([
            'status' => ['required', 'in:CREATED,BOOKED,PICKED_UP,IN_TRANSIT,DELIVERED'],
            'notes'  => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->shipmentService->updateStatus(
                $shipment,
                $request->status,
                $request->user()->id,
                $request->notes
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Status pengiriman berhasil diperbarui!',
                    'status'  => $shipment->status,
                ]);
            }

            return redirect()->back()->with('success', "Status berhasil diperbarui ke {$request->status}!");
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json(['error' => $e->getMessage()], 422);
            }

            return redirect()->back()->withErrors(['status' => $e->getMessage()]);
        }
    }

    /**
     * Memperbarui data pengiriman (PUT/PATCH /api/shipments/{id} - Slide 12)
     */
    public function update(UpdateShipmentRequest $request, Shipment $shipment)
    {
        Gate::authorize('update', $shipment);

        $updated = $this->shipmentService->updateShipment(
            $shipment,
            $request->validated(),
            $request->user()->id
        );

        if ($request->wantsJson()) {
            return response()->json([
                'message'  => 'Data pengiriman berhasil diperbarui!',
                'shipment' => $updated,
            ]);
        }

        return redirect()->route('shipments.show', $updated->id)
            ->with('success', "Data pengiriman {$updated->shipment_number} berhasil diperbarui!");
    }

    /**
     * Menghapus data pengiriman secara Soft Delete (Hanya Admin - DELETE /api/shipments/{id} - Slide 12)
     */
    public function destroy(Request $request, Shipment $shipment)
    {
        Gate::authorize('delete', $shipment);

        $number = $shipment->shipment_number;
        $this->shipmentService->deleteShipment($shipment, $request->user()->id);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => "Shipment {$number} berhasil dihapus (soft delete).",
            ]);
        }

        return redirect()->route('shipments.index')
            ->with('success', "Shipment {$number} berhasil dihapus!");
    }
}