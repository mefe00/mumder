<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Checks the real content type of uploaded files (sniffed from the bytes, not the client's
 * name or declared type), so a renamed file is a validation error instead of a failed save.
 */
class RealMimeTypeRule implements ValidationRule
{
    /**
     * @param  array<int, string>  $mimeTypes
     */
    public function __construct(private readonly array $mimeTypes) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $files = is_array($value) ? $value : [$value];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        foreach ($files as $file) {
            // Only fresh uploads are checked; already stored files are plain path strings.
            if (! $file instanceof TemporaryUploadedFile) {
                continue;
            }

            $path = $file->getRealPath();

            if (! is_file($path)) {
                continue;
            }

            $detected = finfo_file($finfo, $path);

            if (! is_string($detected) || ! in_array($detected, $this->mimeTypes, true)) {
                $fail('Dosyanın içeriği izin verilen türlerden biri değil.');

                return;
            }
        }
    }
}
