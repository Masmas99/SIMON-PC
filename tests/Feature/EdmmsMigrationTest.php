<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EdmmsMigrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_login_page_and_auth_redirect(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('SIMON-PC');
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_super_admin_can_access_all_edmms_pages(): void
    {
        $admin = User::with('role')->where('username', 'superadmin')->firstOrFail();

        $pages = [
            '/dashboard',
            '/devices',
            '/monitoring/realtime',
            '/monitoring/history',
            '/monitoring/map',
            '/hardware',
            '/software',
            '/commands',
            '/alerts',
            '/reports',
            '/divisions',
            '/employees',
            '/users',
            '/settings',
        ];

        foreach ($pages as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_ajax_dashboard_and_master_endpoints_work(): void
    {
        $admin = User::with('role')->where('username', 'superadmin')->firstOrFail();

        $this->actingAs($admin)
            ->getJson('/ajax/dashboard?action=stats')
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->actingAs($admin)
            ->getJson('/ajax/monitoring?action=map')
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->actingAs($admin)
            ->postJson('/ajax/master?action=create_division', [
                'name' => 'IT Support',
                'description' => 'Divisi IT',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_restful_agent_api_flow(): void
    {
        $key = (string) config('edmms.agent_master_key');

        $this->postJson('/api/agent/register', ['hostname' => 'PC-TEST'])
            ->assertStatus(401);

        $register = $this->withHeader('X-API-KEY', $key)
            ->postJson('/api/agent/register', [
                'hostname' => 'PC-LAB-01',
                'os_name' => 'Windows',
                'agent_version' => '1.1.0',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $uuid = $register->json('data.agent_uuid');
        $token = $register->json('data.api_token');

        $this->withHeader('X-API-KEY', $key)
            ->postJson('/api/agent/heartbeat', [
                'agent_uuid' => $uuid,
                'api_token' => $token,
                'latitude' => -6.2088,
                'longitude' => 106.8456,
                'location_label' => 'Ruang Server Jakarta',
            ])
            ->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonPath('data.latest_agent_version', '1.3.2');

        $device = \App\Models\Device::where('agent_uuid', $uuid)->firstOrFail();
        $this->assertSame('gps', $device->location_source);

        $admin = User::with('role')->where('username', 'superadmin')->firstOrFail();
        $this->actingAs($admin)
            ->postJson('/ajax/commands?action=create', [
                'device_id' => 'all_online',
                'command_type' => 'update_agent',
                'payload' => '1.3.0',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        // Create and cancel a pending command, ensuring agent won't receive it
        $cancelTarget = $this->actingAs($admin)
            ->postJson('/ajax/commands?action=create', [
                'device_id' => $device->id,
                'command_type' => 'restart',
            ])
            ->assertOk();

        $cancelId = $cancelTarget->json('data.command_id');
        $this->actingAs($admin)
            ->postJson('/ajax/commands?action=cancel', [
                'command_id' => $cancelId,
            ])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
        $this->actingAs($admin)
            ->postJson('/ajax/monitoring?action=update_location', [
                'device_id' => $device->id,
                'latitude' => -7.2575,
                'longitude' => 112.7521,
                'location_label' => 'Gedung Utama Lt. 2',
            ])
            ->assertOk()
            ->assertJsonPath('data.location_source', 'manual');

        // Verify agent GPS heartbeat does not overwrite manual pin
        $this->withHeader('X-API-KEY', $key)
            ->postJson('/api/agent/heartbeat', [
                'agent_uuid' => $uuid,
                'api_token' => $token,
                'latitude' => -6.2088,
                'longitude' => 106.8456,
            ])
            ->assertOk();

        $device->refresh();
        $this->assertSame('manual', $device->location_source);
        $this->assertEqualsWithDelta(-7.2575, (float) $device->latitude, 0.0001);

        $this->withHeader('X-API-KEY', $key)
            ->postJson('/api/agent/status', [
                'agent_uuid' => $uuid,
                'api_token' => $token,
                'cpu_usage' => 35.5,
                'ram_usage' => 52.0,
                'disk_usage' => 41.2,
                'uptime_seconds' => 3600,
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->withHeader('X-API-KEY', $key)
            ->postJson('/api/agent/commands/pending', [
                'agent_uuid' => $uuid,
                'api_token' => $token,
            ])
            ->assertOk()
            ->assertJsonPath('data.command.command_type', 'update_agent');

        $this->withHeader('X-API-KEY', $key)
            ->postJson('/api/agent/commands/pending', [
                'agent_uuid' => $uuid,
                'api_token' => $token,
            ])
            ->assertOk()
            ->assertJsonPath('data.command', null);

        $this->get('/agent/download/agent.py')->assertOk();
        $this->get('/agent/download/.env')->assertStatus(404);
        $this->get("/agent/run.ps1?uuid={$uuid}&token={$token}")
            ->assertOk()
            ->assertSee('SIMON-PC')
            ->assertSee($uuid);

        // Soft-delete device and verify 410 self_uninstall signal
        \App\Models\Device::where('agent_uuid', $uuid)->update(['is_active' => false]);
        $this->withHeader('X-API-KEY', $key)
            ->postJson('/api/agent/heartbeat', [
                'agent_uuid' => $uuid,
                'api_token' => $token,
            ])
            ->assertStatus(410)
            ->assertJsonPath('data.action', 'self_uninstall');
    }
}
