<?php

namespace App\Filament\Widgets;

use App\Models\ApiKey;
use App\Models\File;
use App\Models\Note;
use App\Models\Tag;
use App\Models\Transaction;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 0;

    protected function getStats(): array
    {
        return [
            Stat::make('Total Notes', Note::count())
                ->description(Note::where('is_public', true)->count().' public · '.Note::where('is_favorite', true)->count().' favorites')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('info')
                ->chart($this->getNotesChart()),
            Stat::make('Total Tags', Tag::count())
                ->description('Across all content types')
                ->descriptionIcon('heroicon-m-tag')
                ->color('success'),
            Stat::make('Income This Month', $this->formatCurrency($this->getMonthlyIncome()))
                ->description($this->getMonthlyTransactionCount('income').' transactions')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('success'),
            Stat::make('Expenses This Month', $this->formatCurrency($this->getMonthlyExpenses()))
                ->description($this->getMonthlyTransactionCount('expense').' transactions')
                ->descriptionIcon('heroicon-m-arrow-trending-down')
                ->color('danger'),
            Stat::make('Files', File::count())
                ->description($this->formatFileSize($this->getTotalFileSize()).' total storage')
                ->descriptionIcon('heroicon-m-paper-clip')
                ->color('warning'),
            Stat::make('Users', User::count())
                ->description(User::where('is_admin', true)->count().' admins')
                ->descriptionIcon('heroicon-m-users')
                ->color('gray'),
            Stat::make('API Keys', ApiKey::whereNull('revoked_at')->count())
                ->description(ApiKey::whereNotNull('revoked_at')->count().' revoked')
                ->descriptionIcon('heroicon-m-key')
                ->color('primary'),
        ];
    }

    private function getMonthlyIncome(): int
    {
        return Transaction::where('type', 'income')
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->sum('amount');
    }

    private function getMonthlyExpenses(): int
    {
        return Transaction::where('type', 'expense')
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->sum('amount');
    }

    private function getMonthlyTransactionCount(string $type): int
    {
        return Transaction::where('type', $type)
            ->whereMonth('transaction_date', now()->month)
            ->whereYear('transaction_date', now()->year)
            ->count();
    }

    private function getTotalFileSize(): int
    {
        return File::sum('size') ?? 0;
    }

    private function formatCurrency(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    private function formatFileSize(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2).' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2).' KB';
        }

        return $bytes.' B';
    }

    private function getNotesChart(): array
    {
        return Note::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', now()->subDays(7))
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('count')
            ->toArray();
    }
}
