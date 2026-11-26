<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Uji 1: Tamu tanpa login DITOLAK mengakses halaman kargo (HTTP 302 / Redirect Login)
     */
    public function test_guest_cannot_access_shipments(): void
    {
        $response = $this->get('/shipments');
        $response->assertRedirect('/login');
    }

    /**
     * Uji 2: Customer HANYA BISA MELIHAT kargo miliknya sendiri (Slide 05 & 13)
     */
    public function test_customer_can_view_own_shipment(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $carrier  = Carrier::create(['code' => 'TEST', 'name' => 'Carrier Test', 'transport_mode' => 'SEA']);
        $loc      = Location::create(['unlocode' => 'LOC1', 'name' => 'Port 1', 'city' => 'City', 'country_code' => 'ID', 'latitude' => 0, 'longitude' => 0]);

        $shipment = Shipment::create([
            'shipment_number'    => 'CT-OWN-001',
            'customer_id'        => $customer->id,
            'carrier_id'         => $carrier->id,
            'origin_id'          => $loc->id,
            'destination_id'     => $loc->id,
            'status'             => 'CREATED',
            'expected_departure' => now(),
            'expected_arrival'   => now()->addDays(5),
        ]);

        $response = $this->actingAs($customer)->get("/shipments/{$shipment->id}");
        $response->assertStatus(200);
    }

    /**
     * Uji 3 (KRUSIAL SLIDE 13): Customer DIBLOKIR (403 Forbidden) jika mencoba mengintip kargo orang lain!
     */
    public function test_customer_cannot_view_another_customer_shipment(): void
    {
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);

        $carrier  = Carrier::create(['code' => 'TEST', 'name' => 'Carrier Test', 'transport_mode' => 'SEA']);
        $loc      = Location::create(['unlocode' => 'LOC1', 'name' => 'Port 1', 'city' => 'City', 'country_code' => 'ID', 'latitude' => 0, 'longitude' => 0]);

        // Kargo milik Customer B
        $shipmentB = Shipment::create([
            'shipment_number'    => 'CT-B-002',
            'customer_id'        => $customerB->id,
            'carrier_id'         => $carrier->id,
            'origin_id'          => $loc->id,
            'destination_id'     => $loc->id,
            'status'             => 'CREATED',
            'expected_departure' => now(),
            'expected_arrival'   => now()->addDays(5),
        ]);

        // Customer A mencoba mengakses kargo milik Customer B -> Harus Ditolak 403 Forbidden!
        $response = $this->actingAs($customerA)->get("/shipments/{$shipmentB->id}");
        $response->assertStatus(403);
    }
}