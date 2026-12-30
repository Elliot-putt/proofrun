<?php

namespace App\Services\Runs;

use App\Models\TestRun;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ScreenshotStore
{
    private const PNG_SIGNATURE = "\x89PNG\r\n\x1a\n";

    public function accepts(string $name): bool
    {
        return $name === basename($name)
            && Str::endsWith($name, '.png')
            && Str::length($name) <= 120
            && ctype_alnum(Str::remove(['.', '-', '_'], $name));
    }

    public function store(TestRun $run, string $name, string $image): bool
    {
        if (! $this->accepts($name) || ! $this->isPng($image)) {
            return false;
        }

        return $this->disk()->put("{$run->screenshotDirectory()}/{$name}", $image);
    }

    public function response(TestRun $run, string $name): StreamedResponse
    {
        abort_unless(in_array($name, $run->screenshots ?? [], true), 404);

        return $this->disk()->response("{$run->screenshotDirectory()}/{$name}", $name, [
            'Content-Type' => 'image/png',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function delete(TestRun $run): void
    {
        $this->disk()->deleteDirectory($run->screenshotDirectory());
    }

    private function isPng(string $image): bool
    {
        return Str::startsWith($image, self::PNG_SIGNATURE)
            && strlen($image) <= config('proofrun.limits.screenshot_bytes');
    }

    private function disk(): Filesystem
    {
        return Storage::disk('local');
    }
}
