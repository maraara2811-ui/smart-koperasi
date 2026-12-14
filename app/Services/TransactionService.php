<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TransactionService
{
    public function checkout(
        User $user,
        array $items,
        string $amountPaid,
        string $paymentMethod = 'cash'
    ): Transaction {
        return DB::transaction(function () use (
            $user,
            $items,
            $amountPaid,
            $paymentMethod
        ) {
            if (empty($items)) {
                throw ValidationException::withMessages([
                    'items' => ['Keranjang belanja tidak boleh kosong.'],
                ]);
            }

            // Menggabungkan produk yang sama
            $normalizedItems = [];

            foreach ($items as $item) {
                $productId = (int) $item['product_id'];
                $quantity = (int) $item['quantity'];

                if ($quantity <= 0) {
                    throw ValidationException::withMessages([
                        'quantity' => ['Jumlah barang harus lebih dari nol.'],
                    ]);
                }

                if (!isset($normalizedItems[$productId])) {
                    $normalizedItems[$productId] = 0;
                }

                $normalizedItems[$productId] += $quantity;
            }

            // Urutan penguncian konsisten untuk mengurangi deadlock
            ksort($normalizedItems);

            $subtotal = '0.00';
            $transactionItems = [];

            // Validasi dan penguncian seluruh produk
            foreach ($normalizedItems as $productId => $quantity) {
                $product = Product::lockForUpdate()
                    ->find($productId);

                if (!$product) {
                    throw ValidationException::withMessages([
                        'items' => [
                            "Produk dengan ID {$productId} tidak ditemukan.",
                        ],
                    ]);
                }

                if (!$product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => [
                            "Produk {$product->name} tidak aktif.",
                        ],
                    ]);
                }

                if ($product->stock < $quantity) {
                    throw ValidationException::withMessages([
                        'stock' => [
                            "Stok {$product->name} tidak mencukupi. "
                            . "Tersedia: {$product->stock}, "
                            . "diminta: {$quantity}.",
                        ],
                    ]);
                }

                // Harga diambil dari database
                $unitPrice = (string) $product->price;

                $lineTotal = bcmul(
                    $unitPrice,
                    (string) $quantity,
                    2
                );

                $subtotal = bcadd(
                    $subtotal,
                    $lineTotal,
                    2
                );

                if (bccomp($subtotal, '9999999999.99', 2) > 0) {
                    throw ValidationException::withMessages([
                        'items' => [
                            'Total transaksi melebihi batas yang diizinkan.',
                        ],
                    ]);
                }

                $transactionItems[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }

            // Perhitungan total pembayaran
            $discountAmount = '0.00';

            $totalAmount = bcsub(
                $subtotal,
                $discountAmount,
                2
            );

            if (
                !preg_match('/^\d{1,10}(\.\d{1,2})?$/', $amountPaid)
                || bccomp($amountPaid, $totalAmount, 2) < 0
            ) {
                throw ValidationException::withMessages([
                    'amount_paid' => [
                        'Jumlah pembayaran tidak valid atau tidak mencukupi.',
                    ],
                ]);
            }

            $changeAmount = bcsub(
                $amountPaid,
                $totalAmount,
                2
            );

            // Membuat nomor transaksi unik
            $transactionNumber = 'TRX-'
                . now()->format('YmdHis')
                . '-'
                . Str::upper(Str::random(12));

            // Menyimpan transaksi utama
            $transaction = Transaction::create([
                'transaction_number' => $transactionNumber,
                'user_id' => $user->id,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'amount_paid' => $amountPaid,
                'change_amount' => $changeAmount,
                'payment_method' => $paymentMethod,
                'status' => 'completed',
            ]);

            // Menyimpan detail dan memperbarui stok
            foreach ($transactionItems as $item) {
                $product = $item['product'];
                $quantity = $item['quantity'];

                $stockBefore = $product->stock;
                $stockAfter = $stockBefore - $quantity;

                TransactionDetail::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $item['unit_price'],
                    'line_total' => $item['line_total'],
                ]);

                $product->update([
                    'stock' => $stockAfter,
                ]);

                // Mencatat riwayat mutasi stok
                StockMovement::create([
                    'product_id' => $product->id,
                    'transaction_id' => $transaction->id,
                    'user_id' => $user->id,
                    'movement_type' => 'sale',
                    'quantity' => $quantity,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'notes' => 'Penjualan melalui transaksi '
                        . $transactionNumber,
                ]);
            }

            return $transaction->load([
                'user',
                'details.product',
                'stockMovements',
            ]);
        }, 3);
    }
}