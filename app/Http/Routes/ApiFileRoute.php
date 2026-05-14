<?php

namespace App\Http\Routes;

use App\Http\Controllers\Api\FileController;
use Dentro\Yalr\BaseRoute;

class ApiFileRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->middleware('auth.orApiKey')->prefix('files')->group(function (): void {
            $this->router->post('upload', [FileController::class, 'upload'])->name('api.files.upload');
            $this->router->get('/{file}', [FileController::class, 'show'])->name('api.files.show');
            $this->router->delete('/{file}', [FileController::class, 'destroy'])->name('api.files.destroy');
        });
    }
}
