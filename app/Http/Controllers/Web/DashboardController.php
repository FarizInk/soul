<?php

namespace App\Http\Controllers\Web;

use App\Actions\Finance\GetSummary;
use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Models\File;
use App\Models\Note;
use App\Models\Transaction;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $financeSummary = (new GetSummary)->execute();

        // Notes chart data: created per day last 7 days
        $notesChart = Note::query()
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays(7))
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count', 'date')
            ->toArray();

        // Pad missing days with 0
        $notesChartData = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            $notesChartData[] = $notesChart[$date] ?? 0;
        }

        // Notes breakdown
        $notesPublic = Note::where('is_public', true)->count();
        $notesFavorite = Note::where('is_favorite', true)->count();
        $notesDeleted = Note::onlyTrashed()->count();

        // This month transactions
        $transactionsThisMonth = Transaction::whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->count();

        $incomeThisMonth = Transaction::where('type', 'income')
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->sum('amount');

        $expenseThisMonth = Transaction::where('type', 'expense')
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->sum('amount');

        // Last month for comparison
        $incomeLastMonth = Transaction::where('type', 'income')
            ->whereMonth('transaction_date', now()->subMonth()->month)
            ->whereYear('transaction_date', now()->subMonth()->year)
            ->sum('amount');

        $expenseLastMonth = Transaction::where('type', 'expense')
            ->whereMonth('transaction_date', now()->subMonth()->month)
            ->whereYear('transaction_date', now()->subMonth()->year)
            ->sum('amount');

        // Storage
        $storageFiles = File::count();
        $storageBytes = File::sum('size') ?? 0;

        // API Keys
        $apiKeysActive = ApiKey::whereNull('revoked_at')->count();
        $apiKeysRevoked = ApiKey::whereNotNull('revoked_at')->count();

        return Inertia::render('Dashboard', [
            'finance' => $financeSummary,
            'notesData' => [
                'chart' => $notesChartData,
                'public' => $notesPublic,
                'favorite' => $notesFavorite,
                'deleted' => $notesDeleted,
                'total' => Note::count(),
            ],
            'thisMonth' => [
                'transactions' => $transactionsThisMonth,
                'income' => (int) $incomeThisMonth,
                'expense' => (int) $expenseThisMonth,
                'income_change' => $incomeLastMonth > 0 ? round((($incomeThisMonth - $incomeLastMonth) / $incomeLastMonth) * 100) : null,
                'expense_change' => $expenseLastMonth > 0 ? round((($expenseThisMonth - $expenseLastMonth) / $expenseLastMonth) * 100) : null,
            ],
            'storage' => [
                'files' => $storageFiles,
                'bytes' => $storageBytes,
            ],
            'recentNotes' => Note::with('tags:id,name,color')
                ->latest('updated_at')
                ->limit(5)
                ->get(['id', 'name', 'description', 'is_pinned', 'is_public', 'updated_at']),
            'recentTransactions' => Transaction::latest('transaction_date')
                ->latest('created_at')
                ->limit(5)
                ->get(['id', 'type', 'amount', 'description', 'transaction_date']),
            'apiKeys' => [
                'active' => $apiKeysActive,
                'revoked' => $apiKeysRevoked,
            ],
        ]);
    }
}
