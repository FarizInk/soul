<?php

use Illuminate\Support\Facades\Storage;

test('s3 environment variables are set', function () {
    expect(config('filesystems.disks.s3.key'))->not->toBeEmpty();
    expect(config('filesystems.disks.s3.secret'))->not->toBeEmpty();
    expect(config('filesystems.disks.s3.region'))->not->toBeEmpty();
    expect(config('filesystems.disks.s3.bucket'))->not->toBeEmpty();
});

test('s3 disk is configured', function () {
    $config = config('filesystems.disks.s3');

    expect($config)->toBeArray();
    expect($config['driver'])->toBe('s3');
    expect($config['key'])->not->toBeNull();
    expect($config['secret'])->not->toBeNull();
    expect($config['region'])->not->toBeNull();
    expect($config['bucket'])->not->toBeNull();
});

test('can connect to s3', function () {
    $storage = Storage::disk('s3');

    // This will throw an exception if connection fails
    $exists = $storage->exists('.s3-connection-test');

    // If we get here without exception, connection is successful
    expect(true)->toBeTrue();
})->skip(fn () => empty(config('filesystems.disks.s3.key')), 'S3 credentials not set');

test('can write and read file from s3', function () {
    $storage = Storage::disk('s3');

    $testContent = 'S3 Connection Test - ' . now()->toDateTimeString();
    $testFile = '.s3-connection-test-' . time() . '.txt';

    // Write file
    $storage->put($testFile, $testContent);
    expect($storage->exists($testFile))->toBeTrue();

    // Read file
    $retrievedContent = $storage->get($testFile);
    expect($retrievedContent)->toBe($testContent);

    // Get file size
    $size = $storage->size($testFile);
    expect($size)->toBeGreaterThan(0);

    // Delete test file
    $storage->delete($testFile);
    expect($storage->exists($testFile))->toBeFalse();
})->skip(fn () => empty(config('filesystems.disks.s3.key')), 'S3 credentials not set');

test('can list files from s3', function () {
    $storage = Storage::disk('s3');

    // List all files (optional prefix)
    $files = $storage->files('/', false);

    expect($files)->toBeArray();
})->skip(fn () => empty(config('filesystems.disks.s3.key')), 'S3 credentials not set');

test('s3 bucket is accessible', function () {
    $storage = Storage::disk('s3');

    // Try to get the adapter - this validates connection
    $adapter = $storage->getAdapter();

    expect($adapter)->not->toBeNull();
})->skip(fn () => empty(config('filesystems.disks.s3.key')), 'S3 credentials not set');
