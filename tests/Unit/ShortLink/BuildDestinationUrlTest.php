<?php

use App\Actions\ShortLink\BuildDestinationUrl;

it('keeps the destination untouched without an incoming query', function (?string $incoming) {
    expect((new BuildDestinationUrl)->execute('https://x.test/a?q=Monas+Jakarta#top', $incoming))
        ->toBe('https://x.test/a?q=Monas+Jakarta#top');
})->with([null, '']);

it('appends incoming params without re-encoding the destination query', function () {
    expect((new BuildDestinationUrl)->execute('https://maps.test/search?query=Monas+Jakarta&a=1&a=2&flag&x=', 'fbclid=AbC-123'))
        ->toBe('https://maps.test/search?query=Monas+Jakarta&a=1&a=2&flag&x=&fbclid=AbC-123');
});

it('lets the incoming value win on a key clash and keeps the fragment', function () {
    expect((new BuildDestinationUrl)->execute('https://x.test/a?ref=x&utm_source=old#top', 'utm_source=wa'))
        ->toBe('https://x.test/a?ref=x&utm_source=wa#top');
});

it('passes incoming params through byte for byte', function () {
    expect((new BuildDestinationUrl)->execute('https://x.test/', 'q=a+b&empty=&dot.key=1'))
        ->toBe('https://x.test/?q=a+b&empty=&dot.key=1');
});

it('drops every destination value of a clashing repeated key', function () {
    expect((new BuildDestinationUrl)->execute('https://x.test/?tag=a&tag=b&keep=1', 'tag=c'))
        ->toBe('https://x.test/?keep=1&tag=c');
});
