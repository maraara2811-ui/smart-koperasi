<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    public function __construct(
        private TransactionService $transactionService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Transaction::with([
            'user',
            'details.product',
        ])->latest('id');

        if (!$request->user()->isAdmin()) {
            $query->where('user_id', $request->user()->id);
        }

        return response()->json([
            'success' => true,
            'message' => 'Riwayat transaksi berhasil diambil.',
            'data' => $query->get(),
        ], 200);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => [
                'required',
                'array',
                'min:1',
                'max:100',
            ],
            'items.*.product_id' => [
                'required',
                'integer',
                'exists:products,id',
            ],
            'items.*.quantity' => [
                'required',
                'integer',
                'min:1',
                'max:1000000',
            ],
            'amount_paid' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999.99',
            ],
            'payment_method' => [
                'sometimes',
                'required',
                'string',
                'in:cash',
            ],
        ]);

        try {
            $transaction = $this->transactionService->checkout(
                $request->user(),
                $validated['items'],
                (string) $validated['amount_paid'],
                $validated['payment_method'] ?? 'cash'
            );

            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil diproses.',
                'data' => $transaction,
            ], 201);

        } catch (ValidationException $exception) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi gagal. Tidak ada stok yang dikurangi.',
                'errors' => $exception->errors(),
                'data' => null,
            ], 422);
        }
    }

    public function show(
        Request $request,
        Transaction $transaction
    ): JsonResponse {
        if (
            !$request->user()->isAdmin()
            && $transaction->user_id !== $request->user()->id
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu tidak memiliki izin melihat transaksi ini.',
                'data' => null,
            ], 403);
        }

        $transaction->load([
            'user',
            'details.product',
            'stockMovements',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Detail transaksi berhasil diambil.',
            'data' => $transaction,
        ], 200);
    }
}
