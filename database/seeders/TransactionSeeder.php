<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Database\Seeder;

class TransactionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Transaction::count() > 0) {
            return;
        }

        $users = User::all();
        $members = Member::all();
        $products = Product::where('stock', '>', 2)->get();

        if ($users->isEmpty() || $products->isEmpty()) {
            return;
        }

        $paymentMethods = ['cash', 'transfer', 'qris'];

        for ($i = 1; $i <= 12; $i++) {
            $selectedProducts = $products->shuffle()->take(rand(1, min(4, $products->count())));
            $totalAmount = 0;
            $itemsPayload = [];

            foreach ($selectedProducts as $product) {
                $qty = rand(1, min(3, max(1, $product->stock)));
                $subtotal = $product->price * $qty;
                $totalAmount += $subtotal;

                $itemsPayload[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => $product->price,
                    'quantity' => $qty,
                    'subtotal' => $subtotal,
                ];
            }

            $status = $i <= 10 ? 'completed' : 'pending';
            $paidAmount = $status === 'completed' ? $totalAmount + ([0, 5000, 10000][array_rand([0, 5000, 10000])]) : 0;
            $date = now()->subDays(rand(0, 10))->setTime(rand(8, 20), rand(0, 59));

            $transaction = Transaction::create([
                'invoice_number' => sprintf('INV-%s-%04d', $date->format('Ymd'), $i),
                'member_id' => $members->isNotEmpty() && rand(0, 1) ? $members->random()->id : null,
                'user_id' => $users->random()->id,
                'transaction_date' => $date,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'change_amount' => max(0, $paidAmount - $totalAmount),
                'payment_method' => $paymentMethods[array_rand($paymentMethods)],
                'status' => $status,
                'notes' => $status === 'pending' ? 'Menunggu konfirmasi pembayaran' : null,
            ]);

            foreach ($itemsPayload as $item) {
                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    ...$item,
                ]);
            }
        }
    }
}
