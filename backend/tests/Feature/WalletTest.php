<?php

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use RefreshDatabase;

    private function createAuthenticatedUser(string $initialBalance = '0.00'): User
    {
        $user = User::factory()->create();
        $user->wallet()->create(['balance' => $initialBalance]);

        return $user;
    }

    public function test_user_can_deposit_and_balance_and_transaction_are_recorded(): void
    {
        $user = $this->createAuthenticatedUser('100.00');

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/wallet/deposit', [
                'amount' => 50.25,
                'description' => 'Depósito PIX',
            ]);

        $response->assertCreated()
            ->assertJsonPath('transaction.type', Transaction::TYPE_CREDIT)
            ->assertJsonPath('transaction.amount', '50.25')
            ->assertJsonPath('transaction.balance_after', '150.25');

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance' => '150.25',
        ]);
    }

    public function test_deposit_and_withdraw_reject_zero_negative_and_sub_cent_values(): void
    {
        $user = $this->createAuthenticatedUser('100.00');

        foreach ([0, -10, 0.005, 10.123] as $invalidAmount) {
            $this->actingAs($user, 'sanctum')
                ->postJson('/api/wallet/deposit', ['amount' => $invalidAmount])
                ->assertStatus(422);

            $this->actingAs($user, 'sanctum')
                ->postJson('/api/wallet/withdraw', ['amount' => $invalidAmount])
                ->assertStatus(422);
        }

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance' => '100.00',
        ]);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_user_can_withdraw_when_balance_is_sufficient(): void
    {
        $user = $this->createAuthenticatedUser('200.00');

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/wallet/withdraw', [
                'amount' => 75.50,
                'description' => 'Saque ATM',
            ]);

        $response->assertOk()
            ->assertJsonPath('transaction.type', Transaction::TYPE_DEBIT)
            ->assertJsonPath('transaction.amount', '75.50')
            ->assertJsonPath('transaction.balance_after', '124.50');

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance' => '124.50',
        ]);
    }

    public function test_withdraw_fails_when_balance_is_insufficient_without_mutating_data(): void
    {
        $user = $this->createAuthenticatedUser('50.00');

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/wallet/withdraw', [
                'amount' => 50.01,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Saldo insuficiente para realizar o saque.');

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'balance' => '50.00',
        ]);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_dashboard_returns_balance_monthly_totals_and_last_five_transactions(): void
    {
        $user = $this->createAuthenticatedUser('0.00');
        $wallet = $user->wallet;

        // Transação do mês anterior não deve entrar nos totais do mês atual
        $oldTx = new Transaction([
            'wallet_id' => $wallet->id,
            'type' => Transaction::TYPE_CREDIT,
            'amount' => '1000.00',
            'balance_after' => '1000.00',
            'description' => 'Mês passado',
        ]);
        $oldTx->created_at = now()->subMonthNoOverflow();
        $oldTx->updated_at = now()->subMonthNoOverflow();
        $oldTx->save();

        $wallet->update(['balance' => '1000.00']);

        // 5 transações no mês atual
        $this->actingAs($user, 'sanctum')->postJson('/api/wallet/deposit', ['amount' => 300])->assertCreated();
        $this->actingAs($user, 'sanctum')->postJson('/api/wallet/withdraw', ['amount' => 100])->assertOk();
        $this->actingAs($user, 'sanctum')->postJson('/api/wallet/deposit', ['amount' => 200])->assertCreated();
        $this->actingAs($user, 'sanctum')->postJson('/api/wallet/withdraw', ['amount' => 50])->assertOk();
        $this->actingAs($user, 'sanctum')->postJson('/api/wallet/deposit', ['amount' => 150])->assertCreated();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/wallet/dashboard');

        $response->assertOk()
            ->assertJsonPath('balance', '1500.00')
            ->assertJsonPath('monthly_deposits', '650.00')
            ->assertJsonPath('monthly_withdrawals', '150.00')
            ->assertJsonCount(5, 'recent_transactions');
    }

    public function test_transactions_endpoint_supports_type_and_date_filters_with_pagination(): void
    {
        $user = $this->createAuthenticatedUser('500.00');
        $wallet = $user->wallet;

        $oldCredit = new Transaction([
            'wallet_id' => $wallet->id,
            'type' => Transaction::TYPE_CREDIT,
            'amount' => '100.00',
            'balance_after' => '600.00',
            'description' => 'Antigo',
        ]);
        $oldCredit->created_at = now()->subDays(10);
        $oldCredit->updated_at = now()->subDays(10);
        $oldCredit->save();

        $recentCredit = new Transaction([
            'wallet_id' => $wallet->id,
            'type' => Transaction::TYPE_CREDIT,
            'amount' => '200.00',
            'balance_after' => '800.00',
            'description' => 'Recente crédito',
        ]);
        $recentCredit->created_at = now()->subDay();
        $recentCredit->updated_at = now()->subDay();
        $recentCredit->save();

        $recentDebit = new Transaction([
            'wallet_id' => $wallet->id,
            'type' => Transaction::TYPE_DEBIT,
            'amount' => '50.00',
            'balance_after' => '750.00',
            'description' => 'Recente débito',
        ]);
        $recentDebit->created_at = now()->subDay();
        $recentDebit->updated_at = now()->subDay();
        $recentDebit->save();

        $startDate = now()->subDays(2)->toDateString();
        $endDate = now()->toDateString();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson("/api/wallet/transactions?type=credit&start_date={$startDate}&end_date={$endDate}&per_page=1");

        $response->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('per_page', 1)
            ->assertJsonPath('data.0.description', 'Recente crédito');
    }
}
