<?php

namespace Database\Seeders;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'teste@fintech.com'],
            [
                'name' => 'Usuário Teste',
                'password' => Hash::make('password'),
            ]
        );

        $wallet = $user->wallet()->firstOrCreate([], [
            'balance' => 0,
        ]);

        if ($wallet->transactions()->exists()) {
            return;
        }

        $previousMonth = now()->subMonthNoOverflow()->startOfMonth()->addDays(10);
        $currentMonthStart = now()->startOfMonth();

        $entries = [
            [
                'type' => Transaction::TYPE_CREDIT,
                'amount' => '1000.00',
                'balance_after' => '1000.00',
                'description' => 'Depósito inicial',
                'timestamp' => $previousMonth,
            ],
            [
                'type' => Transaction::TYPE_DEBIT,
                'amount' => '250.00',
                'balance_after' => '750.00',
                'description' => 'Saque anterior',
                'timestamp' => $previousMonth->copy()->addDays(2),
            ],
            [
                'type' => Transaction::TYPE_CREDIT,
                'amount' => '1500.00',
                'balance_after' => '2250.00',
                'description' => 'Depósito via PIX',
                'timestamp' => $currentMonthStart->copy()->addHours(9),
            ],
            [
                'type' => Transaction::TYPE_DEBIT,
                'amount' => '300.50',
                'balance_after' => '1949.50',
                'description' => 'Saque em conta',
                'timestamp' => $currentMonthStart->copy()->addHours(11),
            ],
            [
                'type' => Transaction::TYPE_CREDIT,
                'amount' => '500.00',
                'balance_after' => '2449.50',
                'description' => 'Depósito programado',
                'timestamp' => $currentMonthStart->copy()->addHours(14),
            ],
            [
                'type' => Transaction::TYPE_DEBIT,
                'amount' => '150.00',
                'balance_after' => '2299.50',
                'description' => 'Saque caixa eletrônico',
                'timestamp' => $currentMonthStart->copy()->addHours(16),
            ],
            [
                'type' => Transaction::TYPE_CREDIT,
                'amount' => '200.50',
                'balance_after' => '2500.00',
                'description' => 'Depósito adicional',
                'timestamp' => $currentMonthStart->copy()->addHours(18),
            ],
        ];

        foreach ($entries as $entry) {
            $transaction = new Transaction([
                'wallet_id' => $wallet->id,
                'type' => $entry['type'],
                'amount' => $entry['amount'],
                'balance_after' => $entry['balance_after'],
                'description' => $entry['description'],
            ]);
            $transaction->created_at = $entry['timestamp'];
            $transaction->updated_at = $entry['timestamp'];
            $transaction->save();
        }

        $wallet->update(['balance' => '2500.00']);
    }
}
