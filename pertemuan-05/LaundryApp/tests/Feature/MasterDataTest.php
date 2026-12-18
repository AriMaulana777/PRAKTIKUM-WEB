<?php

namespace Tests\Feature;

use App\Livewire\BranchPrices\Form as BranchPriceForm;
use App\Livewire\BranchPrices\Index as BranchPriceIndex;
use App\Livewire\Branches\Form as BranchForm;
use App\Livewire\Branches\Index as BranchIndex;
use App\Livewire\Customers\Form as CustomerForm;
use App\Livewire\Customers\Index as CustomerIndex;
use App\Livewire\PaymentMethods\Form as PaymentMethodForm;
use App\Livewire\PaymentMethods\Index as PaymentMethodIndex;
use App\Livewire\ServiceCategories\Form as CategoryForm;
use App\Livewire\ServiceCategories\Index as CategoryIndex;
use App\Livewire\Services\Form as ServiceForm;
use App\Livewire\Services\Index as ServiceIndex;
use App\Models\AuditLog;
use App\Models\BranchServicePrice;
use App\Models\Customer;
use App\Models\PaymentMethod;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\LaundryHelpers;
use Tests\TestCase;

/** Pertemuan 2: master data + pelanggan (Modul 2, bagian 14 "Uji Manual" dan checklist verifikasi akhir). */
class MasterDataTest extends TestCase
{
    use LaundryHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedLaundry();
    }

    // ---------- Seeder (checklist: 4 kategori, 9 layanan, 2 harga SMD, 5 metode, 5 pelanggan) ----------
    public function test_seeders_create_the_data_required_by_module_2(): void
    {
        $this->assertSame(4, ServiceCategory::count());
        $this->assertSame(9, Service::count());
        $this->assertSame(2, BranchServicePrice::count());
        $this->assertSame(5, PaymentMethod::count());
        $this->assertSame(5, Customer::count());
        $this->assertSame(3, Service::whereHas('category', fn ($q) => $q->where('name', 'Kiloan'))->count());
        $this->assertTrue(BranchServicePrice::where('branch_id', $this->branchBy('SMD')->id)->count() === 2);
    }

    // ---------- Akses: master data owner/admin_cabang, pelanggan semua role (uji manual 10-12) ----------
    public function test_master_data_is_forbidden_for_cashier_but_customers_are_open(): void
    {
        $kasir = $this->userBy('kasir.bjm@laundry.test');

        foreach (['/service-categories', '/services', '/branch-prices', '/payment-methods'] as $url) {
            $this->actingAs($kasir)->get($url)->assertForbidden();
        }
        $this->actingAs($kasir)->get('/customers')->assertOk();
        $this->actingAs($kasir)->get('/customers/create')->assertOk();

        // aksi tulis ditolak juga (setara POST ke /payment-methods => 403)
        Livewire::actingAs($kasir)->test(PaymentMethodForm::class)->assertForbidden();
        Livewire::actingAs($kasir)->test(PaymentMethodIndex::class)->assertForbidden();
        Livewire::actingAs($kasir)->test(CategoryIndex::class)->assertForbidden();
    }

    public function test_owner_and_branch_admin_can_open_master_data(): void
    {
        foreach (['owner@laundry.test', 'admin.bjm@laundry.test'] as $email) {
            $user = $this->userBy($email);
            foreach (['/service-categories', '/services', '/branch-prices', '/payment-methods', '/customers'] as $url) {
                $this->actingAs($user)->get($url)->assertOk();
            }
        }
    }

    public function test_every_role_can_manage_customers_and_only_owner_manages_branches(): void
    {
        foreach (['operator.bjm@laundry.test', 'keuangan@laundry.test', 'kasir.smd@laundry.test'] as $email) {
            $this->actingAs($this->userBy($email))->get('/customers')->assertOk();
        }

        $this->actingAs($this->userBy('admin.bjm@laundry.test'))->get('/branches')->assertForbidden();
        $this->actingAs($this->userBy('owner@laundry.test'))->get('/branches')->assertOk();
    }

    // ---------- Kategori layanan (uji manual 1-3) ----------
    public function test_service_categories_crud_and_delete_is_blocked_while_used(): void
    {
        $this->actingAs($this->userBy('admin.bjm@laundry.test'));

        Livewire::test(CategoryIndex::class)->assertSee('Kiloan')->assertSee('Karpet');

        Livewire::test(CategoryForm::class)
            ->set('name', 'Lainnya')->set('description', 'Layanan lain')->set('sortOrder', 9)
            ->call('save')->assertRedirect(route('service-categories.index'));
        $lain = ServiceCategory::where('name', 'Lainnya')->firstOrFail();
        $this->assertSame(9, $lain->sort_order);

        Livewire::test(CategoryForm::class, ['category' => $lain])->set('sortOrder', 5)->call('save')->assertHasNoErrors();
        $this->assertSame(5, $lain->fresh()->sort_order);

        Livewire::test(CategoryForm::class)->set('name', 'Lainnya')->call('save')->assertHasErrors(['name']);

        // hapus: kategori kosong boleh, kategori yang dipakai layanan diblokir
        Livewire::test(CategoryIndex::class)->call('delete', $lain->id);
        $this->assertNull(ServiceCategory::find($lain->id));

        $kiloan = ServiceCategory::where('name', 'Kiloan')->first();
        Livewire::test(CategoryIndex::class)->call('delete', $kiloan->id)
            ->assertSee('Kategori masih dipakai oleh layanan. Nonaktifkan saja.');
        $this->assertNotNull(ServiceCategory::find($kiloan->id));
    }

    public function test_inactive_category_makes_services_unavailable_for_orders(): void
    {
        $kiloan = ServiceCategory::where('name', 'Kiloan')->first();
        $kiloan->update(['is_active' => false]);

        $this->assertFalse(app(PricingService::class)->isAvailable($this->branchBy('BJM')->id, $this->serviceId('KIL-CS')));
        $this->assertTrue(app(PricingService::class)->isAvailable($this->branchBy('BJM')->id, $this->serviceId('STN-KMJ')));
    }

    // ---------- Layanan (uji manual 4-5) ----------
    public function test_services_filter_by_category_search_and_crud(): void
    {
        $this->actingAs($this->userBy('owner@laundry.test'));
        $kiloan = ServiceCategory::where('name', 'Kiloan')->first();

        Livewire::test(ServiceIndex::class)
            ->set('categoryId', $kiloan->id)
            ->assertSee('Cuci Setrika Kiloan')->assertSee('Setrika Saja')->assertDontSee('Kemeja')->assertDontSee('Deep Clean Sepatu');

        Livewire::test(ServiceIndex::class)->set('search', 'STN-JAS')->assertSee('Jas')->assertDontSee('Kemeja');

        Livewire::test(ServiceForm::class)
            ->set('categoryId', $kiloan->id)->set('code', 'STN-DASI')->set('name', 'Dasi')->set('unit', 'pcs')
            ->set('basePrice', 7000)->set('minimumQuantity', 1)->set('quantityStep', 1)->set('estimatedHours', 24)
            ->call('save')->assertRedirect(route('services.index'));
        $this->assertDatabaseHas('services', ['code' => 'STN-DASI', 'unit' => 'pcs', 'base_price' => 7000]);

        // validasi sesuai modul: kode unik, satuan harus salah satu dari kg/pcs/pasang/m2, step >= 0.001
        Livewire::test(ServiceForm::class)
            ->set('categoryId', $kiloan->id)->set('code', 'KIL-CS')->set('name', 'X')->set('unit', 'liter')
            ->set('basePrice', 1000)->set('minimumQuantity', 0)->set('quantityStep', 0)->set('estimatedHours', 1)
            ->call('save')->assertHasErrors(['code', 'unit', 'quantityStep']);

        $dasi = Service::where('code', 'STN-DASI')->first();
        Livewire::test(ServiceIndex::class)->call('delete', $dasi->id);
        $this->assertNull(Service::find($dasi->id));
    }

    public function test_deleting_a_service_used_by_orders_is_blocked_gracefully(): void
    {
        $this->makeOrder();
        $this->actingAs($this->userBy('owner@laundry.test'));

        Livewire::test(ServiceIndex::class)
            ->call('delete', $this->serviceId('KIL-CS'))
            ->assertSee('Layanan sudah tercatat pada order. Nonaktifkan saja.');

        $this->assertNotNull(Service::where('code', 'KIL-CS')->first());
    }

    public function test_service_price_change_is_audited(): void
    {
        $service = Service::where('code', 'KIL-CS')->first();
        $this->actingAs($this->userBy('owner@laundry.test'));

        Livewire::test(ServiceForm::class, ['service' => $service])->set('basePrice', 8500)->call('save')->assertHasNoErrors();

        $log = AuditLog::where('action', 'service.price_changed')->first();
        $this->assertSame(8000, $log->old_values['base_price']);
        $this->assertSame(8500, $log->new_values['base_price']);
    }

    // ---------- Harga cabang (uji manual 6-8) ----------
    public function test_branch_price_list_defaults_to_active_branch_and_filters_smd(): void
    {
        $smd = $this->branchBy('SMD');
        $this->actingAs($this->userBy('admin.bjm@laundry.test'));

        // default = cabang aktif (BJM) => belum ada harga khusus
        Livewire::test(BranchPriceIndex::class)->assertSee('Belum ada harga khusus. Harga pusat akan dipakai.');

        // filter SMD => 2 baris
        Livewire::test(BranchPriceIndex::class)->set('branchId', $smd->id)
            ->assertSee('Cuci Setrika Kiloan')->assertSee('Deep Clean Sepatu')->assertSee('8.800')->assertSee('40.000')->assertSee('selamanya');
    }

    public function test_create_branch_price_and_it_overrides_central_price(): void
    {
        $bjm = $this->branchBy('BJM');
        $this->actingAs($this->userBy('admin.bjm@laundry.test'));

        Livewire::test(BranchPriceForm::class)
            ->set('branchId', $bjm->id)->set('serviceId', $this->serviceId('KIL-CS'))->set('price', 8500)
            ->set('effectiveFrom', now()->subDay()->format('Y-m-d\TH:i'))
            ->call('save')->assertHasNoErrors();

        $this->assertSame(8500, app(PricingService::class)->priceFor($bjm->id, $this->serviceId('KIL-CS')));
        $this->assertTrue(AuditLog::where('action', 'price.created')->exists());
    }

    public function test_overlapping_branch_price_ranges_are_rejected(): void
    {
        $smd = $this->branchBy('SMD');
        $this->actingAs($this->userBy('owner@laundry.test'));

        // seeder: SMD + KIL-CS berlaku sejak awal tahun tanpa batas akhir => rentang apa pun yang beririsan ditolak
        Livewire::test(BranchPriceForm::class)
            ->set('branchId', $smd->id)->set('serviceId', $this->serviceId('KIL-CS'))->set('price', 9000)
            ->set('effectiveFrom', now()->addDay()->format('Y-m-d\TH:i'))
            ->call('save')
            ->assertHasErrors(['effectiveFrom'])
            ->assertSee('Sudah ada harga cabang yang berlaku pada rentang tanggal tersebut.');

        $this->assertSame(2, BranchServicePrice::count());

        // rentang yang menelan harga lama seluruhnya juga ditolak
        Livewire::test(BranchPriceForm::class)
            ->set('branchId', $smd->id)->set('serviceId', $this->serviceId('KIL-CS'))->set('price', 9000)
            ->set('effectiveFrom', now()->subYears(2)->format('Y-m-d\TH:i'))
            ->set('effectiveUntil', now()->addYears(2)->format('Y-m-d\TH:i'))
            ->call('save')->assertHasErrors(['effectiveFrom']);

        // rentang berurutan yang tidak beririsan diterima (harga lama dipendekkan lebih dulu)
        $old = BranchServicePrice::where('branch_id', $smd->id)->where('service_id', $this->serviceId('KIL-CS'))->first();
        $old->update(['effective_until' => now()->addDays(10)]);

        Livewire::test(BranchPriceForm::class)
            ->set('branchId', $smd->id)->set('serviceId', $this->serviceId('KIL-CS'))->set('price', 9000)
            ->set('effectiveFrom', now()->addDays(11)->format('Y-m-d\TH:i'))
            ->call('save')->assertHasNoErrors();

        // edit baris sendiri tidak dianggap tumpang tindih dengan dirinya
        Livewire::test(BranchPriceForm::class, ['price' => $old->fresh()])->set('price', 8900)->call('save')->assertHasNoErrors();
        $this->assertSame(8900, $old->fresh()->price);
    }

    public function test_end_date_must_not_be_before_start_date_and_delete_falls_back_to_central_price(): void
    {
        $smd = $this->branchBy('SMD');
        $this->actingAs($this->userBy('owner@laundry.test'));

        Livewire::test(BranchPriceForm::class)
            ->set('branchId', $smd->id)->set('serviceId', $this->serviceId('STN-JAS'))->set('price', 1)
            ->set('effectiveFrom', '2026-12-10T10:00')->set('effectiveUntil', '2026-12-01T10:00')
            ->call('save')->assertHasErrors(['effectiveUntil']);

        $row = BranchServicePrice::where('branch_id', $smd->id)->where('service_id', $this->serviceId('KIL-CS'))->first();
        Livewire::test(BranchPriceIndex::class)->set('branchId', $smd->id)->call('delete', $row->id);

        $this->assertSame(8000, app(PricingService::class)->priceFor($smd->id, $this->serviceId('KIL-CS')));
        $this->assertTrue(AuditLog::where('action', 'price.deleted')->exists());
    }

    // ---------- Metode pembayaran ----------
    public function test_payment_methods_crud_and_validation(): void
    {
        $this->actingAs($this->userBy('owner@laundry.test'));

        Livewire::test(PaymentMethodIndex::class)->assertSee('Transfer BCA')->assertSee('E-Wallet');

        Livewire::test(PaymentMethodForm::class)
            ->set('code', 'VA-BNI')->set('name', 'Virtual Account BNI')->set('type', 'transfer')->set('sortOrder', 6)
            ->call('save')->assertRedirect(route('payment-methods.index'));
        $this->assertDatabaseHas('payment_methods', ['code' => 'VA-BNI', 'sort_order' => 6]);

        Livewire::test(PaymentMethodForm::class)->set('code', 'CASH')->set('name', 'Dobel')->set('type', 'cash')
            ->call('save')->assertHasErrors(['code']);
        Livewire::test(PaymentMethodForm::class)->set('code', 'X1')->set('name', 'Salah')->set('type', 'cek')
            ->call('save')->assertHasErrors(['type']);

        $new = PaymentMethod::where('code', 'VA-BNI')->first();
        Livewire::test(PaymentMethodIndex::class)->call('delete', $new->id);
        $this->assertNull(PaymentMethod::find($new->id));
    }

    // ---------- Pelanggan (uji manual 9, 11) ----------
    public function test_customers_search_by_name_phone_email_and_type_filter(): void
    {
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));
        Customer::where('name', 'Siti Aminah')->update(['email' => 'siti@example.test']);

        Livewire::test(CustomerIndex::class)->set('search', 'Budi')->assertSee('Budi Santoso')->assertDontSee('Siti Aminah');
        Livewire::test(CustomerIndex::class)->set('search', '081200000004')->assertSee('Rina Wulandari');
        Livewire::test(CustomerIndex::class)->set('search', 'siti@example')->assertSee('Siti Aminah');
        Livewire::test(CustomerIndex::class)->set('type', 'korporat')
            ->assertSee('Hotel Grand Mulia')->assertSee('Kos Mahasiswa Sejahtera')->assertDontSee('Budi Santoso');
    }

    public function test_cashier_can_add_edit_customers_with_module_validation(): void
    {
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));

        Livewire::test(CustomerForm::class)
            ->set('name', 'Dewi Lestari')->set('phone', '081299999999')->set('email', 'dewi@example.test')->set('type', 'member')
            ->call('save')->assertRedirect(route('customers.index'));
        $dewi = Customer::where('phone', '081299999999')->firstOrFail();
        $this->assertTrue($dewi->is_active);

        // telepon unik (modul), email harus valid, tipe harus umum/member/korporat
        Livewire::test(CustomerForm::class)->set('name', 'Dobel')->set('phone', '081200000001')->set('type', 'umum')
            ->call('save')->assertHasErrors(['phone']);
        Livewire::test(CustomerForm::class)->set('name', 'X')->set('phone', '0811')->set('email', 'bukan-email')->set('type', 'vip')
            ->call('save')->assertHasErrors(['email', 'type']);

        // edit dirinya sendiri dengan telepon yang sama tidak dianggap duplikat
        Livewire::test(CustomerForm::class, ['customer' => $dewi])->set('name', 'Dewi L.')->set('isActive', false)
            ->call('save')->assertHasNoErrors();
        $this->assertFalse($dewi->fresh()->is_active);
    }

    public function test_customer_form_can_return_to_order_form(): void
    {
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));

        Livewire::withQueryParams(['back' => 'order'])->test(CustomerForm::class)
            ->set('name', 'Pelanggan Kasir')->set('phone', '081288888888')->set('type', 'umum')
            ->call('save')->assertRedirectContains('/orders/create?customer=');
    }

    public function test_customer_with_orders_cannot_be_deleted_but_others_can(): void
    {
        $order = $this->makeOrder();
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));

        Livewire::test(CustomerIndex::class)->call('delete', $order->customer_id)
            ->assertSee('Pelanggan sudah memiliki order dan tidak dapat dihapus. Nonaktifkan saja.');
        $this->assertNotNull(Customer::find($order->customer_id));

        $free = Customer::where('name', 'Rina Wulandari')->first();
        Livewire::test(CustomerIndex::class)->call('delete', $free->id);
        $this->assertNull(Customer::find($free->id));
    }

    // ---------- Cabang (tambahan di luar modul 2): hanya owner ----------
    public function test_owner_can_manage_branches_and_code_is_immutable(): void
    {
        $this->actingAs($this->userBy('admin.bjm@laundry.test'));
        Livewire::test(BranchIndex::class)->assertForbidden();

        $this->actingAs($this->userBy('owner@laundry.test'));

        Livewire::test(BranchForm::class)
            ->set('code', 'plk')->set('name', 'Cabang Palangkaraya')->set('timezone', 'Asia/Makassar')
            ->call('save')->assertRedirect(route('branches.index'));
        $this->assertDatabaseHas('branches', ['code' => 'PLK']);

        Livewire::test(BranchForm::class)->set('code', 'PLK')->set('name', 'Dobel')->set('timezone', 'Asia/Makassar')
            ->call('save')->assertHasErrors(['code']);

        $branch = \App\Models\Branch::where('code', 'PLK')->first();
        Livewire::test(BranchForm::class, ['branch' => $branch])
            ->set('code', 'XXX')->set('name', 'Palangkaraya Kota')->set('isActive', false)->call('save')->assertHasNoErrors();

        $branch->refresh();
        $this->assertSame('PLK', $branch->code);
        $this->assertFalse($branch->is_active);
        $this->assertTrue(AuditLog::where('action', 'branch.updated')->exists());
    }
}
