<?php

namespace Tests\Feature\Wallet;

use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Wallet\WalletLedgerService;
use App\Services\Wallet\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WalletLedgerTest extends TestCase
{
    use RefreshDatabase;

    public function test_credit_and_debit_update_balance_with_ledger(): void
    {
        $user = User::factory()->create();
        $ledger = app(WalletLedgerService::class);

        $credit = $ledger->credit($user, '150000.00', WalletTransaction::TYPE_DEPOSIT, 'test credit', 'k1');
        $this->assertSame('150000.00', (string) $credit->balance_after);
        $this->assertSame('150000.00', app(WalletService::class)->availableBalance($user));

        $debit = $ledger->debit($user, '50000.00', WalletTransaction::TYPE_PURCHASE, 'test debit', 'k2');
        $this->assertSame('100000.00', (string) $debit->balance_after);
        $this->assertSame('100000.00', app(WalletService::class)->availableBalance($user));
    }

    public function test_idempotency_returns_same_transaction(): void
    {
        $user = User::factory()->create();
        $ledger = app(WalletLedgerService::class);

        $a = $ledger->credit($user, '10000.00', WalletTransaction::TYPE_DEPOSIT, 'once', 'idem-1');
        $b = $ledger->credit($user, '10000.00', WalletTransaction::TYPE_DEPOSIT, 'once', 'idem-1');

        $this->assertSame($a->id, $b->id);
        $this->assertSame('10000.00', app(WalletService::class)->availableBalance($user));
        $this->assertSame(1, WalletTransaction::query()->count());
    }

    public function test_debit_cannot_go_negative(): void
    {
        $user = User::factory()->create();
        $ledger = app(WalletLedgerService::class);
        $ledger->credit($user, '1000.00', WalletTransaction::TYPE_DEPOSIT, 'seed', 'seed-1');

        $this->expectException(ValidationException::class);
        $ledger->debit($user, '1000.01', WalletTransaction::TYPE_PURCHASE, 'overdraw', 'over-1');
    }
}
