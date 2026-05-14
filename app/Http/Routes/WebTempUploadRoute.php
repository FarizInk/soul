<?php

namespace App\Http\Routes;

use App\Http\Middleware\IsAdmin;
use App\Http\Controllers\Web\TempUploadController;
use Dentro\Yalr\BaseRoute;

class WebTempUploadRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->middleware(['auth', IsAdmin::class])->prefix('temp-upload')->group(function (): void {
            $this->router->get('/', [TempUploadController::class, 'index'])->name('temp-upload.index');
        });
    }
}
