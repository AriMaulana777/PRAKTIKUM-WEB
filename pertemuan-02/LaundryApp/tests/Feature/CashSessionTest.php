<?php

namespace Tests\Feature;

use App\Livewire\Cash\Manager;
use App\Models\CashSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\LaundryHelpers;
use Tests\TestCase;

class CashSessionTest extends TestCase
{
    use LaundryHelpers, RefreshDatabase;

    public function test_cashier_opens_and_closes_session_via_livewire(): void
    {
        $this->seedLaundry();
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));

        $page = Livewire::test(Manager::class)
            ->set('openingCash', 50000)
            ->call('open')
            ->assertHasNoErrors();

        $session = CashSession::firstOrFail();
        $this->assertSame('open', $session->status);
        $this->assertSame(50000, $session->opening_cash);

        // sesi kedua ditolak selama sesi pertama terbuka
        $page->set('openingCash', 1000)->call('open')->assertHasErrors(['openingCash']);

        $page->set('physicalCash', 49000)->call('close', $session->id)->assertHasNoErrors();

        $session->refresh();
        $this->assertSame('closed', $session->status);
        $this->assertSame(-1000, $session->difference);
    }

    public function test_only_cash_managers_and_owner_of_session_can_use_it(): void
    {
        $this->seedLaundry();
        $kasir = $this->userBy('kasir.bjm@laundry.test');
        $session = $this->openCash($kasir, $this->branchBy('BJM')->id);

        $this->actingAs($this->userBy('operator.bjm@laundry.test'));
        Livewire::test(Manager::class)->assertForbidden();

        // kasir lain (cabang lain) tidak boleh menutup sesi orang lain
        $this->actingAs($this->userBy('kasir.smd@laundry.test'));
        Livewire::test(Manager::class)->set('physicalCash', 0)->call('close', $session->id)->assertForbidden();
    }
}
