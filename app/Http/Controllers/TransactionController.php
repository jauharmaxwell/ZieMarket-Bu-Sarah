<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransactionController extends Controller
{
    /**
     * Display transaction history.
     */
    public function index(): View
    {
        return view('transactions.index');
    }

    /**
     * Return transactions as JSON for Tabulator.
     */
    public function api(): JsonResponse
    {
        $transactions = Transaction::with(['member:id,name', 'user:id,name'])
            ->withCount('items')
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get()
            ->map(function (Transaction $transaction): array {
                return [
                    'id' => $transaction->id,
                    'invoice_number' => $transaction->invoice_number,
                    'transaction_date' => $transaction->transaction_date?->format('Y-m-d H:i'),
                    'member_name' => $transaction->member?->name ?? 'Umum (Guest)',
                    'cashier_name' => $transaction->user?->name ?? '-',
                    'items_count' => $transaction->items_count,
                    'payment_method' => $transaction->payment_method,
                    'total_amount' => $transaction->total_amount,
                    'paid_amount' => $transaction->paid_amount,
                    'change_amount' => $transaction->change_amount,
                    'status' => $transaction->status,
                ];
            });

        return response()->json($transactions);
    }

    /**
     * Show the form for creating a new order/transaction.
     */
    public function create(): View
    {
        $members = Member::where('status', 'active')->orderBy('name')->get();
        $users = User::orderBy('name')->get();
        $products = Product::where('stock', '>', 0)->orderBy('name')->get();

        return view('transactions.create', compact('members', 'users', 'products'));
    }

    /**
     * Store a newly created transaction and its detail items in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'member_id' => ['nullable', 'exists:members,id'],
            'user_id' => ['nullable', 'exists:users,id'],
            'payment_method' => ['required', Rule::in(['cash', 'transfer', 'qris'])],
            'status' => ['required', Rule::in(['completed', 'pending'])],
            'paid_amount' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $transaction = DB::transaction(function () use ($validated): Transaction {
            $quantitiesByProduct = [];
            foreach ($validated['items'] as $item) {
                $productId = (int) $item['product_id'];
                $quantitiesByProduct[$productId] = ($quantitiesByProduct[$productId] ?? 0) + (int) $item['quantity'];
            }

            $products = Product::whereIn('id', array_keys($quantitiesByProduct))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $totalAmount = 0;
            $preparedItems = [];

            foreach ($quantitiesByProduct as $productId => $quantity) {
                $product = $products->get($productId);

                if (! $product || $product->stock < $quantity) {
                    $available = $product ? $product->stock : 0;
                    $name = $product ? $product->name : "#{$productId}";
                    throw ValidationException::withMessages([
                        'items' => "Stok produk {$name} tidak mencukupi (tersedia: {$available}).",
                    ]);
                }

                $subtotal = $product->price * $quantity;
                $totalAmount += $subtotal;

                $preparedItems[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                ];
            }

            $paidAmount = (int) ($validated['paid_amount'] ?? 0);
            if ($validated['status'] === 'completed' && $paidAmount < $totalAmount) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Jumlah bayar kurang dari total belanja (Rp '.number_format($totalAmount, 0, ',', '.').').',
                ]);
            }

            $changeAmount = max(0, $paidAmount - $totalAmount);

            $transaction = Transaction::create([
                'invoice_number' => 'INV-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4)),
                'member_id' => $validated['member_id'] ?? null,
                'user_id' => $validated['user_id'] ?? null,
                'transaction_date' => now(),
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'change_amount' => $changeAmount,
                'payment_method' => $validated['payment_method'],
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($preparedItems as $item) {
                /** @var Product $product */
                $product = $item['product'];
                $product->decrement('stock', $item['quantity']);

                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => $product->price,
                    'quantity' => $item['quantity'],
                    'subtotal' => $item['subtotal'],
                ]);
            }

            if ($transaction->member_id && $transaction->status === 'completed') {
                $points = intdiv($totalAmount, 10000);
                if ($points > 0) {
                    Member::whereKey($transaction->member_id)->increment('points', $points);
                }
            }

            return $transaction;
        });

        return redirect()->route('transactions.show', $transaction)
            ->with('success', 'Transaksi '.$transaction->invoice_number.' berhasil disimpan.');
    }

    /**
     * Display transaction details and detail management controls.
     */
    public function show(Transaction $transaction): View
    {
        $transaction->load(['member', 'user', 'items.product']);
        $products = Product::where('stock', '>', 0)->orderBy('name')->get();

        return view('transactions.show', compact('transaction', 'products'));
    }

    /**
     * Update transaction status, payment details, or notes.
     */
    public function update(Request $request, Transaction $transaction): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['completed', 'pending', 'cancelled'])],
            'payment_method' => ['required', Rule::in(['cash', 'transfer', 'qris'])],
            'paid_amount' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated, $transaction): void {
            $locked = Transaction::with('items')->lockForUpdate()->findOrFail($transaction->id);
            $previousStatus = $locked->status;
            $newStatus = $validated['status'];

            if ($previousStatus !== 'cancelled' && $newStatus === 'cancelled') {
                foreach ($locked->items as $item) {
                    if ($item->product_id) {
                        Product::whereKey($item->product_id)->increment('stock', $item->quantity);
                    }
                }
            } elseif ($previousStatus === 'cancelled' && $newStatus !== 'cancelled') {
                foreach ($locked->items as $item) {
                    if (! $item->product_id) {
                        continue;
                    }
                    $product = Product::lockForUpdate()->find($item->product_id);
                    if (! $product || $product->stock < $item->quantity) {
                        throw ValidationException::withMessages([
                            'status' => "Stok produk {$item->product_name} tidak mencukupi untuk mengaktifkan kembali transaksi ini.",
                        ]);
                    }
                    $product->decrement('stock', $item->quantity);
                }
            }

            $paidAmount = (int) ($validated['paid_amount'] ?? $locked->paid_amount);
            if ($newStatus === 'completed' && $paidAmount < $locked->total_amount) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Jumlah bayar kurang dari total belanja.',
                ]);
            }

            $locked->update([
                'status' => $newStatus,
                'payment_method' => $validated['payment_method'],
                'paid_amount' => $paidAmount,
                'change_amount' => max(0, $paidAmount - $locked->total_amount),
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($previousStatus !== 'completed' && $newStatus === 'completed' && $locked->member_id) {
                $points = intdiv($locked->total_amount, 10000);
                if ($points > 0) {
                    Member::whereKey($locked->member_id)->increment('points', $points);
                }
            }
        });

        return redirect()->route('transactions.show', $transaction)
            ->with('success', 'Detail transaksi berhasil diperbarui.');
    }

    /**
     * Add an item to a pending transaction.
     */
    public function addItem(Request $request, Transaction $transaction): RedirectResponse
    {
        if ($transaction->status !== 'pending') {
            return redirect()->route('transactions.show', $transaction)
                ->with('error', 'Detail item hanya dapat diubah pada transaksi berstatus pending.');
        }

        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($validated, $transaction): void {
            $lockedTransaction = Transaction::lockForUpdate()->findOrFail($transaction->id);
            $product = Product::lockForUpdate()->findOrFail($validated['product_id']);
            $quantity = (int) $validated['quantity'];

            if ($product->stock < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok produk {$product->name} tidak mencukupi (tersedia: {$product->stock}).",
                ]);
            }

            $product->decrement('stock', $quantity);

            $existingItem = TransactionItem::where('transaction_id', $lockedTransaction->id)
                ->where('product_id', $product->id)
                ->first();

            if ($existingItem) {
                $newQty = $existingItem->quantity + $quantity;
                $existingItem->update([
                    'quantity' => $newQty,
                    'subtotal' => $existingItem->price * $newQty,
                ]);
            } else {
                TransactionItem::create([
                    'transaction_id' => $lockedTransaction->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => $product->price,
                    'quantity' => $quantity,
                    'subtotal' => $product->price * $quantity,
                ]);
            }

            $newTotal = (int) TransactionItem::where('transaction_id', $lockedTransaction->id)->sum('subtotal');
            $lockedTransaction->update([
                'total_amount' => $newTotal,
                'change_amount' => max(0, $lockedTransaction->paid_amount - $newTotal),
            ]);
        });

        return redirect()->route('transactions.show', $transaction)
            ->with('success', 'Item berhasil ditambahkan ke transaksi.');
    }

    /**
     * Remove an item from a pending transaction and restore stock.
     */
    public function removeItem(Transaction $transaction, TransactionItem $item): RedirectResponse
    {
        if ($item->transaction_id !== $transaction->id) {
            abort(404);
        }

        if ($transaction->status !== 'pending') {
            return redirect()->route('transactions.show', $transaction)
                ->with('error', 'Detail item hanya dapat dihapus pada transaksi berstatus pending.');
        }

        if ($transaction->items()->count() <= 1) {
            return redirect()->route('transactions.show', $transaction)
                ->with('error', 'Transaksi harus memiliki minimal 1 item. Gunakan status cancelled atau hapus transaksi jika ingin membatalkan.');
        }

        DB::transaction(function () use ($transaction, $item): void {
            $lockedTransaction = Transaction::lockForUpdate()->findOrFail($transaction->id);
            if ($item->product_id) {
                Product::whereKey($item->product_id)->increment('stock', $item->quantity);
            }

            $item->delete();

            $newTotal = (int) TransactionItem::where('transaction_id', $lockedTransaction->id)->sum('subtotal');
            $lockedTransaction->update([
                'total_amount' => $newTotal,
                'change_amount' => max(0, $lockedTransaction->paid_amount - $newTotal),
            ]);
        });

        return redirect()->route('transactions.show', $transaction)
            ->with('success', 'Item berhasil dihapus dari transaksi.');
    }

    /**
     * Remove the specified transaction from storage.
     */
    public function destroy(Transaction $transaction): RedirectResponse
    {
        DB::transaction(function () use ($transaction): void {
            $locked = Transaction::with('items')->lockForUpdate()->findOrFail($transaction->id);

            if ($locked->status !== 'cancelled') {
                foreach ($locked->items as $item) {
                    if ($item->product_id) {
                        Product::whereKey($item->product_id)->increment('stock', $item->quantity);
                    }
                }
            }

            $locked->delete();
        });

        return redirect()->route('transactions.index')
            ->with('success', 'Transaksi berhasil dihapus.');
    }
}
