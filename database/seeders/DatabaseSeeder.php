<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Data demonstrasi hanya untuk lingkungan lokal
        if (!app()->environment('local')) {
            return;
        }

        DB::transaction(function () {

            // =========================
            // ADMIN
            // =========================

            $admin = User::where(
                'email',
                'admin@koperasi.com'
            )->first();

            if (!$admin) {
                $admin = new User();

                $admin->name = 'Admin Koperasi';
                $admin->email = 'admin@koperasi.com';
                $admin->password = Hash::make('Admin123!');
                $admin->role = 'admin';

                $admin->save();
            }

            // =========================
            // CASHIER 1
            // =========================

            if (!User::where('email', 'kasir@koperasi.com')->exists()) {
                $cashier = new User();

                $cashier->name = 'Kasir Koperasi';
                $cashier->email = 'kasir@koperasi.com';
                $cashier->password = Hash::make('Kasir123!');
                $cashier->role = 'cashier';

                $cashier->save();
            }

            // =========================
            // CASHIER 2
            // =========================

            if (!User::where('email', 'kasir2@koperasi.com')->exists()) {
                $cashier2 = new User();

                $cashier2->name = 'Kasir Koperasi 2';
                $cashier2->email = 'kasir2@koperasi.com';
                $cashier2->password = Hash::make('Kasir123!');
                $cashier2->role = 'cashier';

                $cashier2->save();
            }

            // =========================
            // CATEGORIES
            // =========================

            $stationery = Category::firstOrCreate(
                ['name' => 'Alat Tulis'],
                ['description' => 'Perlengkapan tulis mahasiswa.']
            );

            $food = Category::firstOrCreate(
                ['name' => 'Makanan'],
                ['description' => 'Makanan dan camilan.']
            );

            $drink = Category::firstOrCreate(
                ['name' => 'Minuman'],
                ['description' => 'Berbagai produk minuman.']
            );

            $equipment = Category::firstOrCreate(
                ['name' => 'Perlengkapan'],
                ['description' => 'Perlengkapan kebutuhan mahasiswa.']
            );

            // =========================
            // PRODUCTS
            // =========================

            $products = [
                [
                    'category_id' => $stationery->id,
                    'name' => 'Buku Tulis',
                    'sku' => 'ATK001',
                    'barcode' => '100000001',
                    'price' => 5000,
                    'stock' => 20,
                    'minimum_stock' => 5,
                ],
                [
                    'category_id' => $stationery->id,
                    'name' => 'Pulpen Hitam',
                    'sku' => 'ATK002',
                    'barcode' => '100000002',
                    'price' => 3000,
                    'stock' => 30,
                    'minimum_stock' => 5,
                ],
                [
                    'category_id' => $stationery->id,
                    'name' => 'Pensil 2B',
                    'sku' => 'ATK003',
                    'barcode' => '100000003',
                    'price' => 2500,
                    'stock' => 25,
                    'minimum_stock' => 5,
                ],
                [
                    'category_id' => $stationery->id,
                    'name' => 'Penggaris 30 cm',
                    'sku' => 'ATK004',
                    'barcode' => '100000004',
                    'price' => 4000,
                    'stock' => 2,
                    'minimum_stock' => 5,
                ],
                [
                    'category_id' => $stationery->id,
                    'name' => 'Penghapus',
                    'sku' => 'ATK005',
                    'barcode' => '100000005',
                    'price' => 2000,
                    'stock' => 15,
                    'minimum_stock' => 5,
                ],
                [
                    'category_id' => $food->id,
                    'name' => 'Roti Cokelat',
                    'sku' => 'MKN001',
                    'barcode' => '100000006',
                    'price' => 6000,
                    'stock' => 15,
                    'minimum_stock' => 5,
                ],
                [
                    'category_id' => $food->id,
                    'name' => 'Biskuit',
                    'sku' => 'MKN002',
                    'barcode' => '100000007',
                    'price' => 7000,
                    'stock' => 10,
                    'minimum_stock' => 5,
                ],
                [
                    'category_id' => $drink->id,
                    'name' => 'Air Mineral',
                    'sku' => 'MNM001',
                    'barcode' => '100000008',
                    'price' => 4000,
                    'stock' => 40,
                    'minimum_stock' => 10,
                ],
                [
                    'category_id' => $drink->id,
                    'name' => 'Teh Botol',
                    'sku' => 'MNM002',
                    'barcode' => '100000009',
                    'price' => 6000,
                    'stock' => 20,
                    'minimum_stock' => 5,
                ],
                [
                    'category_id' => $equipment->id,
                    'name' => 'Map Plastik',
                    'sku' => 'PLK001',
                    'barcode' => '100000010',
                    'price' => 3500,
                    'stock' => 0,
                    'minimum_stock' => 5,
                ],
            ];

            foreach ($products as $data) {

                $product = Product::firstOrCreate(
                    ['sku' => $data['sku']],
                    array_merge($data, [
                        'is_active' => true,
                    ])
                );

                // Mencatat mutasi stok awal
                if (
                    $product->wasRecentlyCreated
                    && $product->stock > 0
                ) {
                    StockMovement::create([
                        'product_id' => $product->id,
                        'transaction_id' => null,
                        'user_id' => $admin->id,
                        'movement_type' => 'initial',
                        'quantity' => $product->stock,
                        'stock_before' => 0,
                        'stock_after' => $product->stock,
                        'notes' => 'Stok awal dari database seeder.',
                    ]);
                }
            }
        });
    }
}
