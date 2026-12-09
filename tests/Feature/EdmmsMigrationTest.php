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
        $this->get('/forgot-password')->assertStatus(404)->assertSee('Halaman Tidak Ditemukan');
        $this->get('/reset-password/dummy-token')->assertStatus(404);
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

        // Verify Admin role views (all except /users)
        $roleAdmin = User::with('role')->where('username', 'admin')->firstOrFail();
        foreach (array_diff($pages, ['/users']) as $url) {
            $this->actingAs($roleAdmin)->get($url)->assertOk();
        }
        $this->actingAs($roleAdmin)->get('/users')->assertStatus(403);

        // Verify Viewer role views (read-only pages)
        $viewer = User::with('role')->where('username', 'viewer')->firstOrFail();
        $viewerPages = [
            '/dashboard',
            '/devices',
            '/monitoring/realtime',
            '/monitoring/history',
            '/monitoring/map',
            '/hardware',
            '/software',
            '/alerts',
            '/reports',
            '/settings',
        ];
        foreach ($viewerPages as $url) {
            $this->actingAs($viewer)->get($url)->assertOk();
        }
        $this->actingAs($viewer)->get('/commands')->assertStatus(403);
        $this->actingAs($viewer)->get('/users')->assertStatus(403);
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
        $key = (string) config('simonpc.agent_master_key');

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
            ->assertJsonPath('data.latest_agent_version', '1.4.11');

        $device = \App\Models\Device::where('agent_uuid', $uuid)->firstOrFail();
        $this->assertSame('gps', $device->location_source);

        $admin = User::with('role')->where('username', 'superadmin')->firstOrFail();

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
            ->assertJsonPath('data.command', null);

        $this->get('/agent/download/agent.py')->assertOk();
        $this->get('/agent/download/.env')->assertStatus(404);
        $this->get("/agent/run.ps1?uuid={$uuid}&token={$token}")
            ->assertOk()
            ->assertSee('SIMON-PC')
            ->assertSee($uuid);

        // Verify register takeover is blocked when token is missing or wrong
        $this->withHeader('X-API-KEY', $key)
            ->postJson('/api/agent/register', [
                'agent_uuid' => $uuid,
                'hostname' => 'HIJACKED',
            ])
            ->assertStatus(401);

        $this->withHeader('X-API-KEY', $key)
            ->postJson('/api/agent/register', [
                'agent_uuid' => $uuid,
                'api_token' => 'wrong-token-1234567890',
                'hostname' => 'HIJACKED',
            ])
            ->assertStatus(401);

        // Verify agent manifest returns SHA-256 hashes
        $this->getJson('/agent/manifest')
            ->assertOk()
            ->assertJsonPath('version', '1.4.11')
            ->assertJsonStructure(['files' => ['agent.py', 'popup_message.py', 'requirements.txt']]);

        // Verify monitoring:prune command runs cleanly
        $this->artisan('monitoring:prune', ['--days' => 7])->assertExitCode(0);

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

    public function test_security_rbac_csrf_get_injection_and_inactive_user(): void
    {
        $admin = User::with('role')->where('username', 'superadmin')->firstOrFail();
        $viewer = User::with('role')->where('username', 'viewer')->firstOrFail();

        // Create a valid device as admin
        $created = $this->actingAs($admin)
            ->postJson('/ajax/devices?action=create', [
                'hostname' => 'SEC-PC-01',
                'server_url' => 'https://mashudicloud.me',
            ])
            ->assertOk();
        $deviceId = $created->json('data.device_id');

        // 1. Viewer cannot access commands, mutate devices, resolve alerts, or read api_token
        $this->actingAs($viewer)->getJson('/ajax/commands?action=list')->assertStatus(403);
        $this->actingAs($viewer)->postJson('/ajax/commands?action=create', [
            'device_id' => 'all_online',
            'command_type' => 'shutdown',
        ])->assertStatus(403);
        $this->actingAs($viewer)->postJson('/ajax/devices?action=delete', ['id' => $deviceId])->assertStatus(403);
        $this->actingAs($viewer)->postJson('/ajax/alerts?action=resolve', ['alert_id' => 1])->assertStatus(403);
        $this->actingAs($viewer)
            ->getJson("/ajax/devices?action=detail&device_id={$deviceId}")
            ->assertOk()
            ->assertJsonPath('data.api_token', null);

        // 2. Mutation actions via HTTP GET must return 405 Method Not Allowed
        $this->actingAs($admin)->getJson('/ajax/master?action=create_division&name=Evil')->assertStatus(405);
        $this->actingAs($admin)->getJson('/ajax/devices?action=delete&id=' . $deviceId)->assertStatus(405);
        $this->actingAs($admin)->getJson('/ajax/commands?action=create&device_id=all&command_type=shutdown')->assertStatus(405);
        $this->actingAs($admin)->getJson('/ajax/alerts?action=resolve&alert_id=1')->assertStatus(405);

        // 3. Malicious server_url injection rejected with 422
        $this->actingAs($admin)
            ->postJson('/ajax/devices?action=create', [
                'hostname' => 'EVIL-PC',
                'server_url' => "https://evil.com'; calc.exe; #",
            ])
            ->assertStatus(422);

        // 4. Unauthenticated screenshot route redirects to login
        \Illuminate\Support\Facades\Auth::logout();
        $this->get('/monitoring/screenshot/1')->assertRedirect('/login');

        // 5. Deactivated user session is immediately rejected (including string "false" and remember_token cleared)
        $viewer->forceFill(['remember_token' => 'secret-remember-token'])->save();
        $this->actingAs($admin)
            ->postJson('/ajax/master?action=update_user', [
                'id' => $viewer->id,
                'role_id' => $viewer->role_id,
                'full_name' => $viewer->full_name,
                'username' => $viewer->username,
                'email' => $viewer->email,
                'is_active' => 'false',
            ])
            ->assertOk();

        $viewer->refresh();
        $this->assertFalse((bool) $viewer->is_active);
        $this->assertNull($viewer->remember_token);
        $this->actingAs($viewer)->getJson('/ajax/dashboard?action=stats')->assertStatus(401);

        // 6. Weak password (< 8 chars) rejected
        $this->actingAs($admin)
            ->postJson('/ajax/settings', [
                'old_password' => 'simonpc',
                'password' => '123',
            ])
            ->assertStatus(422);

        // 7. Invalid agent_uuid rejected on /api/agent/register
        $key = (string) config('simonpc.agent_master_key');
        $this->withHeader('X-API-KEY', $key)
            ->postJson('/api/agent/register', [
                'agent_uuid' => 'not-a-valid-uuid',
                'hostname' => 'BAD-PC',
            ])
            ->assertStatus(422);
    }
}
