<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Portfolio
{
    public function store(UploadedFile $image): string
    {
        $original = $image->getClientOriginalName();
        if (! preg_match('/^[^\/\\\\\x00-\x1f.]{1,160}\.(jpe?g|png|webp)$/iD', $original) || ! ($bitmap = @imagecreatefromstring($image->get()))) {
            throw ValidationException::withMessages(['image' => 'Use a JPEG, PNG or WebP with a simple filename.']);
        }
        $path = 'portfolio/'.Str::uuid().'.webp';
        ob_start();
        try {
            $ok = imagewebp($bitmap, null, 88);
            $bytes = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if (! $ok || ! $bytes || ! Storage::disk('local')->put($path, $bytes)) {
            $this->remove($path);
            throw ValidationException::withMessages(['image' => 'The image could not be stored. Please try again.']);
        }

        return $path;
    }

    public function remove(?string $path): void
    {
        if ($path && str_starts_with($path, 'portfolio/')) {
            Storage::disk('local')->delete($path);
        }
    }
}
