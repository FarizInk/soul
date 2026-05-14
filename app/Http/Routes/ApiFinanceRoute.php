<?php

namespace App\Http\Routes;

use App\Http\Controllers\Api\FinanceController;
use Dentro\Yalr\BaseRoute;

class ApiFinanceRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->middleware('auth.orApiKey')->prefix('finance')->group(function (): void {
            $this->router->get('/transactions', [FinanceController::class, 'index'])->name('api.finance.transactions.index');
            $this->router->post('/transactions', [FinanceController::class, 'store'])->name('api.finance.transactions.store');
            $this->router->get('/transactions/deleted', [FinanceController::class, 'deleted'])->name('api.finance.transactions.deleted');
            $this->router->get('/transactions/{transaction}', [FinanceController::class, 'show'])->name('api.finance.transactions.show');
            $this->router->put('/transactions/{transaction}', [FinanceController::class, 'update'])->name('api.finance.transactions.update');
            $this->router->patch('/transactions/{transaction}', [FinanceController::class, 'update'])->name('api.finance.transactions.patch');
            $this->router->delete('/transactions/{transaction}', [FinanceController::class, 'destroy'])->name('api.finance.transactions.destroy');
            $this->router->post('/transactions/{transactionId}/restore', [FinanceController::class, 'restore'])->name('api.finance.transactions.restore');
            $this->router->get('/summary', [FinanceController::class, 'summary'])->name('api.finance.summary');
            $this->router->post('/recalculate', [FinanceController::class, 'recalculate'])->name('api.finance.recalculate');
        });
    }
}
