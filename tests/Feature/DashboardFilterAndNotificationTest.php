<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardFilterAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_filters_sorting_and_rates_use_database_data(): void
    {
        $admin    = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $maersk = Carrier::create(['code' => 'MAEU', 'name' => 'Maersk Line', 'transport_mode' => 'SEA']);
        $garuda = Carrier::create(['code' => 'GIA', 'name' => 'Garuda Cargo', 'transport_mode' => 'AIR']);

        $priok     = Location::create(['unlocode' => 'IDJKT', 'name' => 'Tanjung Priok', 'city' => 'Jakarta', 'country_code' => 'ID', 'latitude' => -6.10, 'longitude' => 106.88]);
        $rotterdam = Location::create(['unlocode' => 'NLRTM', 'name' => 'Rotterdam', 'city' => 'Rotterdam', 'country_code' => 'NL', 'latitude' => 51.90, 'longitude' => 4.33]);
        $singapore = Location::create(['unlocode' => 'SGSIN', 'name' => 'Singapore', 'city' => 'Singapore', 'country_code' => 'SG', 'latitude' => 1.29, 'longitude' => 103.85]);

        Shipment::create([
            'shipment_number'    => 'CT-FLT-001',
            'customer_id'        => $customer->id,
            'carrier_id'         => $maersk->id,
            'origin_id'          => $priok->id,
            'destination_id'     => $rotterdam->id,
            'status'             => 'IN_TRANSIT',
            'expected_departure' => '2026-11-10 08:00:00',
            'expected_arrival'   => '2026-11-20 08:00:00',
            'estimated_arrival'  => '2026-11-21 02:00:00',
            'is_delayed'         => true,
            'delay_hours'        => 18,
            'delay_severity'     => 'MEDIUM',
        ]);

        Shipment::create([
            'shipment_number'    => 'CT-FLT-002',
            'customer_id'        => $customer->id,
            'carrier_id'         => $garuda->id,
            'origin_id'          => $singapore->id,
            'destination_id'     => $rotterdam->id,
            'status'             => 'DELIVERED',
            'expected_departure' => '2026-11-25 08:00:00',
            'expected_arrival'   => '2026-11-28 08:00:00',
            'estimated_arrival'  => '2026-11-28 08:00:00',
            'is_delayed'         => false,
            'delay_hours'        => 0,
            'delay_severity'     => 'NONE',
        ]);

        $response = $this->actingAs($admin)->getJson('/api/shipments?origin_id=' . $priok->id . '&carrier_id=' . $maersk->id . '&date_from=2026-11-01&date_to=2026-11-15&sort_by=delay_hours&sort_dir=asc');

        $response->assertStatus(200)
            ->assertJsonPath('analytics.total_shipments', 2)
            ->assertJsonPath('analytics.delay_rate', 50)
            ->assertJsonCount(1, 'shipments.data')
            ->assertJsonPath('shipments.data.0.shipment_number', 'CT-FLT-001');

        $htmlResponse = $this->actingAs($admin)->get('/shipments?carrier_id=' . $maersk->id . '&sort_by=delay_hours&sort_dir=desc');
        $htmlResponse->assertStatus(200)
            ->assertSee('Delay Rate: 50%')
            ->assertSee('Exception Rate: 0%')
            ->assertSee('CT-FLT-001');
    }

    public function test_in_app_notification_on_status_change_and_mark_as_read_authorization(): void
    {
        $operator  = User::factory()->create(['role' => 'operator']);
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);

        $carrier  = Carrier::create(['code' => 'MSC', 'name' => 'MSC', 'transport_mode' => 'SEA']);
        $location = Location::create(['unlocode' => 'IDJKT', 'name' => 'Priok', 'city' => 'Jakarta', 'country_code' => 'ID', 'latitude' => -6.10, 'longitude' => 106.88]);

        $shipment = Shipment::create([
            'shipment_number'    => 'CT-NOTIF-001',
            'customer_id'        => $customerA->id,
            'carrier_id'         => $carrier->id,
            'origin_id'          => $location->id,
            'destination_id'     => $location->id,
            'status'             => 'CREATED',
            'expected_departure' => now(),
            'expected_arrival'   => now()->addDays(5),
        ]);

        app(ShipmentService::class)->updateStatus($shipment, 'BOOKED', $operator->id);

        $notification = Notification::where('user_id', $customerA->id)->first();
        $this->assertNotNull($notification);
        $this->assertFalse($notification->is_read);

        // Customer B cannot mark Customer A's notification as read
        $this->actingAs($customerB)
            ->patch("/notifications/{$notification->id}/read")
            ->assertStatus(403);

        // Customer A can mark their own notification as read
        $this->actingAs($customerA)
            ->patch("/notifications/{$notification->id}/read")
            ->assertRedirect();

        $this->assertTrue($notification->fresh()->is_read);
    }

    public function test_only_admin_can_access_audit_logs_page(): void
    {
        $admin    = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        AuditLog::create([
            'user_id'     => $admin->id,
            'action'      => 'CREATE_SHIPMENT',
            'entity_type' => Shipment::class,
            'entity_id'   => 1,
            'new_values'  => ['status' => 'CREATED'],
            'ip_address'  => '127.0.0.1',
        ]);

        $this->actingAs($customer)->get('/audit-logs')->assertStatus(403);
        $this->actingAs($admin)->get('/audit-logs?action=CREATE_SHIPMENT')->assertStatus(200);
    }
}
