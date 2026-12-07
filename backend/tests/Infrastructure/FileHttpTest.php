<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\ExampleModel;
use App\Infrastructure\Persistence\Eloquent\Models\FileModel;
use App\Infrastructure\Services\FileService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    Storage::fake('local');

    $this->fileable = ExampleModel::create(['name' => 'Widget']);
    $this->fileService = app(FileService::class);
});

it('stores an uploaded file on the disk and creates a files record', function () {
    $file = $this->fileService->store(
        UploadedFile::fake()->image('photo.jpg'),
        $this->fileable->id,
        ExampleModel::class,
    );

    [$disk, $path] = explode(':', $file->src, 2);

    expect($disk)->toBe('local')
        ->and($file->extension)->toBe('jpg')
        ->and($file->mime_type)->toBe('image/jpeg')
        ->and($file->size)->toBeGreaterThan(0)
        ->and($path)->toStartWith('uploads/files/');

    Storage::disk('local')->assertExists($path);

    $this->assertDatabaseHas('files', [
        'uuid' => $file->uuid,
        'fileable_type' => ExampleModel::class,
    ]);
});

it('replaces the previous file for the same fileable and index', function () {
    $first = $this->fileService->store(
        UploadedFile::fake()->image('first.jpg'),
        $this->fileable->id,
        ExampleModel::class,
    );

    [, $firstPath] = explode(':', $first->src, 2);

    $second = $this->fileService->store(
        UploadedFile::fake()->image('second.jpg'),
        $this->fileable->id,
        ExampleModel::class,
    );

    [, $secondPath] = explode(':', $second->src, 2);

    expect(FileModel::query()->count())->toBe(1);

    Storage::disk('local')->assertMissing($firstPath);
    Storage::disk('local')->assertExists($secondPath);

    $this->assertDatabaseMissing('files', ['uuid' => $first->uuid]);
    $this->assertDatabaseHas('files', ['uuid' => $second->uuid]);
});

it('deletes the stored file from the disk when the record is deleted', function () {
    $file = $this->fileService->store(
        UploadedFile::fake()->image('photo.jpg'),
        $this->fileable->id,
        ExampleModel::class,
    );

    [, $path] = explode(':', $file->src, 2);

    $file->delete();

    Storage::disk('local')->assertMissing($path);

    $this->assertDatabaseMissing('files', ['uuid' => $file->uuid]);
});

it('serves a stored file via /file/{uuid}.{extension}', function () {
    $file = $this->fileService->store(
        UploadedFile::fake()->image('photo.jpg'),
        $this->fileable->id,
        ExampleModel::class,
    );

    $response = $this->get("/file/{$file->uuid}.{$file->extension}");

    $response->assertOk();

    expect($response->headers->get('content-type'))->toContain('image/jpeg')
        ->and($response->headers->get('content-disposition'))->toContain("{$file->uuid}.jpg");
});

it('returns 404 for an unknown file uuid', function () {
    $this->getJson('/file/'.Str::uuid().'.jpg')
        ->assertNotFound();
});
