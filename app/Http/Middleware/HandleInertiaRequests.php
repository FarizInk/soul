<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $flashResult = $request->session()->get('result');
        $flashSuccess = $request->session()->get('success');
        $flashError = $request->session()->get('error');
        $flashNewKey = $request->session()->get('newKey');
        $flashSummary = $request->session()->get('summary');

        if ($flashResult || $flashError || $flashSuccess) {
            \Log::info('Flash data in middleware:', [
                'result' => $flashResult ? 'found' : 'null',
                'success' => $flashSuccess ? 'found' : 'null',
                'error' => $flashError ?: 'null',
            ]);
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'flash' => [
                'result' => $flashResult,
                'success' => $flashSuccess,
                'error' => $flashError,
                'newKey' => $flashNewKey,
                'summary' => $flashSummary,
            ],
        ];
    }
}
