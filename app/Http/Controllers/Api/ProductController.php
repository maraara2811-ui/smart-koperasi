<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\TransactionDetail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    /**
     * Menampilkan seluruh produk.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Product::with('category');

        if (!$request->user()->isAdmin()) {
            $query->where('is_active', true);
        }

        $search = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
        ])['search'] ?? null;

        if ($search !== null && $search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        return response()->json([
            'success' => true,
            'message' => 'Data produk berhasil diambil.',
            'data' => $query->orderBy('name')->get(),
        ], 200);
    }

    /**
     * Menambahkan produk baru.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => [
                'required',
                'exists:categories,id',
            ],
            'name' => [
                'required',
                'string',
                'max:150',
            ],
            'sku' => [
                'required',
                'string',
                'max:50',
                'unique:products,sku',
            ],
            'barcode' => [
                'nullable',
                'string',
                'max:100',
                'unique:products,barcode',
            ],
            'description' => [
                'nullable',
                'string',
            ],
            'price' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999.99',
            ],
            'stock' => [
                'required',
                'integer',
                'min:0',
                'max:1000000000',
            ],
            'minimum_stock' => [
                'sometimes',
                'integer',
                'min:0',
                'max:1000000000',
            ],
            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ]);

        $product = DB::transaction(function () use ($validated, $request) {
            $product = Product::create($validated);

            if ($product->stock > 0) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'transaction_id' => null,
                    'user_id' => $request->user()->id,
                    'movement_type' => 'initial',
                    'quantity' => $product->stock,
                    'stock_before' => 0,
                    'stock_after' => $product->stock,
                    'notes' => 'Stok awal produk.',
                ]);
            }

            return $product;
        });

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil ditambahkan.',
            'data' => $product->fresh()->load('category'),
        ], 201);
    }

    /**
     * Menampilkan detail produk.
     */
    public function show(
        Request $request,
        Product $product
    ): JsonResponse {
        if (!$request->user()->isAdmin() && !$product->is_active) {
            abort(404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail produk berhasil diambil.',
            'data' => $product->load('category'),
        ], 200);
    }

    /**
     * Memperbarui informasi produk.
     */
    public function update(
        Request $request,
        Product $product
    ): JsonResponse {
        $validated = $request->validate([
            'category_id' => [
                'sometimes',
                'required',
                'exists:categories,id',
            ],
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
            ],
            'sku' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('products', 'sku')
                    ->ignore($product->id),
            ],
            'barcode' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'barcode')
                    ->ignore($product->id),
            ],
            'description' => [
                'nullable',
                'string',
            ],
            'price' => [
                'sometimes',
                'required',
                'numeric',
                'decimal:0,2',
                'min:0',
                'max:9999999999.99',
            ],
            'minimum_stock' => [
                'sometimes',
                'integer',
                'min:0',
                'max:1000000000',
            ],
            'is_active' => [
                'sometimes',
                'boolean',
            ],
            'stock' => ['prohibited'],
        ]);

        $updatedProduct = DB::transaction(
            function () use ($product, $validated) {
                $lockedProduct = Product::lockForUpdate()
                    ->findOrFail($product->id);

                $lockedProduct->update($validated);

                return $lockedProduct->fresh()->load('category');
            }
        );

        return response()->json([
            'success' => true,
            'message' => 'Produk berhasil diperbarui.',
            'data' => $updatedProduct,
        ], 200);
    }

    /**
     * Menghapus produk.
     */
    public function destroy(Product $product): JsonResponse
    {
        return DB::transaction(function () use ($product) {
            $product = Product::lockForUpdate()
                ->findOrFail($product->id);

            $hasTransactions = TransactionDetail::where(
                'product_id',
                $product->id
            )->exists();

            $hasStockMovements = StockMovement::where(
                'product_id',
                $product->id
            )->exists();

            if (
                $hasTransactions ||
                $hasStockMovements ||
                $product->stock > 0
            ) {
                return response()->json([
                    'success' => false,
                    'message' => 'Produk memiliki riwayat atau stok. Silakan nonaktifkan produk.',
                ], 409);
            }

            $product->delete();

            return response()->json([
                'success' => true,
                'message' => 'Produk berhasil dihapus.',
            ], 200);
        });
    }

    /**
     * Mencari produk.
     */
    public function search(Request $request): JsonResponse
    {
        return $this->index($request);
    }

    /**
     * Menyesuaikan stok produk.
     */
    public function adjustStock(
        Request $request,
        Product $product
    ): JsonResponse {
        $validated = $request->validate([
            'stock' => [
                'required',
                'integer',
                'min:0',
                'max:1000000000',
            ],
            'notes' => [
                'required',
                'string',
                'max:1000',
            ],
        ]);

        $result = DB::transaction(function () use (
            $request,
            $product,
            $validated
        ) {
            $lockedProduct = Product::query()
                ->lockForUpdate()
                ->findOrFail($product->id);

            $stockBefore = (int) $lockedProduct->stock;
            $stockAfter = (int) $validated['stock'];

            if ($stockBefore === $stockAfter) {
                return [
                    'success' => false,
                    'message' => 'Tidak ada perubahan stok.',
                ];
            }

            $lockedProduct->stock = $stockAfter;
            $lockedProduct->save();

            StockMovement::create([
                'product_id' => $lockedProduct->id,
                'transaction_id' => null,
                'user_id' => $request->user()->id,
                'movement_type' => 'adjustment',
                'quantity' => abs($stockAfter - $stockBefore),
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'notes' => $validated['notes'],
            ]);

            return [
                'success' => true,
                'message' => 'Stok berhasil diperbarui.',
                'data' => $lockedProduct->getAttributes(),
            ];
        });

        $status = $result['success'] ? 200 : 422;

        return response()->json($result, $status);
    }
}
