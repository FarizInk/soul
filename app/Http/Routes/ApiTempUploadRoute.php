<?php

namespace App\Http\Routes;

use App\Http\Controllers\Api\TempUploadController;
use Dentro\Yalr\BaseRoute;

class ApiTempUploadRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->prefix('temp-upload')->group(function (): void {
            $this->router->post('upload', [TempUploadController::class, 'upload'])->name('api.temp-upload.upload');
            $this->router->post('shortlink', [TempUploadController::class, 'createShortlink'])->name('api.temp-upload.shortlink.create');
            $this->router->get('shortlink/{code}', [TempUploadController::class, 'getShortlink'])->name('api.temp-upload.shortlink.get');
        });
    }
}
