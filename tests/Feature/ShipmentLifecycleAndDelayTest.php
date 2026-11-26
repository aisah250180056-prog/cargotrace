<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ShipmentService;
use Carbon\Carbon;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentLifecycleAndDelayTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;
    protected Carrier $carrier;
    protected Location $location;
    protected ShipmentService $shipmentService;
    protected EtaService $etaService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->create(['role' => 'operator']);
        $this->carrier  = Carrier::create(['code' => 'MSC', 'name' => 'MSC Mediterranean', 'transport_mode' => 'SEA']);
        $this->location = Location::create([
            'unlocode'     => 'IDTPP',
            'name'         => 'Tanjung Priok',
            'city'         => 'Jakarta',
            'country_code' => 'ID',
            'latitude'     => -6.10,
            'longitude'    => 106.88,
        ]);

        $this->shipmentService = app(ShipmentService::class);
        $this->etaService      = app(EtaService::class);
    }

    /**
     * Uji 1: Siklus Hidup Kargo (State Machine) Sah:
     * CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED (Slide 06)
     */
    public function test_shipment_lifecycle_valid_sequential_transitions(): void
    {
        $shipment = Shipment::create([
            'shipment_number'    => 'CT-LIFE-001',
            'customer_id'        => $this->operator->id,
            'carrier_id'         => $this->carrier->id,
            'origin_id'          => $this->location->id,
            'destination_id'     => $this->location->id,
            'status'             => 'CREATED',
            'expected_departure' => now(),
            'expected_arrival'   => now()->addDays(5),
        ]);

        // 1. CREATED -> BOOKED
        $this->shipmentService->updateStatus($shipment, 'BOOKED', $this->operator->id);
        $this->assertEquals('BOOKED', $shipment->fresh()->status);

        // 2. BOOKED -> PICKED_UP
        $this->shipmentService->updateStatus($shipment, 'PICKED_UP', $this->operator->id);
        $this->assertEquals('PICKED_UP', $shipment->fresh()->status);

        // 3. PICKED_UP -> IN_TRANSIT
        $this->shipmentService->updateStatus($shipment, 'IN_TRANSIT', $this->operator->id);
        $this->assertEquals('IN_TRANSIT', $shipment->fresh()->status);

        // 4. IN_TRANSIT -> DELIVERED (Status Terminal)
        $this->shipmentService->updateStatus($shipment, 'DELIVERED', $this->operator->id);
        $this->assertEquals('DELIVERED', $shipment->fresh()->status);
        $this->assertNotNull($shipment->fresh()->actual_arrival);
    }

    /**
     * Uji 2: Validasi State Machine Menolak Lompatan Status Ilegal (Slide 06)
     * Contoh: Tidak boleh langsung dari CREATED loncat ke DELIVERED,
     * dan Status Terminal DELIVERED tidak boleh diubah kembali.
     */
    public function test_state_machine_rejects_invalid_transitions(): void
    {
        $shipment = Shipment::create([
            'shipment_number'    => 'CT-ILLEGAL-001',
            'customer_id'        => $this->operator->id,
            'carrier_id'         => $this->carrier->id,
            'origin_id'          => $this->location->id,
            'destination_id'     => $this->location->id,
            'status'             => 'CREATED',
            'expected_departure' => now(),
            'expected_arrival'   => now()->addDays(5),
        ]);

        // Coba loncat dari CREATED langsung ke DELIVERED -> Harus lempar Exception!
        $this->expectException(Exception::class);
        $this->shipmentService->updateStatus($shipment, 'DELIVERED', $this->operator->id);
    }

    /**
     * Uji 3: Delay Calculation Engine & Severity Deterministik (Slide 08 & 23)
     * Menguji kalkulasi keterlambatan: NONE, LOW (<=6 jam), MEDIUM (6-24 jam), HIGH (>24 jam)
     */
    public function test_eta_service_calculates_delay_severity_deterministically(): void
    {
        $baseArrival = Carbon::create(2026, 6, 1, 12, 0, 0);

        $shipment = Shipment::create([
            'shipment_number'    => 'CT-DELAY-001',
            'customer_id'        => $this->operator->id,
            'carrier_id'         => $this->carrier->id,
            'origin_id'          => $this->location->id,
            'destination_id'     => $this->location->id,
            'status'             => 'IN_TRANSIT',
            'expected_departure' => $baseArrival->copy()->subDays(3),
            'expected_arrival'   => $baseArrival,
            'estimated_arrival'  => $baseArrival, // Tepat waktu
        ]);

        // Kasus A: On Schedule (NONE)
        $this->etaService->recalculateDelay($shipment);
        $freshA = $shipment->fresh();
        $this->assertFalse((bool) $freshA->is_delayed);
        $this->assertEquals('NONE', $freshA->delay_severity);
        $this->assertEquals(0, $freshA->delay_hours);

        // Kasus B: Terlambat 4 Jam (LOW: <= 6 jam)
        $shipment->update(['estimated_arrival' => $baseArrival->copy()->addHours(4)]);
        $this->etaService->recalculateDelay($shipment);
        $freshB = $shipment->fresh();
        $this->assertTrue((bool) $freshB->is_delayed);
        $this->assertEquals('LOW', $freshB->delay_severity);
        $this->assertEquals(4, $freshB->delay_hours);

        // Kasus C: Terlambat 18 Jam (MEDIUM: 6 - 24 jam)
        $shipment->update(['estimated_arrival' => $baseArrival->copy()->addHours(18)]);
        $this->etaService->recalculateDelay($shipment);
        $freshC = $shipment->fresh();
        $this->assertTrue((bool) $freshC->is_delayed);
        $this->assertEquals('MEDIUM', $freshC->delay_severity);
        $this->assertEquals(18, $freshC->delay_hours);

        // Kasus D: Terlambat 48 Jam (HIGH: > 24 jam)
        $shipment->update(['estimated_arrival' => $baseArrival->copy()->addHours(48)]);
        $this->etaService->recalculateDelay($shipment);
        $freshD = $shipment->fresh();
        $this->assertTrue((bool) $freshD->is_delayed);
        $this->assertEquals('HIGH', $freshD->delay_severity);
        $this->assertEquals(48, $freshD->delay_hours);
    }
}
