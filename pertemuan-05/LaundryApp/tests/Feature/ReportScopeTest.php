<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\LaundryHelpers;
use App\Livewire\Reports\Viewer as ReportViewer;
use Livewire\Livewire;
use Tests\TestCase;

class ReportScopeTest extends TestCase
{
    use LaundryHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedLaundry();
        $this->makeOrder('kasir.bjm@laundry.test');
        $this->makeOrder('kasir.smd@laundry.test');
    }

    public function test_branch_admin_cannot_request_other_branch_report(): void
    {
        $smd = $this->branchBy('SMD');

        $this->actingAs($this->userBy('admin.bjm@laundry.test'))
            ->get("/reports/branches?branch_id={$smd->id}")->assertForbidden();

        $this->get("/reports/sales/export?branch_id={$smd->id}")->assertForbidden();

        // mengubah filter cabang lewat komponen Livewire juga ditolak
        Livewire::test(ReportViewer::class, ['type' => 'branches'])
            ->set('branchId', $smd->id)
            ->assertForbidden();
    }

    public function test_report_filters_update_live(): void
    {
        $this->actingAs($this->userBy('owner@laundry.test'));

        Livewire::test(ReportViewer::class, ['type' => 'sales'])
            ->assertSee('Laporan Penjualan')
            ->set('group', 'month')
            ->assertSee('Bulanan')
            ->set('from', '2026-12-31')->set('to', '2026-01-01')
            ->assertHasErrors(['to']);
    }

    public function test_branch_admin_only_sees_own_branch_in_consolidated_report(): void
    {
        $this->actingAs($this->userBy('admin.bjm@laundry.test'))
            ->get('/reports/branches')->assertOk()
            ->assertSee('Cabang Banjarmasin')
            ->assertDontSee('Cabang Samarinda');
    }

    public function test_owner_sees_all_branches(): void
    {
        $this->actingAs($this->userBy('owner@laundry.test'))
            ->get('/reports/branches')->assertOk()
            ->assertSee('Cabang Banjarmasin')->assertSee('Cabang Samarinda');
    }

    public function test_cashier_has_daily_reports_only(): void
    {
        $kasir = $this->userBy('kasir.bjm@laundry.test');

        $this->actingAs($kasir)->get('/reports/sales')->assertOk();
        $this->actingAs($kasir)->get('/reports/payments')->assertOk();
        $this->actingAs($kasir)->get('/reports/services')->assertForbidden();
        $this->actingAs($kasir)->get('/reports/receivables')->assertForbidden();
    }

    public function test_csv_export_requires_permission(): void
    {
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'))
            ->get('/reports/sales/export')->assertForbidden();

        $response = $this->actingAs($this->userBy('admin.bjm@laundry.test'))
            ->get('/reports/sales/export');

        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
    }

    public function test_receivables_lists_unpaid_orders_of_own_branch(): void
    {
        $this->actingAs($this->userBy('admin.bjm@laundry.test'))
            ->get('/reports/receivables')->assertOk()
            ->assertSee('LDR-BJM-')->assertDontSee('LDR-SMD-');
    }

    public function test_owner_dashboard_is_consolidated_and_cashier_dashboard_is_not(): void
    {
        $this->actingAs($this->userBy('owner@laundry.test'))
            ->get('/dashboard')->assertOk()->assertSee('konsolidasi semua cabang');

        $this->actingAs($this->userBy('kasir.bjm@laundry.test'))
            ->get('/dashboard')->assertOk()->assertDontSee('konsolidasi semua cabang');
    }
}
