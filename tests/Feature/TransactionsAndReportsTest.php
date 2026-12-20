<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionsAndReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_transactions_pages_render(): void
    {
        $this->get(route('transactions.index'))
            ->assertOk()
            ->assertSee('Transaction History');

        $this->get(route('transactions.create'))
            ->assertOk()
            ->assertSee('New Order / Transaction');
    }

    public function test_creating_transaction_stores_items_decrements_stock_and_awards_member_points(): void
    {
        $member = Member::factory()->create(['points' => 10, 'status' => 'active']);
        $user = User::factory()->create(['role' => 'cashier']);
        $productA = Product::factory()->create(['name' => 'Kopi Susu', 'price' => 15000, 'stock' => 20]);
        $productB = Product::factory()->create(['name' => 'Roti Bakar', 'price' => 25000, 'stock' => 10]);

        $response = $this->post(route('transactions.store'), [
            'member_id' => $member->id,
            'user_id' => $user->id,
            'payment_method' => 'cash',
            'status' => 'completed',
            'paid_amount' => 100000,
            'notes' => 'Order kasir pagi',
            'items' => [
                ['product_id' => $productA->id, 'quantity' => 2],
                ['product_id' => $productB->id, 'quantity' => 2],
            ],
        ]);

        $transaction = Transaction::firstOrFail();
        $response->assertRedirect(route('transactions.show', $transaction));

        $this->assertSame(80000, $transaction->total_amount);
        $this->assertSame(100000, $transaction->paid_amount);
        $this->assertSame(20000, $transaction->change_amount);
        $this->assertSame($member->id, $transaction->member_id);
        $this->assertSame($user->id, $transaction->user_id);

        $this->assertDatabaseCount('transaction_items', 2);
        $this->assertSame(18, $productA->fresh()->stock);
        $this->assertSame(8, $productB->fresh()->stock);
        $this->assertSame(18, $member->fresh()->points);

        $this->get(route('transactions.api'))
            ->assertOk()
            ->assertJsonFragment(['invoice_number' => $transaction->invoice_number]);
    }

    public function test_creating_transaction_validates_stock_and_payment(): void
    {
        $product = Product::factory()->create(['name' => 'Mouse', 'price' => 50000, 'stock' => 2]);

        $this->post(route('transactions.store'), [
            'payment_method' => 'cash',
            'status' => 'completed',
            'paid_amount' => 500000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 5],
            ],
        ])->assertSessionHasErrors('items');

        $this->assertSame(2, $product->fresh()->stock);

        $this->post(route('transactions.store'), [
            'payment_method' => 'cash',
            'status' => 'completed',
            'paid_amount' => 10000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])->assertSessionHasErrors('paid_amount');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_managing_pending_transaction_items_and_cancelling_restores_stock(): void
    {
        $productA = Product::factory()->create(['name' => 'Teh Botol', 'price' => 5000, 'stock' => 10]);
        $productB = Product::factory()->create(['name' => 'Keripik', 'price' => 12000, 'stock' => 8]);

        $this->post(route('transactions.store'), [
            'payment_method' => 'qris',
            'status' => 'pending',
            'paid_amount' => 0,
            'items' => [
                ['product_id' => $productA->id, 'quantity' => 2],
            ],
        ]);

        $transaction = Transaction::firstOrFail();
        $this->assertSame(8, $productA->fresh()->stock);

        // Add another item to pending transaction
        $this->post(route('transactions.items.store', $transaction), [
            'product_id' => $productB->id,
            'quantity' => 3,
        ])->assertRedirect(route('transactions.show', $transaction));

        $transaction->refresh();
        $this->assertSame(46000, $transaction->total_amount);
        $this->assertSame(5, $productB->fresh()->stock);

        // Remove first item from pending transaction
        $itemA = TransactionItem::where('transaction_id', $transaction->id)
            ->where('product_id', $productA->id)
            ->firstOrFail();

        $this->delete(route('transactions.items.destroy', [$transaction, $itemA]))
            ->assertRedirect(route('transactions.show', $transaction));

        $transaction->refresh();
        $this->assertSame(36000, $transaction->total_amount);
        $this->assertSame(10, $productA->fresh()->stock);

        // Cancel transaction restores remaining stock
        $this->put(route('transactions.update', $transaction), [
            'status' => 'cancelled',
            'payment_method' => 'qris',
            'paid_amount' => 0,
            'notes' => 'Dibatalkan pelanggan',
        ])->assertRedirect(route('transactions.show', $transaction));

        $this->assertSame('cancelled', $transaction->fresh()->status);
        $this->assertSame(8, $productB->fresh()->stock);

        // Delete cancelled transaction does not double-restore stock
        $this->delete(route('transactions.destroy', $transaction))
            ->assertRedirect(route('transactions.index'));

        $this->assertDatabaseMissing('transactions', ['id' => $transaction->id]);
        $this->assertSame(8, $productB->fresh()->stock);
    }

    public function test_sales_and_inventory_reports_render_actual_database_data_and_export_csv(): void
    {
        $member = Member::factory()->create(['name' => 'Rina Wijaya']);
        $user = User::factory()->create(['name' => 'Kasir Satu']);
        $product = Product::factory()->create(['name' => 'Headset Gaming', 'price' => 200000, 'stock' => 7]);

        $this->post(route('transactions.store'), [
            'member_id' => $member->id,
            'user_id' => $user->id,
            'payment_method' => 'transfer',
            'status' => 'completed',
            'paid_amount' => 400000,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ]);

        $this->get(route('reports.sales'))
            ->assertOk()
            ->assertSee('Sales Report')
            ->assertSee('Headset Gaming')
            ->assertSee('400.000');

        $csvSales = $this->get(route('reports.sales', ['export' => 'csv']));
        $csvSales->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvSales->headers->get('Content-Type'));

        $this->get(route('reports.inventory'))
            ->assertOk()
            ->assertSee('Inventory & Stock Report')
            ->assertSee('Headset Gaming')
            ->assertSee('Low Stock');

        $csvInventory = $this->get(route('reports.inventory', ['export' => 'csv']));
        $csvInventory->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvInventory->headers->get('Content-Type'));
    }
}
