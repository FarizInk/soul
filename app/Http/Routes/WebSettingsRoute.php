<?php

namespace App\Http\Routes;

use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\TwoFactorAuthenticationController;
use Dentro\Yalr\BaseRoute;
use Inertia\Inertia;

class WebSettingsRoute extends BaseRoute
{
    public function register(): void
    {
        $this->router->prefix('settings')->group(function (): void {
            $this->router->middleware('auth')->group(function (): void {
                $this->router->redirect('/', '/settings/profile');
                $this->router->get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
                $this->router->patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
            });

            $this->router->middleware(['auth', 'verified'])->group(function (): void {
                $this->router->delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
                $this->router->get('/password', [PasswordController::class, 'edit'])->name('user-password.edit');
                $this->router->put('/password', [PasswordController::class, 'update'])
                    ->middleware('throttle:6,1')
                    ->name('user-password.update');
                $this->router->get('/appearance', function () {
                    return Inertia::render('settings/Appearance');
                })->name('appearance.edit');
                $this->router->get('/two-factor', [TwoFactorAuthenticationController::class, 'show'])
                    ->name('two-factor.show');
            });
        });
    }
}
