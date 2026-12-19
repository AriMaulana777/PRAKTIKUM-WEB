<?php

namespace Tests\Feature;

use App\Models\CashSession;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Services\DashboardService;
use App\Services\PaymentService;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Concerns\LaundryHelpers;
use Tests\TestCase;

/**
 * Pertemuan 6: branch scope laporan, akurasi total, akses by-branch hanya owner,
 * serta dashboard owner vs cabang.
 */
class ReportScopeTest extends TestCase
{
    use LaundryHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedLaundry();
    }

    private function rp(int|float $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    private function asKasirBjm(): static
    {
        return $this->actingAs($this->userBy('kasir.bjm@laundry.test'))
            ->withSession(['active_branch_id' => $this->branchBy('BJM')->id]);
    }

    private function asOwner(?int $activeBranchId = null): static
    {
        return $this->actingAs($this->userBy('owner@laundry.test'))
            ->withSession(['active_branch_id' => $activeBranchId ?? $this->branchBy('BJM')->id]);
    }

    private function orderBjm(int $kg = 3): Order
    {
        return $this->makeOrder('kasir.bjm@laundry.test', [['service_id' => $this->serviceId('KIL-CS'), 'quantity' => $kg]]);
    }

    private function orderSmd(int $kg = 5): Order
    {
        return $this->makeOrder('kasir.smd@laundry.test', [['service_id' => $this->serviceId('KIL-CS'), 'quantity' => $kg]]);
    }

    private function pay(Order $order, int $amount, string $method = 'CASH'): Payment
    {
        $kasir = $this->userBy($order->branch_id === $this->branchBy('SMD')->id ? 'kasir.smd@laundry.test' : 'kasir.bjm@laundry.test');
        if (!CashSession::where('cashier_id', $kasir->id)->where('status', 'open')->exists()) {
            $this->openCash($kasir, $order->branch_id);
        }

        return app(PaymentService::class)->recordPayment($order, [
            'amount' => $amount,
            'payment_method_id' => $this->methodId($method),
            'idempotency_key' => (string) Str::uuid(),
        ], $kasir->id);
    }

    // ---------------------------------------------------------------- migration

    public function test_report_composite_indexes_exist(): void
    {
        $this->assertTrue(Schema::hasIndex('orders', 'idx_orders_report'));
        $this->assertTrue(Schema::hasIndex('payments', 'idx_payments_report'));
    }

    // -------------------------------------------------------------- akses & scope

    public function test_kasir_cannot_access_by_branch_report(): void
    {
        $this->asKasirBjm()->get('/reports/by-branch')->assertForbidden();
        $this->asKasirBjm()->get('/reports/by-branch/export')->assertForbidden();
    }

    public function test_branch_admin_cannot_access_by_branch_report(): void
    {
        $this->actingAs($this->userBy('admin.bjm@laundry.test'))->get('/reports/by-branch')->assertForbidden();
    }

    public function test_owner_can_access_by_branch_report(): void
    {
        $this->orderBjm();
        $this->orderSmd();

        $this->asOwner()->get('/reports/by-branch')->assertOk()
            ->assertSee('Cabang Banjarmasin')->assertSee('Cabang Samarinda');
    }

    public function test_kasir_cannot_override_branch_via_url(): void
    {
        $bjm = $this->orderBjm(3);
        $smd = $this->orderSmd(5);
        $this->assertNotSame($bjm->total_amount, $smd->total_amount);

        $smdBranch = $this->branchBy('SMD');
        $response = $this->asKasirBjm()->get("/reports/sales?branch_id={$smdBranch->id}");

        // tidak ditolak, tetapi tetap terkunci ke cabang BJM
        $response->assertOk()
            ->assertSee($this->rp($bjm->total_amount))
            ->assertDontSee($this->rp($smd->total_amount))
            ->assertSee('Cabang Banjarmasin')
            ->assertDontSee('Cabang Samarinda');

        // berlaku juga untuk laporan lain dan ekspor
        $this->asKasirBjm()->get("/reports/receivables?branch_id={$smdBranch->id}")->assertOk()
            ->assertSee($bjm->order_number)->assertDontSee($smd->order_number);
    }

    public function test_owner_can_choose_branch_for_branch_reports(): void
    {
        $bjm = $this->orderBjm(3);
        $smd = $this->orderSmd(5);
        $smdBranch = $this->branchBy('SMD');

        // cabang aktif BJM, tetapi owner memilih SMD
        $this->asOwner()->get("/reports/sales?branch_id={$smdBranch->id}")->assertOk()
            ->assertSee($this->rp($smd->total_amount))->assertDontSee($this->rp($bjm->total_amount));

        // tanpa pilihan: memakai cabang aktif
        $this->asOwner()->get('/reports/sales')->assertOk()
            ->assertSee($this->rp($bjm->total_amount))->assertDontSee($this->rp($smd->total_amount));

        // cabang yang tidak ada ditolak
        $this->asOwner()->get('/reports/sales?branch_id=999999')->assertStatus(422);
    }

    public function test_kasir_report_menu_hides_by_branch_but_owner_sees_it(): void
    {
        $this->asKasirBjm()->get('/reports')->assertOk()
            ->assertSee('Penjualan per Periode')->assertDontSee('Penjualan per Cabang');

        $this->asOwner()->get('/reports')->assertOk()->assertSee('Penjualan per Cabang');
    }

    public function test_operator_has_no_report_access(): void
    {
        $this->actingAs($this->userBy('operator.bjm@laundry.test'))->get('/reports/sales')->assertForbidden();
    }

    // -------------------------------------------------------------- akurasi angka

    public function test_sales_report_totals_match_orders_and_exclude_cancelled(): void
    {
        $a = $this->orderBjm(3);
        $b = $this->orderBjm(4);
        $cancelled = $this->orderBjm(10);
        Order::whereKey($cancelled->id)->update(['status' => 'cancelled']);

        $expected = (int) Order::where('branch_id', $this->branchBy('BJM')->id)
            ->where('status', '!=', 'cancelled')->sum('total_amount');
        $this->assertSame($a->total_amount + $b->total_amount, $expected);

        $this->asKasirBjm()->get('/reports/sales')->assertOk()
            ->assertSee($this->rp($expected))
            ->assertDontSee($this->rp($expected + $cancelled->total_amount));

        // service dan halaman memberi angka yang sama
        $rows = app(ReportService::class)->salesByPeriod($this->branchBy('BJM')->id, now()->startOfMonth(), now());
        $this->assertSame($expected, (int) $rows->sum('revenue'));
        $this->assertSame(2, (int) $rows->sum('order_count'));
    }

    public function test_sales_report_splits_paid_and_unpaid_revenue(): void
    {
        $paid = $this->orderBjm(3);
        $this->pay($paid, $paid->total_amount);
        $unpaid = $this->orderBjm(4);

        $rows = app(ReportService::class)->salesByPeriod($this->branchBy('BJM')->id, now()->startOfMonth(), now());

        $this->assertSame($paid->total_amount + $unpaid->total_amount, (int) $rows->sum('revenue'));
        $this->assertSame($paid->total_amount, (int) $rows->sum('paid_revenue'));
    }

    public function test_sales_report_can_group_by_week_and_month(): void
    {
        $this->orderBjm(3);
        $this->orderBjm(4);
        $old = $this->orderBjm(2);
        Order::whereKey($old->id)->update(['received_at' => now()->subMonths(2)]);

        $branch = $this->branchBy('BJM')->id;
        $from = now()->subMonths(3);

        $this->assertCount(2, app(ReportService::class)->salesByPeriod($branch, $from, now(), 'month'));
        $this->assertSame(
            (int) Order::where('branch_id', $branch)->sum('total_amount'),
            (int) app(ReportService::class)->salesByPeriod($branch, $from, now(), 'week')->sum('revenue')
        );

        $this->asKasirBjm()->get('/reports/sales?group=month&from='.$from->format('Y-m-d'))->assertOk()->assertSee('Bulan');
    }

    public function test_by_service_report_groups_per_service_with_qty_per_unit(): void
    {
        $this->orderBjm(3);
        $this->orderBjm(4);

        $response = $this->asKasirBjm()->get('/reports/by-service')->assertOk()
            ->assertSee('Cuci Setrika Kiloan')->assertSee('Kiloan');

        // total qty per satuan: 3 kg + 4 kg = 7 kg
        $this->assertMatchesRegularExpression('/<span>7<\/span>\s*kg/', $response->getContent());

        $rows = app(ReportService::class)->byService($this->branchBy('BJM')->id, now()->startOfMonth(), now());
        $this->assertCount(1, $rows);
        $this->assertSame(2, (int) $rows->first()->order_count);
    }

    public function test_by_payment_method_report_matches_payments_table(): void
    {
        $o1 = $this->orderBjm(3);
        $o2 = $this->orderBjm(4);
        $this->pay($o1, 10000, 'CASH');
        $this->pay($o2, 15000, 'TRF-BCA');

        $expected = (int) Payment::where('branch_id', $this->branchBy('BJM')->id)->where('status', 'posted')->sum('amount');
        $this->assertSame(25000, $expected);

        $this->asKasirBjm()->get('/reports/by-payment-method')->assertOk()->assertSee($this->rp($expected));
        $rows = app(ReportService::class)->byPaymentMethod($this->branchBy('BJM')->id, now()->startOfMonth(), now());
        $this->assertCount(2, $rows);
    }

    public function test_by_branch_total_equals_sum_of_all_branches(): void
    {
        $a = $this->orderBjm(3);
        $b = $this->orderSmd(5);

        $rows = app(ReportService::class)->byBranch(now()->startOfMonth(), now());

        $this->assertSame($a->total_amount + $b->total_amount, (int) $rows->sum('revenue'));
        $this->assertSame(2, (int) $rows->sum('order_count'));
        $this->asOwner()->get('/reports/by-branch')->assertOk()->assertSee($this->rp($a->total_amount + $b->total_amount));
    }

    // -------------------------------------------------------------------- piutang

    public function test_receivables_only_includes_active_unpaid_orders_of_own_branch(): void
    {
        $unpaid = $this->orderBjm(3);
        $partial = $this->orderBjm(4);
        $this->pay($partial, 10000);
        $paid = $this->orderBjm(2);
        $this->pay($paid, $paid->total_amount);
        $cancelled = $this->orderBjm(5);
        Order::whereKey($cancelled->id)->update(['status' => 'cancelled']);
        $completed = $this->orderBjm(6);
        Order::whereKey($completed->id)->update(['status' => 'completed']);
        $other = $this->orderSmd(5);

        $this->asKasirBjm()->get('/reports/receivables')->assertOk()
            ->assertSee($unpaid->order_number)
            ->assertSee($partial->order_number)
            ->assertDontSee($paid->order_number)
            ->assertDontSee($cancelled->order_number)
            ->assertDontSee($completed->order_number)
            ->assertDontSee($other->order_number)
            ->assertSee($this->rp($unpaid->total_amount))
            ->assertSee($this->rp($partial->total_amount - 10000));

        $rows = app(ReportService::class)->receivables($this->branchBy('BJM')->id);
        $this->assertSame(
            $unpaid->total_amount + ($partial->total_amount - 10000),
            (int) $rows->sum('balance_due')
        );
        // terurut dari sisa terbesar
        $this->assertSame($partial->id === $rows->first()->id ? $partial->total_amount - 10000 : $unpaid->total_amount, $rows->first()->balance_due);
    }

    // --------------------------------------------------------------- filter tanggal

    public function test_date_filter_defaults_to_current_month_and_can_be_changed(): void
    {
        $recent = $this->orderBjm(3);
        $old = $this->orderBjm(4);
        Order::whereKey($old->id)->update(['received_at' => now()->subMonths(3)]);

        // default: bulan berjalan -> order lama tidak ikut
        $this->asKasirBjm()->get('/reports/sales')->assertOk()
            ->assertSee($this->rp($recent->total_amount))
            ->assertDontSee($this->rp($recent->total_amount + $old->total_amount));

        // rentang lama -> hanya order lama
        $from = now()->subMonths(4)->format('Y-m-d');
        $to = now()->subMonths(2)->format('Y-m-d');
        $this->asKasirBjm()->get("/reports/sales?from={$from}&to={$to}")->assertOk()
            ->assertSee($this->rp($old->total_amount))->assertDontSee($this->rp($recent->total_amount));
    }

    public function test_reversed_or_invalid_dates_do_not_break_the_report(): void
    {
        $order = $this->orderBjm(3);

        $this->asKasirBjm()->get('/reports/sales?from=2099-12-31&to=2000-01-01')->assertOk();
        $this->asKasirBjm()->get('/reports/sales?from=bukan-tanggal&to=%27%3B--')->assertOk()
            ->assertSee($this->rp($order->total_amount)); // jatuh ke default bulan berjalan
        $this->asKasirBjm()->get('/reports/sales?from[]=x')->assertOk();
    }

    // ----------------------------------------------------------------- ekspor CSV

    public function test_csv_export_requires_permission_and_respects_branch_scope(): void
    {
        $bjm = $this->orderBjm(3);
        $smd = $this->orderSmd(5);
        $smdBranch = $this->branchBy('SMD');

        // kasir tidak punya reports.export
        $this->asKasirBjm()->get('/reports/sales/export')->assertForbidden();

        $admin = $this->actingAs($this->userBy('admin.bjm@laundry.test'));
        $response = $admin->get("/reports/receivables/export?branch_id={$smdBranch->id}");
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        $csv = $response->streamedContent();
        $this->assertStringContainsString($bjm->order_number, $csv);
        $this->assertStringNotContainsString($smd->order_number, $csv);

        // by-branch hanya owner, juga untuk ekspor
        $this->actingAs($this->userBy('admin.bjm@laundry.test'))->get('/reports/by-branch/export')->assertForbidden();
        $this->asOwner()->get('/reports/by-branch/export')->assertOk();
    }

    public function test_csv_export_neutralizes_spreadsheet_formulas(): void
    {
        $order = $this->orderBjm(3);
        Customer::whereKey($order->customer_id)->update(['name' => '=HYPERLINK("http://evil.test","klik")']);

        $csv = $this->actingAs($this->userBy('admin.bjm@laundry.test'))
            ->get('/reports/receivables/export')->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
    }

    // ------------------------------------------------------------------ dashboard

    public function test_owner_dashboard_is_consolidated_and_kasir_dashboard_uses_branch_view(): void
    {
        $this->asOwner()->get('/dashboard')->assertOk()
            ->assertSee('Dashboard Owner')->assertSee('Performa Cabang')->assertDontSee('Dashboard Cabang');

        $this->asKasirBjm()->get('/dashboard')->assertOk()
            ->assertSee('Dashboard Cabang')->assertDontSee('Dashboard Owner')->assertDontSee('Performa Cabang');
    }

    public function test_branch_dashboard_shows_today_only_and_own_branch_only(): void
    {
        $today = $this->orderBjm(3);
        $old = $this->orderBjm(4);
        Order::whereKey($old->id)->update(['received_at' => now()->subMonth()]);
        $this->orderSmd(5);

        $summary = app(DashboardService::class)->branchSummary($this->branchBy('BJM')->id, $this->userBy('kasir.bjm@laundry.test')->id);

        $this->assertSame(1, $summary['ordersToday']);
        $this->assertSame($today->total_amount, $summary['revenueToday']);
        $this->assertSame(2, $summary['inProcess']);      // keduanya masih "received"
        $this->assertSame(0, $summary['ready']);
        $this->assertSame(2, $summary['unpaidCount']);    // order lama pun belum lunas & masih aktif
        $this->assertTrue($summary['recentOrders']->every(fn ($o) => $o->branch_id === $this->branchBy('BJM')->id));

        $this->asKasirBjm()->get('/dashboard')->assertOk()
            ->assertSee('Order Hari Ini')->assertSee($today->order_number)->assertSee($this->rp($today->total_amount));
    }

    public function test_branch_dashboard_reports_open_cash_session_of_the_cashier(): void
    {
        $kasir = $this->userBy('kasir.bjm@laundry.test');
        $branch = $this->branchBy('BJM');

        $none = app(DashboardService::class)->branchSummary($branch->id, $kasir->id);
        $this->assertNull($none['cashSession']);
        $this->asKasirBjm()->get('/dashboard')->assertOk()->assertSee('Belum ada sesi terbuka');

        $this->openCash($kasir, $branch->id, 150000);
        $this->asKasirBjm()->get('/dashboard')->assertOk()->assertSee('Terbuka')->assertSee($this->rp(150000));
    }

    public function test_operator_dashboard_hides_revenue_and_cash(): void
    {
        $this->orderBjm(3);

        $this->actingAs($this->userBy('operator.bjm@laundry.test'))
            ->withSession(['active_branch_id' => $this->branchBy('BJM')->id])
            ->get('/dashboard')->assertOk()
            ->assertSee('Order Hari Ini')->assertDontSee('Omzet Hari Ini')->assertDontSee('Sesi Kas');
    }

    public function test_owner_summary_totals_match_database(): void
    {
        $a = $this->orderBjm(3);
        $b = $this->orderSmd(5);
        $cancelled = $this->orderBjm(9);
        Order::whereKey($cancelled->id)->update(['status' => 'cancelled']);
        $this->pay($a, 10000, 'CASH');

        $s = app(DashboardService::class)->ownerSummary(now()->startOfMonth(), now());

        $this->assertSame($a->total_amount + $b->total_amount, (int) $s['totals']->revenue);
        $this->assertSame(2, (int) $s['totals']->order_count);
        $this->assertSame((int) round(($a->total_amount + $b->total_amount) / 2), (int) round($s['totals']->avg_order));
        $this->assertSame(2, $s['unpaidCount']);
        $this->assertSame($a->total_amount + $b->total_amount, (int) $s['byBranch']->sum('revenue'));
        $this->assertSame($a->total_amount + $b->total_amount, (int) $s['dailyTrend']->sum('revenue'));
        $this->assertSame(10000, (int) $s['byPaymentMethod']->sum('total'));
        $this->assertSame(3, (int) $s['byStatus']->sum()); // status juga menghitung order batal

        // angka dashboard = angka laporan per cabang
        $report = app(ReportService::class)->byBranch(now()->startOfMonth(), now());
        $this->assertSame((int) $report->sum('revenue'), (int) $s['totals']->revenue);
    }

    public function test_owner_dashboard_range_presets_and_filter(): void
    {
        $order = $this->orderBjm(3);
        Order::whereKey($order->id)->update(['received_at' => now()->subMonths(2)]);

        $this->asOwner()->get('/dashboard')->assertOk()->assertDontSee($this->rp($order->total_amount));

        $from = now()->subMonths(3)->format('Y-m-d');
        $this->asOwner()->get("/dashboard?from={$from}&to=".now()->format('Y-m-d'))->assertOk()
            ->assertSee($this->rp($order->total_amount))
            ->assertSee('Hari ini')->assertSee('7 hari')->assertSee('Bulan ini');
    }
}
