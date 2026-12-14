<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockMovementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => [
                'nullable',
                'integer',
                'exists:products,id',
            ],
            'movement_type' => [
                'nullable',
                'string',
                'in:initial,sale,restock,adjustment',
            ],
        ]);

        $query = StockMovement::with([
            'product',
            'transaction',
            'user',
        ])->latest('id');

        if (!empty($validated['product_id'])) {
            $query->where(
                'product_id',
                $validated['product_id']
            );
        }

        if (!empty($validated['movement_type'])) {
            $query->where(
                'movement_type',
                $validated['movement_type']
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Riwayat mutasi stok berhasil diambil.',
            'data' => $query->get(),
        ], 200);
    }

    public function show(
        StockMovement $stockMovement
    ): JsonResponse {
        $stockMovement->load([
            'product',
            'transaction',
            'user',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Detail mutasi stok berhasil diambil.',
            'data' => $stockMovement,
        ], 200);
    }
}