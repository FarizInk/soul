<?php

namespace App\Http\Routes;

use App\Http\Controllers\Web\SummarizerController;
use Dentro\Yalr\BaseRoute;

class WebSummarizerRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->middleware('auth')->prefix('summarizer')->group(function (): void {
            $this->router->get('/', [SummarizerController::class, 'index'])->name('summarizer.index');
            $this->router->post('/summarize', [SummarizerController::class, 'summarize'])->name('summarizer.summarize');
        });
    }
}
