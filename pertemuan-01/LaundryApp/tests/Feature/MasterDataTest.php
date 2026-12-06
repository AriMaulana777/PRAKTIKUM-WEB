<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BranchServicePrice;
use App\Models\Service;
use App\Services\PricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\LaundryHelpers;
use App\Livewire\Customers\Index as CustomersIndex;
use Livewire\Livewire;
use App\Livewire\Customers\Form as CustomerForm;
use App\Livewire\Services\Form as ServiceForm;
use App\Livewire\Branches\Index as BranchIndex;
use App\Livewire\Branches\Form as BranchForm;
use App\Livewire\Categories\Index as CategoryIndex;
use App\Livewire\Categories\Form as CategoryForm;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use LaundryHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedLaundry();
    }

    public function test_branch_price_overrides_central_price(): void
    {
        $pricing = app(PricingService::class);
        $id = $this->serviceId('KLN-CS');

        $this->assertSame(8000, $pricing->priceFor($this->branchBy('BJM')->id, $id)); // harga pusat
        $this->assertSame(9000, $pricing->priceFor($this->branchBy('SMD')->id, $id)); // harga cabang
    }

    public function test_expired_branch_price_falls_back_to_central_price(): void
    {
        $smd = $this->branchBy('SMD');
        $id = $this->serviceId('KLN-CS');

        BranchServicePrice::where('branch_id', $smd->id)->where('service_id', $id)
            ->update(['effective_until' => '2026-06-30']);

        $this->assertSame(8000, app(PricingService::class)->priceFor($smd->id, $id));
    }

    public function test_service_disabled_for_branch_is_unavailable(): void
    {
        $smd = $this->branchBy('SMD');
        $id = $this->serviceId('KLN-CS');
        $pricing = app(PricingService::class);

        $this->assertTrue($pricing->isAvailable($smd->id, $id));

        BranchServicePrice::where('branch_id', $smd->id)->where('service_id', $id)->update(['is_active' => false]);

        $this->assertFalse($pricing->isAvailable($smd->id, $id));
        $this->assertTrue($pricing->isAvailable($this->branchBy('BJM')->id, $id));
    }

    public function test_customer_can_be_searched_by_phone(): void
    {
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));

        Livewire::test(CustomersIndex::class)
            ->set('search', '0812000000')
            ->assertSee('Budi Santoso')
            ->set('search', 'Hotel')
            ->assertSee('Hotel Borneo')
            ->assertDontSee('Budi Santoso');
    }

    public function test_customer_phone_must_be_unique(): void
    {
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));

        Livewire::test(CustomerForm::class)
            ->set('name', 'Dobel')->set('phone', '081200000001')->set('type', 'umum')
            ->call('save')
            ->assertHasErrors(['phone']);
    }

    public function test_customer_form_cleans_phone_and_can_return_to_order(): void
    {
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));

        Livewire::withQueryParams(['back' => 'order'])->test(CustomerForm::class)
            ->set('name', 'Pelanggan Baru')->set('phone', '0812-3456 7890')
            ->call('save')
            ->assertHasNoErrors();

        $customer = \App\Models\Customer::where('name', 'Pelanggan Baru')->firstOrFail();
        $this->assertSame('081234567890', $customer->phone);
    }

    public function test_only_owner_can_manage_master_data(): void
    {
        foreach (['kasir.bjm@laundry.test', 'admin.bjm@laundry.test'] as $email) {
            $this->actingAs($this->userBy($email));
            Livewire::test(ServiceForm::class)->assertForbidden();
            $this->get('/master/services/create')->assertForbidden();
        }

        $this->actingAs($this->userBy('owner@laundry.test'));
        Livewire::test(ServiceForm::class)
            ->set('categoryId', 1)->set('code', 'X-1')->set('name', 'Layanan X')->set('unit', 'pcs')
            ->set('basePrice', 5000)->set('minimumQuantity', 1)->set('quantityStep', 1)->set('estimatedHours', 24)
            ->call('save')
            ->assertRedirect(route('services.index'));

        $this->assertDatabaseHas('services', ['code' => 'X-1']);
    }

    public function test_price_change_is_audited(): void
    {
        $service = Service::where('code', 'KLN-CS')->first();
        $this->actingAs($this->userBy('owner@laundry.test'));

        Livewire::test(ServiceForm::class, ['service' => $service])
            ->set('basePrice', 8500)
            ->call('save')
            ->assertHasNoErrors();

        $log = AuditLog::where('action', 'service.price_changed')->first();
        $this->assertNotNull($log);
        $this->assertSame(8000, $log->old_values['base_price']);
        $this->assertSame(8500, $log->new_values['base_price']);
    }

    public function test_owner_can_manage_branches_and_code_is_immutable(): void
    {
        $this->actingAs($this->userBy('admin.bjm@laundry.test'));
        Livewire::test(BranchIndex::class)->assertForbidden();
        $this->get('/master/branches')->assertForbidden();

        $this->actingAs($this->userBy('owner@laundry.test'));

        Livewire::test(BranchForm::class)
            ->set('code', 'plk')->set('name', 'Cabang Palangkaraya')->set('timezone', 'Asia/Makassar')
            ->call('save')
            ->assertRedirect(route('branches.index'));

        $this->assertDatabaseHas('branches', ['code' => 'PLK', 'name' => 'Cabang Palangkaraya']);

        Livewire::test(BranchForm::class)
            ->set('code', 'PLK')->set('name', 'Dobel')->set('timezone', 'Asia/Makassar')
            ->call('save')
            ->assertHasErrors(['code']);

        $branch = \App\Models\Branch::where('code', 'PLK')->first();
        Livewire::test(BranchForm::class, ['branch' => $branch])
            ->set('code', 'XXX')->set('name', 'Palangkaraya Kota')->set('timezone', 'Asia/Jakarta')->set('isActive', false)
            ->call('save')
            ->assertHasNoErrors();

        $branch->refresh();
        $this->assertSame('PLK', $branch->code);          // kode tidak berubah
        $this->assertSame('Palangkaraya Kota', $branch->name);
        $this->assertFalse($branch->is_active);
        $this->assertTrue(\App\Models\AuditLog::where('action', 'branch.updated')->exists());
    }

    public function test_owner_can_manage_service_categories_and_inactive_category_blocks_services(): void
    {
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));
        Livewire::test(CategoryIndex::class)->assertForbidden();

        $this->actingAs($this->userBy('owner@laundry.test'));

        Livewire::test(CategoryForm::class)->set('name', 'Selimut')->call('save')->assertRedirect(route('categories.index'));
        $this->assertDatabaseHas('service_categories', ['name' => 'Selimut']);

        Livewire::test(CategoryForm::class)->set('name', 'Selimut')->call('save')->assertHasErrors(['name']);

        $kiloan = \App\Models\ServiceCategory::where('name', 'Kiloan')->first();
        Livewire::test(CategoryForm::class, ['category' => $kiloan])->set('isActive', false)->call('save')->assertHasNoErrors();

        $this->assertFalse(app(PricingService::class)->isAvailable($this->branchBy('BJM')->id, $this->serviceId('KLN-CS')));
    }
}
