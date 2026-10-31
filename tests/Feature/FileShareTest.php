<?php

use Inertia\Testing\AssertableInertia as Assert;

test('an unknown or expired share link shows the expired page with a 404', function () {
    $this->withoutVite()
        ->get('/files/does-not-exist')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('file-share/index')
            ->where('files', [])
            ->where('shortlinkCode', 'does-not-exist'));
});
