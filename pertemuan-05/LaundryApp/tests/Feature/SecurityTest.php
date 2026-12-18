<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Complaint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\LaundryHelpers;
use App\Livewire\Complaints\Create as ComplaintCreate;
use App\Livewire\Complaints\Show as ComplaintShow;
use App\Livewire\BranchPrices\Form as PriceForm;
use App\Livewire\BranchPrices\Index as PriceIndex;
use App\Livewire\Users\Form as UserForm;
use Livewire\Livewire;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use LaundryHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedLaundry();
    }

    private function png(string $name = 'bukti.png', int $extraBytes = 0): UploadedFile
    {
        $tiny = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($name, $tiny.str_repeat("\0", $extraBytes));
    }

    public function test_requests_without_permission_are_rejected(): void
    {
        $operator = $this->userBy('operator.bjm@laundry.test');

        $this->actingAs($operator)->get('/orders/create')->assertForbidden();
        $this->actingAs($operator)->get('/payments')->assertForbidden();
        $this->actingAs($operator)->get('/reports')->assertForbidden();
        $this->actingAs($operator)->get('/users')->assertForbidden();
        $this->actingAs($operator)->get('/audit')->assertForbidden();

        $kasir = $this->userBy('kasir.bjm@laundry.test');
        $this->actingAs($kasir)->get('/users')->assertForbidden();
        $this->actingAs($kasir)->get('/audit')->assertForbidden();
        $this->actingAs($kasir)->get('/branch-prices/create')->assertForbidden();

        $this->actingAs($this->userBy('owner@laundry.test'))->get('/users')->assertOk();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/orders')->assertRedirect('/login');
    }

    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        $kasir = $this->userBy('kasir.bjm@laundry.test');
        $this->actingAs($kasir)->get('/dashboard')->assertOk();

        $kasir->update(['is_active' => false]);

        $this->actingAs($kasir->fresh())->get('/dashboard')->assertRedirect('/login');
    }

    public function test_inactive_user_is_rejected_at_login_form_with_message(): void
    {
        $this->userBy('kasir.bjm@laundry.test')->update(['is_active' => false]);

        $this->post('/login', ['email' => 'kasir.bjm@laundry.test', 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Akun Anda dinonaktifkan.']);

        $this->assertGuest();
    }

    public function test_complaint_photo_is_validated_and_stored_privately(): void
    {
        Storage::fake('local');
        $order = $this->makeOrder();
        $admin = $this->userBy('admin.bjm@laundry.test');
        $this->actingAs($admin);

        $form = fn () => Livewire::withQueryParams(['order' => $order->id])->test(ComplaintCreate::class)
            ->set('description', 'Baju luntur');

        // berkas bukan gambar ditolak
        $form()->set('photo', UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;'))
            ->call('save')->assertHasErrors(['photo']);

        // ukuran > 2 MB ditolak
        $form()->set('photo', $this->png('besar.png', 3 * 1024 * 1024))
            ->call('save')->assertHasErrors(['photo']);

        $this->assertSame(0, Complaint::count());

        // gambar valid diterima
        $form()->set('photo', $this->png())->call('save')->assertHasNoErrors();

        $complaint = Complaint::firstOrFail();
        Storage::disk('local')->assertExists($complaint->photo_path);
        $this->assertStringStartsWith('complaints/', $complaint->photo_path);
        $this->assertStringNotContainsString('public', $complaint->photo_path);

        $this->get("/complaints/{$complaint->id}/photo")->assertOk();
    }

    public function test_complaint_of_other_branch_is_forbidden(): void
    {
        $smdOrder = $this->makeOrder('kasir.smd@laundry.test');
        $this->actingAs($this->userBy('owner@laundry.test'));
        Livewire::withQueryParams(['order' => $smdOrder->id])->test(ComplaintCreate::class)
            ->set('description', 'Ada noda tersisa')->call('save')->assertHasNoErrors();
        $complaint = Complaint::firstOrFail();

        $this->actingAs($this->userBy('admin.bjm@laundry.test'));
        Livewire::test(ComplaintShow::class, ['complaint' => $complaint])->assertForbidden();
        $this->get("/complaints/{$complaint->id}")->assertForbidden();
        $this->get("/complaints/{$complaint->id}/photo")->assertForbidden();
        Livewire::withQueryParams(['order' => $smdOrder->id])->test(ComplaintCreate::class)->assertForbidden();
    }

    public function test_complaint_resolution_required_when_resolved(): void
    {
        $order = $this->makeOrder();
        $admin = $this->userBy('admin.bjm@laundry.test');
        $this->actingAs($admin);
        Livewire::withQueryParams(['order' => $order->id])->test(ComplaintCreate::class)
            ->set('description', 'Ada noda tersisa')->call('save');
        $complaint = Complaint::firstOrFail();

        Livewire::test(ComplaintShow::class, ['complaint' => $complaint])
            ->set('status', 'resolved')->call('update')->assertHasErrors(['resolution'])
            ->set('resolution', 'Dicuci ulang')->call('update')->assertHasNoErrors();

        $this->assertSame('resolved', $complaint->fresh()->status);
        $this->assertSame($admin->id, $complaint->fresh()->resolved_by);

        // kasir hanya boleh melihat, tidak boleh mengubah
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));
        Livewire::test(ComplaintShow::class, ['complaint' => $complaint])
            ->set('status', 'closed')->set('resolution', 'x')->call('update')->assertForbidden();
    }

    public function test_branch_price_changes_are_audited(): void
    {
        $this->actingAs($this->userBy('owner@laundry.test'));

        Livewire::test(PriceForm::class)
            ->set('branchId', $this->branchBy('BPN')->id)->set('serviceId', $this->serviceId('STN-JAS'))
            ->set('price', 40000)->set('effectiveFrom', '2026-12-01')
            ->call('save')->assertHasNoErrors();

        $this->assertTrue(AuditLog::where('action', 'price.created')->exists());

        $price = \App\Models\BranchServicePrice::latest('id')->first();
        Livewire::test(PriceIndex::class)->call('delete', $price->id);
        $this->assertTrue(AuditLog::where('action', 'price.deleted')->exists());

        $this->actingAs($this->userBy('operator.bjm@laundry.test'));
        Livewire::test(PriceIndex::class)->assertForbidden();
        $this->actingAs($this->userBy('kasir.bjm@laundry.test'));
        Livewire::test(PriceIndex::class)->assertForbidden();
    }

    public function test_audit_log_is_scoped_by_branch_for_non_owner(): void
    {
        $this->makeOrder('kasir.bjm@laundry.test', null, ['discount_amount' => 1111]);
        $this->makeOrder('kasir.smd@laundry.test', null, ['discount_amount' => 2222]);

        $this->assertSame(2, AuditLog::where('action', 'order.discount')->count());

        $this->actingAs($this->userBy('admin.bjm@laundry.test'))->get('/audit')->assertOk()
            ->assertSee('1111')->assertDontSee('2222');

        $this->actingAs($this->userBy('owner@laundry.test'))->get('/audit')->assertOk()
            ->assertSee('1111')->assertSee('2222');
    }

    public function test_user_management_creates_user_with_branches_and_audit(): void
    {
        $this->actingAs($this->userBy('owner@laundry.test'));
        $role = \App\Models\Role::where('name', 'kasir')->first();

        Livewire::test(UserForm::class)
            ->set('name', 'Kasir Baru')->set('email', 'baru@laundry.test')->set('password', 'rahasia123')
            ->set('roleId', $role->id)->set('branchIds', [$this->branchBy('BPN')->id])
            ->call('save')
            ->assertRedirect(route('users.index'));

        $new = $this->userBy('baru@laundry.test');
        $this->assertTrue($new->hasBranchAccess($this->branchBy('BPN')->id));
        $this->assertFalse($new->hasBranchAccess($this->branchBy('BJM')->id));
        $this->assertTrue(AuditLog::where('action', 'user.created')->exists());

        // validasi: password minimal 8 karakter, cabang wajib
        Livewire::test(UserForm::class)
            ->set('name', 'X')->set('email', 'x@laundry.test')->set('password', 'pendek')->set('roleId', $role->id)
            ->call('save')->assertHasErrors(['password', 'branchIds']);
    }

    public function test_owner_cannot_deactivate_own_account(): void
    {
        $owner = $this->userBy('owner@laundry.test');
        $this->actingAs($owner);

        Livewire::test(UserForm::class, ['user' => $owner])
            ->set('isActive', false)
            ->call('save')
            ->assertHasErrors(['isActive']);

        $this->assertTrue($owner->fresh()->is_active);
    }
}
