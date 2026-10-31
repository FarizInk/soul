<?php

use App\Models\Drawing;
use App\Models\User;

it('bootstraps the dark-default theme before paint on Inertia pages', function () {
    $html = $this->withoutVite()->get('/login')->assertOk()->getContent();

    expect($html)
        ->toContain('<meta name="theme-color" content="#09070f">')
        ->toContain("localStorage.getItem('theme') || 'dark'")
        ->toContain("dataset.theme = 'light'")
        ->not->toContain('fonts.bunny.net');
});

it('bootstraps the same theme on the Excalidraw share page', function () {
    $drawing = Drawing::create([
        'user_id' => User::factory()->create()->id,
        'title' => 'Public sketch',
        'data' => ['elements' => [], 'appState' => new stdClass, 'files' => new stdClass],
        'is_public' => true,
    ]);

    $html = $this->withoutVite()->get(route('excalidraw.share', $drawing))->assertOk()->getContent();

    expect($html)
        ->toContain('<meta name="theme-color" content="#09070f">')
        ->toContain("localStorage.getItem('theme') || 'dark'")
        ->not->toContain('fonts.bunny.net');
});
