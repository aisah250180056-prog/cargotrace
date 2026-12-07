<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RestApiContractAndAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected User $customerA;
    protected User $customerB;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin       = User::factory()->create(['role' => 'admin']);
        $this->operator    = User::factory()->create(['role' => 'operator']);
        $this->customerA   = User::factory()->create(['role' => 'customer']);
        $this->customerB   = User::factory()->create(['role' => 'customer']);
        $this->carrier     = Carrier::create(['code' => 'MAEU', 'name' => 'Maersk Line', 'transport_mode' => 'SEA']);
        $this->origin      = Location::create(['unlocode' => 'IDJKT', 'name' => 'Tanjung Priok', 'city' => 'Jakarta', 'country_code' => 'ID', 'latitude' => -6.10, 'longitude' => 106.88]);
        $this->destination = Location::create(['unlocode' => 'NLRTM', 'name' => 'Port of Rotterdam', 'city' => 'Rotterdam', 'country_code' => 'NL', 'latitude' => 51.90, 'longitude' => 4.33]);
    }

    public function test_api_returns_401_json_without_stack_trace_for_unauthenticated_requests(): void
    {
        // Tanpa Accept header sekalipun, /api/* wajib mengembalikan JSON 401 bersih
        $response = $this->get('/api/shipments');

        $response->assertStatus(401)
            ->assertJson(['message' => 'Unauthenticated.'])
            ->assertJsonMissingPath('trace')
            ->assertJsonMissingPath('file');
    }

    public function test_api_returns_404_json_without_stack_trace_even_in_debug_mode(): void
    {
        config(['app.debug' => true]);
        Sanctum::actingAs($this->admin);

        $response = $this->get('/api/shipments/999999');

        $response->assertStatus(404)
            ->assertJson(['message' => 'Resource not found.'])
            ->assertJsonMissingPath('trace')
            ->assertJsonMissingPath('file');
    }

    public function test_api_returns_422_json_on_validation_error_without_stack_trace(): void
    {
        Sanctum::actingAs($this->operator);

        $response = $this->post('/api/shipments', [
            'customer_id' => $this->customerA->id,
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'errors'])
            ->assertJsonMissingPath('trace');
    }

    public function test_api_authorization_matrix_across_admin_operator_and_customer(): void
    {
        $shipmentA = Shipment::create([
            'shipment_number'    => 'CT-API-001',
            'customer_id'        => $this->customerA->id,
            'carrier_id'         => $this->carrier->id,
            'origin_id'          => $this->origin->id,
            'destination_id'     => $this->destination->id,
            'status'             => 'CREATED',
            'expected_departure' => now(),
            'expected_arrival'   => now()->addDays(5),
        ]);

        // 1. Customer tidak boleh membuat, mengubah, menghapus shipment, atau membuat carrier/location (403)
        Sanctum::actingAs($this->customerA);
        $this->post('/api/shipments', [])->assertStatus(403);
        $this->put("/api/shipments/{$shipmentA->id}", ['notes' => 'Hack'])->assertStatus(403);
        $this->delete("/api/shipments/{$shipmentA->id}")->assertStatus(403);
        $this->post('/api/carriers', ['code' => 'HACK', 'name' => 'Hack', 'transport_mode' => 'SEA'])->assertStatus(403);
        $this->post('/api/locations', ['unlocode' => 'XXXX', 'name' => 'Hack', 'city' => 'X', 'country_code' => 'ID', 'latitude' => 0, 'longitude' => 0])->assertStatus(403);

        // Customer B tidak boleh mengintip shipment Customer A (403)
        Sanctum::actingAs($this->customerB);
        $this->get("/api/shipments/{$shipmentA->id}")->assertStatus(403);

        // 2. Operator boleh POST & PUT shipment, tapi TIDAK boleh DELETE shipment atau POST carrier (403)
        Sanctum::actingAs($this->operator);
        $createRes = $this->post('/api/shipments', [
            'customer_id'        => $this->customerA->id,
            'carrier_id'         => $this->carrier->id,
            'origin_id'          => $this->origin->id,
            'destination_id'     => $this->destination->id,
            'expected_departure' => now()->toDateTimeString(),
            'expected_arrival'   => now()->addDays(7)->toDateTimeString(),
            'items'              => [
                ['item_name' => 'Electronics', 'quantity' => 5, 'weight_kg' => 100],
            ],
        ]);
        $createRes->assertStatus(201);
        $createdId = $createRes->json('shipment.id');

        $this->put("/api/shipments/{$createdId}", ['notes' => 'Updated by operator'])
            ->assertStatus(200)
            ->assertJsonPath('shipment.notes', 'Updated by operator');

        $this->delete("/api/shipments/{$createdId}")->assertStatus(403);
        $this->post('/api/carriers', ['code' => 'OPR', 'name' => 'Op', 'transport_mode' => 'SEA'])->assertStatus(403);

        // 3. Admin boleh DELETE shipment (Soft Delete) & POST carrier
        Sanctum::actingAs($this->admin);
        $this->delete("/api/shipments/{$createdId}")->assertStatus(200);
        $this->assertSoftDeleted('shipments', ['id' => $createdId]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'DELETE_SHIPMENT', 'entity_id' => $createdId]);
    }
}
