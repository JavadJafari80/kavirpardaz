<?php

namespace Tests\Feature\Wallet;

use App\Models\Role;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Wallet\WalletReconciliationService;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class WalletAdminTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $role = Role::create(['role_name' => 'مدیر کیف پول', 'role_type' => 'admin']);
        $admin = User::factory()->create(['email_verified_at' => now()]);
        DB::table('user_role')->insert(['user_id' => $admin->id, 'role_id' => $role->id]);

        return $admin;
    }

    public function test_admin_manual_credit_and_debit_with_reason(): void
    {
        $admin = $this->makeAdmin();
        $user = User::factory()->create();
        $wallet = app(WalletService::class)->getOrCreateFor($user);

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\Crm\WalletDetail::class, ['wallet' => $wallet])
            ->set('manualDirection', 'credit')
            ->set('manualAmount', '120000')
            ->set('manualReason', 'اصلاح موجودی تستی')
            ->set('confirmManual', true)
            ->call('submitManual')
            ->assertHasNoErrors();

        $this->assertSame('120000.00', app(WalletService::class)->availableBalance($user));

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\Crm\WalletDetail::class, ['wallet' => $wallet->fresh()])
            ->set('manualDirection', 'debit')
            ->set('manualAmount', '20000')
            ->set('manualReason', 'کسر اصلاحی تست')
            ->set('confirmManual', true)
            ->call('submitManual')
            ->assertHasNoErrors();

        $this->assertSame('100000.00', app(WalletService::class)->availableBalance($user));
        $this->assertDatabaseHas('wallet_transactions', [
            'type' => WalletTransaction::TYPE_MANUAL_CREDIT,
            'wallet_id' => $wallet->id,
        ]);
        $this->assertTrue(
            app(WalletReconciliationService::class)->mismatches()->isEmpty()
        );
    }

    public function test_wallet_list_route_requires_admin(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('admin.crm.wallets'))->assertRedirect();

        // Admin without subsection ACL is redirected to 403 (CheckRoleAccess)
        $admin = $this->makeAdmin();
        $this->actingAs($admin)->get(route('admin.crm.wallets'))
            ->assertRedirect(route('403'));
    }
}
