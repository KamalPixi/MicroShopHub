<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Facades\Storage;

trait SeedsPublicAssets
{
    /**
     * Ensure a seeded asset from public/images/seed exists on the public storage disk.
     */
    protected function publishSeedAsset(string $relativePath): string
    {
        $sourcePath = public_path('images/seed/' . ltrim($relativePath, '/'));
        $storagePath = 'seed/' . ltrim($relativePath, '/');

        if (file_exists($sourcePath) && ! Storage::disk('public')->exists($storagePath)) {
            Storage::disk('public')->put($storagePath, file_get_contents($sourcePath));
        }

        return $storagePath;
    }
}
