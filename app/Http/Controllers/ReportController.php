<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Display the sales report generated from actual database transactions.
     */
    public function sales(Request $request): View|StreamedResponse
    {
        $startDate = (string) $request->query('start_date', now()->subDays(30)->toDateString());
        $endDate = (string) $request->query('end_date', now()->toDateString());
        $status = (string) $request->query('status', 'completed');

        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        $baseQuery = Transaction::query()
            ->whereBetween('transaction_date', [$start, $end]);

        if (in_array($status, ['completed', 'pending', 'cancelled'], true)) {
            $baseQuery->where('status', $status);
        }

        $transactions = (clone $baseQuery)
            ->with(['member:id,name', 'user:id,name'])
            ->withCount('items')
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->get();

        if ($request->query('export') === 'csv') {
            return $this->exportSalesCsv($transactions, $startDate, $endDate);
        }

        $transactionIds = $transactions->pluck('id');

        $totalRevenue = (int) $transactions->sum('total_amount');
        $totalTransactions = $transactions->count();
        $totalItemsSold = $transactionIds->isEmpty()
            ? 0
            : (int) TransactionItem::whereIn('transaction_id', $transactionIds)->sum('quantity');

        $summary = [
            'total_revenue' => $totalRevenue,
            'total_transactions' => $totalTransactions,
            'total_items_sold' => $totalItemsSold,
            'average_transaction' => $totalTransactions > 0 ? intdiv($totalRevenue, $totalTransactions) : 0,
        ];

        $paymentBreakdown = $transactions
            ->groupBy('payment_method')
            ->map(function ($group, $method): array {
                return [
                    'method' => (string) $method,
                    'count' => $group->count(),
                    'total' => (int) $group->sum('total_amount'),
                ];
            })
            ->values();

        $topProducts = $transactionIds->isEmpty()
            ? collect()
            : TransactionItem::query()
                ->select(
                    'product_name',
                    DB::raw('SUM(quantity) as total_qty'),
                    DB::raw('SUM(subtotal) as total_sales')
                )
                ->whereIn('transaction_id', $transactionIds)
                ->groupBy('product_name')
                ->orderByDesc('total_sales')
                ->limit(10)
                ->get();

        return view('reports.sales', compact(
            'transactions',
            'summary',
            'paymentBreakdown',
            'topProducts',
            'startDate',
            'endDate',
            'status'
        ));
    }

    /**
     * Display the inventory and stock report from actual database products.
     */
    public function inventory(Request $request): View|StreamedResponse
    {
        $stockStatus = (string) $request->query('stock_status', 'all');

        $allProducts = Product::query()
            ->withSum([
                'transactionItems as sold_qty' => fn ($query) => $query->whereHas(
                    'transaction',
                    fn ($transactionQuery) => $transactionQuery->where('status', 'completed')
                ),
            ], 'quantity')
            ->orderBy('stock')
            ->orderBy('name')
            ->get();

        $summary = [
            'total_products' => $allProducts->count(),
            'total_stock_units' => (int) $allProducts->sum('stock'),
            'low_stock_count' => $allProducts->filter(fn (Product $p) => $p->stock > 0 && $p->stock <= 10)->count(),
            'out_of_stock_count' => $allProducts->filter(fn (Product $p) => $p->stock === 0)->count(),
            'inventory_value' => (int) $allProducts->sum(fn (Product $p) => $p->price * $p->stock),
        ];

        $products = match ($stockStatus) {
            'available' => $allProducts->filter(fn (Product $p) => $p->stock > 0)->values(),
            'low' => $allProducts->filter(fn (Product $p) => $p->stock > 0 && $p->stock <= 10)->values(),
            'empty' => $allProducts->filter(fn (Product $p) => $p->stock === 0)->values(),
            default => $allProducts,
        };

        if ($request->query('export') === 'csv') {
            return $this->exportInventoryCsv($products);
        }

        return view('reports.inventory', compact('products', 'summary', 'stockStatus'));
    }

    /**
     * Stream sales report CSV.
     */
    private function exportSalesCsv($transactions, string $startDate, string $endDate): StreamedResponse
    {
        $filename = "sales-report-{$startDate}-to-{$endDate}.csv";

        return response()->streamDownload(function () use ($transactions): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Invoice', 'Tanggal', 'Member', 'Kasir', 'Jumlah Item', 'Metode Pembayaran', 'Status', 'Total', 'Bayar', 'Kembalian']);

            foreach ($transactions as $transaction) {
                fputcsv($handle, [
                    $transaction->invoice_number,
                    $transaction->transaction_date?->format('Y-m-d H:i:s'),
                    $transaction->member?->name ?? 'Umum (Guest)',
                    $transaction->user?->name ?? '-',
                    $transaction->items_count,
                    $transaction->payment_method,
                    $transaction->status,
                    $transaction->total_amount,
                    $transaction->paid_amount,
                    $transaction->change_amount,
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * Stream inventory report CSV.
     */
    private function exportInventoryCsv($products): StreamedResponse
    {
        $filename = 'inventory-report-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($products): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Produk', 'Harga', 'Stok', 'Nilai Inventori', 'Terjual (Completed)']);

            foreach ($products as $product) {
                fputcsv($handle, [
                    $product->id,
                    $product->name,
                    $product->price,
                    $product->stock,
                    $product->price * $product->stock,
                    (int) ($product->sold_qty ?? 0),
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
