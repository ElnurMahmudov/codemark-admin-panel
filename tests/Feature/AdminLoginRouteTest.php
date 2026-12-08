<?php

namespace Tests\Feature;

use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Models\AdminUser;
use App\Models\Role;
use Filament\Auth\Pages\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Livewire\Mechanisms\ComponentRegistry;
use Tests\TestCase;

class AdminLoginRouteTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_receive_a_404_on_admin_pages_and_can_open_the_separate_login(): void
    {
        $this->withoutVite();

        foreach (['/admin', '/admin/login', '/admin/projects', '/admin/testimonials', '/codmark-admin-login'] as $path) {
            $this->get($path)->assertNotFound()->assertHeaderMissing('Location');
        }

        $this->getJson('/admin/projects')->assertNotFound();
        $this->get('/codemark-admin-login')->assertOk()->assertSeeLivewire(Login::class);
    }

    public function test_livewire_login_keeps_admin_urls_and_logout_returns_to_the_new_login(): void
    {
        $this->withoutVite();
        $admin = $this->createAdmin();
        $loginPage = $this->get('/codemark-admin-login')->assertOk();
        $snapshot = $this->componentSnapshot($loginPage->getContent(), Login::class);

        $this->postJson(Livewire::getUpdateUri(), [
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => ['data.email' => $admin->email, 'data.password' => 'test-password'],
                'calls' => [['path' => '', 'method' => 'authenticate', 'params' => []]],
            ]],
        ], ['X-Livewire' => 'true'])
            ->assertOk()
            ->assertJsonPath('components.0.effects.redirect', url('/admin'));

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->get('/admin')->assertOk();
        $projects = $this->get('/admin/projects')->assertOk();
        $snapshot = $this->componentSnapshot($projects->getContent(), ListProjects::class);
        $this->get('/codemark-admin-login')->assertRedirect('/admin');

        $this->post('/admin/logout')->assertRedirect('/codemark-admin-login');
        $this->assertGuest('admin');
        $this->get('/admin')->assertNotFound();

        $this->postJson(Livewire::getUpdateUri(), [
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => [],
                'calls' => [],
            ]],
        ], ['X-Livewire' => 'true'])->assertNotFound();
    }

    public function test_invalidated_admin_session_returns_a_404(): void
    {
        $this->actingAs($this->createAdmin(), 'admin')
            ->withSession(['password_hash_admin' => 'old-password-hash'])
            ->get('/admin')
            ->assertNotFound()
            ->assertHeaderMissing('Location');

        $this->assertGuest('admin');
    }

    private function createAdmin(): AdminUser
    {
        $role = Role::create(['name' => 'super_admin', 'display_name' => 'Super Admin']);

        return AdminUser::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'password' => 'test-password',
            'role_id' => $role->id,
        ]);
    }

    private function componentSnapshot(string $html, string $component): string
    {
        preg_match_all('/wire:snapshot="([^"]+)"/', $html, $matches);
        $name = app(ComponentRegistry::class)->getName($component);

        foreach ($matches[1] as $encodedSnapshot) {
            $snapshot = html_entity_decode($encodedSnapshot, ENT_QUOTES, 'UTF-8');

            if (json_decode($snapshot, true)['memo']['name'] === $name) {
                return $snapshot;
            }
        }

        $this->fail("Missing Livewire snapshot for {$name}.");
    }
}
