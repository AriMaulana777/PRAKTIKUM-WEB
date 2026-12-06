<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_kasir_cannot_switch_to_branch_not_assigned(): void
    {
        $this->seed();

        $kasirBjm = User::where('email', 'kasir.bjm@laundry.test')->first();
        $smd = Branch::where('code', 'SMD')->first();

        $this->actingAs($kasirBjm)
            ->post('/branch/switch', ['branch_id' => $smd->id])
            ->assertStatus(403);
    }

    public function test_owner_can_switch_branch(): void
    {
        $this->seed();

        $owner = User::where('email', 'owner@laundry.test')->first();
        $smd = Branch::where('code', 'SMD')->first();

        $this->actingAs($owner)
            ->post('/branch/switch', ['branch_id' => $smd->id])
            ->assertRedirect();

        $this->assertEquals($smd->id, session('active_branch_id'));
    }

    public function test_inactive_user_cannot_login(): void
    {
        $this->seed();

        User::where('email', 'kasir.bjm@laundry.test')->update(['is_active' => false]);

        $this->post('/login', [
            'email' => 'kasir.bjm@laundry.test',
            'password' => 'password',
        ]);

        $this->assertGuest();
    }
}
