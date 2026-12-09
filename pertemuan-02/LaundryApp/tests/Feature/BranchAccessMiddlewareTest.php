<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureBranchAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\LaundryHelpers;
use Tests\TestCase;

class BranchAccessMiddlewareTest extends TestCase
{
    use LaundryHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedLaundry();
    }

    public function test_every_application_route_uses_branch_middleware_stack(): void
    {
        foreach (app('router')->getRoutes() as $route) {
            $uri = $route->uri();
            if (in_array($uri, ['/', 'up']) || str_starts_with($uri, 'livewire') || str_contains($route->getName() ?? '', 'password')
                || in_array($uri, ['login', 'logout', 'forgot-password', 'reset-password', 'reset-password/{token}', 'verify-email', 'verify-email/{id}/{hash}', 'email/verification-notification', 'confirm-password']) || $uri === 'storage/{path}') {
                continue;
            }

            $this->assertContains('branch.active', $route->gatherMiddleware(), "Route {$uri} belum memakai SetActiveBranch");
            $this->assertContains(EnsureBranchAccess::class, $route->gatherMiddleware(), "Route {$uri} belum memakai EnsureBranchAccess");
        }
    }

    public function test_forged_active_branch_in_session_is_reset_to_assigned_branch(): void
    {
        $bjm = $this->makeOrder('kasir.bjm@laundry.test');
        $smd = $this->makeOrder('kasir.smd@laundry.test');

        // kasir BJM memalsukan cabang aktif menjadi SMD di session
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'))
            ->withSession(['active_branch_id' => $this->branchBy('SMD')->id])
            ->get('/orders')
            ->assertOk()
            ->assertSee($bjm->order_number)
            ->assertDontSee($smd->order_number);
    }

    public function test_url_of_other_branch_is_forbidden_by_middleware_before_page_loads(): void
    {
        $smdOrder = $this->makeOrder('kasir.smd@laundry.test');
        $kasirBjm = $this->userBy('kasir.bjm@laundry.test');

        foreach (["/orders/{$smdOrder->id}", "/orders/{$smdOrder->id}/receipt", "/orders/{$smdOrder->id}/payments/create"] as $url) {
            $this->actingAs($kasirBjm)->get($url)->assertForbidden();
        }

        // owner dan kasir cabang yang sama tetap boleh
        $this->actingAs($this->userBy('owner@laundry.test'))->get("/orders/{$smdOrder->id}")->assertOk();
        $this->actingAs($this->userBy('kasir.smd@laundry.test'))->get("/orders/{$smdOrder->id}")->assertOk();
    }

    public function test_user_without_branch_assignment_is_blocked(): void
    {
        $user = $this->userBy('operator.bjm@laundry.test');
        $user->branches()->detach();

        $this->actingAs($user)->get('/dashboard')->assertForbidden();
    }
}
