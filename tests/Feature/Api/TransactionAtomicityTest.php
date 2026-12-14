<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TransactionAtomicityTest extends TestCase
{
    use RefreshDatabase;

    public function test_multi_item_checkout_rolls_back_everything_when_one_item_has_insufficient_stock(): void
    {
        $cashier = User::create([
            'name' => 'Cashier Test',
            'email' => 'cashier-test@koperasi.test',
            'password' => 'password-test',
        ]);
        DB::table('users')->where('id', $cashier->id)->update(['role' => 'cashier']);
        $cashier->refresh();
        Sanctum::actingAs($cashier);

        $category = Category::create(['name' => 'Uji Atomicity']);
        $first = Product::create([
            'category_id' => $category->id,
            'name' => 'Produk Stok Cukup',
            'sku' => 'ATOMIC-001',
            'price' => 10000,
            'stock' => 8,
            'minimum_stock' => 2,
            'is_active' => true,
        ]);
        $second = Product::create([
            'category_id' => $category->id,
            'name' => 'Produk Stok Terbatas',
            'sku' => 'ATOMIC-002',
            'price' => 15000,
            'stock' => 1,
            'minimum_stock' => 1,
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/transactions', [
            'items' => [
                ['product_id' => $first->id, 'quantity' => 2],
                ['product_id' => $second->id, 'quantity' => 2],
            ],
            'amount_paid' => 50000,
            'payment_method' => 'cash',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('data', null);

        $this->assertSame(8, $first->fresh()->stock);
        $this->assertSame(1, $second->fresh()->stock);
        $this->assertSame(0, Transaction::count());
        $this->assertSame(0, TransactionDetail::count());
        $this->assertSame(0, StockMovement::count());
    }

    public function test_successful_multi_item_checkout_records_transaction_and_stock_movements(): void
    {
        $cashier = User::create([
            'name' => 'Cashier Test',
            'email' => 'cashier-success@koperasi.test',
            'password' => 'password-test',
        ]);
        DB::table('users')->where('id', $cashier->id)->update(['role' => 'cashier']);
        $cashier->refresh();
        Sanctum::actingAs($cashier);

        $category = Category::create(['name' => 'Uji Checkout Berhasil']);
        $first = Product::create([
            'category_id' => $category->id,
            'name' => 'Produk A',
            'sku' => 'SUCCESS-001',
            'price' => 10000,
            'stock' => 8,
            'minimum_stock' => 2,
            'is_active' => true,
        ]);
        $second = Product::create([
            'category_id' => $category->id,
            'name' => 'Produk B',
            'sku' => 'SUCCESS-002',
            'price' => 15000,
            'stock' => 5,
            'minimum_stock' => 1,
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/transactions', [
            'items' => [
                ['product_id' => $first->id, 'quantity' => 2],
                ['product_id' => $second->id, 'quantity' => 1],
            ],
            'amount_paid' => 50000,
            'payment_method' => 'cash',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_amount', '35000.00');

        $this->assertSame(6, $first->fresh()->stock);
        $this->assertSame(4, $second->fresh()->stock);
        $this->assertSame(1, Transaction::count());
        $this->assertSame(2, TransactionDetail::count());
        $this->assertSame(2, StockMovement::count());
    }
}
