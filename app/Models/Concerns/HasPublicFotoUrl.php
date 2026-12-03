<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;

trait HasPublicFotoUrl
{
    /**
     * Resolve foto attribute into a valid public URL, or null when missing on disk.
     */
    public function getFotoUrlAttribute(): ?string
    {
        if (empty($this->foto) || !is_string($this->foto)) {
            return null;
        }

        $foto = trim($this->foto);
        if ($foto === '') {
            return null;
        }

        if (
            str_starts_with($foto, 'http://') ||
            str_starts_with($foto, 'https://') ||
            str_starts_with($foto, 'data:') ||
            str_starts_with($foto, '/')
        ) {
            return $foto;
        }

        $relativePath = ltrim($foto, '/');
        if (
            !Storage::disk('public')->exists($relativePath) &&
            !is_file(public_path('storage/' . $relativePath))
        ) {
            return null;
        }

        return '/storage/' . $relativePath;
    }
}
