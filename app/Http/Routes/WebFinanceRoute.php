<?php

namespace App\Http\Routes;

use App\Http\Controllers\Web\FinanceController;
use Dentro\Yalr\BaseRoute;

class WebFinanceRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->middleware('auth')->prefix('finance')->group(function (): void {
            $this->router->get('/', [FinanceController::class, 'index'])->name('finance.index');
            $this->router->post('/', [FinanceController::class, 'store'])->name('finance.store');
            $this->router->get('/create', [FinanceController::class, 'create'])->name('finance.create');
            $this->router->get('/{transaction}', [FinanceController::class, 'show'])->name('finance.show');
            $this->router->put('/{transaction}', [FinanceController::class, 'update'])->name('finance.update');
            $this->router->delete('/{transaction}', [FinanceController::class, 'destroy'])->name('finance.destroy');
            $this->router->get('/{transaction}/edit', [FinanceController::class, 'edit'])->name('finance.edit');
        });
    }
}
