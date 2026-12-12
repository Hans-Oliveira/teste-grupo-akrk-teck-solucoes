<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Wallet\AmountRequest;
use App\Http\Requests\Wallet\TransactionFilterRequest;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class WalletController extends Controller
{
    public function __construct(
        private readonly WalletService $walletService
    ) {}

    public function dashboard(Request $request): JsonResponse
    {
        $dashboard = $this->walletService->getDashboard($request->user());

        return response()->json($dashboard);
    }

    public function deposit(AmountRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $transaction = $this->walletService->deposit(
                $request->user(),
                $data['amount'],
                $data['description'] ?? null
            );

            return response()->json([
                'message' => 'Depósito realizado com sucesso.',
                'transaction' => $transaction,
            ], 201);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function withdraw(AmountRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $transaction = $this->walletService->withdraw(
                $request->user(),
                $data['amount'],
                $data['description'] ?? null
            );

            return response()->json([
                'message' => 'Saque realizado com sucesso.',
                'transaction' => $transaction,
            ]);
        } catch (InvalidArgumentException|RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function transactions(TransactionFilterRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $perPage = (int) ($filters['per_page'] ?? 10);

        $transactions = $this->walletService->getTransactions(
            $request->user(),
            $filters,
            $perPage
        );

        return response()->json($transactions);
    }
}
