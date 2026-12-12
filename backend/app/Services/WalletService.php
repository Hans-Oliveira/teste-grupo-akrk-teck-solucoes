<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class WalletService
{
    /**
     * Realiza um depósito atômico na carteira do usuário.
     */
    public function deposit(User $user, float|int|string $amount, ?string $description = null): Transaction
    {
        return $this->executeOperation(
            $user,
            Transaction::TYPE_CREDIT,
            $amount,
            $description ?? 'Depósito em carteira'
        );
    }

    /**
     * Realiza um saque atômico da carteira do usuário, validando saldo suficiente.
     */
    public function withdraw(User $user, float|int|string $amount, ?string $description = null): Transaction
    {
        return $this->executeOperation(
            $user,
            Transaction::TYPE_DEBIT,
            $amount,
            $description ?? 'Saque de carteira'
        );
    }

    /**
     * Retorna saldo atual, últimas 5 transações e totais do mês atual.
     */
    public function getDashboard(User $user): array
    {
        $wallet = $this->getUserWallet($user);

        $startOfMonth = now()->startOfMonth();
        $endOfMonth = now()->endOfMonth();

        $monthlyDeposits = $wallet->transactions()
            ->where('type', Transaction::TYPE_CREDIT)
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        $monthlyWithdrawals = $wallet->transactions()
            ->where('type', Transaction::TYPE_DEBIT)
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->sum('amount');

        $recentTransactions = $wallet->transactions()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return [
            'balance' => $wallet->balance,
            'monthly_deposits' => number_format((float) $monthlyDeposits, 2, '.', ''),
            'monthly_withdrawals' => number_format((float) $monthlyWithdrawals, 2, '.', ''),
            'recent_transactions' => $recentTransactions,
        ];
    }

    /**
     * Retorna o histórico paginado de transações com filtros opcionais.
     */
    public function getTransactions(User $user, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $wallet = $this->getUserWallet($user);

        $query = $wallet->transactions()
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['start_date'])) {
            $query->where('created_at', '>=', Carbon::parse($filters['start_date'])->startOfDay());
        }

        if (! empty($filters['end_date'])) {
            $query->where('created_at', '<=', Carbon::parse($filters['end_date'])->endOfDay());
        }

        return $query->paginate($perPage);
    }

    /**
     * Executa depósito ou saque dentro de transação com lock pessimista na carteira.
     */
    private function executeOperation(
        User $user,
        string $type,
        float|int|string $amount,
        string $description
    ): Transaction {
        $normalizedAmount = $this->normalizeAmount($amount);

        return DB::transaction(function () use ($user, $type, $normalizedAmount, $description) {
            $wallet = Wallet::where('user_id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($type === Transaction::TYPE_DEBIT && bccomp($wallet->balance, $normalizedAmount, 2) < 0) {
                throw new RuntimeException('Saldo insuficiente para realizar o saque.');
            }

            $newBalance = $type === Transaction::TYPE_CREDIT
                ? bcadd($wallet->balance, $normalizedAmount, 2)
                : bcsub($wallet->balance, $normalizedAmount, 2);

            $wallet->update(['balance' => $newBalance]);

            return $wallet->transactions()->create([
                'type' => $type,
                'amount' => $normalizedAmount,
                'balance_after' => $newBalance,
                'description' => $description,
            ]);
        });
    }

    /**
     * Valida valor positivo, >= R$ 0,01 e sem fração menor que 1 centavo.
     */
    private function normalizeAmount(float|int|string $amount): string
    {
        $raw = trim((string) $amount);

        if (! is_numeric($raw) || ! preg_match('/^\d+(\.\d{1,2})?$/', $raw)) {
            throw new InvalidArgumentException('O valor deve ser positivo e não pode conter fração abaixo de R$ 0,01.');
        }

        $formatted = number_format((float) $raw, 2, '.', '');

        if (bccomp($formatted, '0.01', 2) < 0) {
            throw new InvalidArgumentException('O valor deve ser maior que zero (mínimo R$ 0,01).');
        }

        return $formatted;
    }

    private function getUserWallet(User $user): Wallet
    {
        return Wallet::where('user_id', $user->id)->firstOrFail();
    }
}
