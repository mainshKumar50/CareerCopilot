<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaInstallPlacementTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_has_distinct_desktop_and_mobile_install_cards(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('data-pwa-placement="sidebar"', false)
            ->assertSee('data-pwa-placement="mobile"', false)
            ->assertSee('data-pwa-install-message', false)
            ->assertSee('data-pwa-install-button', false);
    }
}
