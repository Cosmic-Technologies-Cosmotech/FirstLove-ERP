<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class DecodableMemberPhoto implements ValidationRule
{
    public const MAX_DIMENSION = 4096;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!$value instanceof UploadedFile || !$value->isValid()) {
            $fail('The photo upload did not complete. Choose a JPG or PNG up to 2 MB and try again.');
            return;
        }

        if (!in_array($value->getMimeType(), ['image/jpeg', 'image/png'], true)) {
            $fail('This file is not a supported JPG or PNG photo. Convert HEIC, HEIF, WebP or other formats to JPG or PNG first; renaming the file does not convert it.');
            return;
        }

        $dimensions = @getimagesize($value->getRealPath());
        if (!$dimensions || $dimensions[0] < 1 || $dimensions[1] < 1) {
            $fail('This photo is damaged or unreadable. Export a fresh JPG or PNG and try again.');
            return;
        }
        if ($dimensions[0] > self::MAX_DIMENSION || $dimensions[1] > self::MAX_DIMENSION) {
            $fail('This photo is too large in dimensions. Resize it to no more than 4096 pixels wide and 4096 pixels high.');
            return;
        }
        if (!function_exists('imagecreatefromstring')) {
            $fail('The server cannot verify photos right now. Ask your administrator to enable PHP GD, then try again.');
            return;
        }

        // MIME and dimensions can be valid even when the actual image data is damaged.
        $warning = false;
        $image = false;
        set_error_handler(function () use (&$warning) {
            $warning = true;
            return true;
        });
        try {
            $image = imagecreatefromstring(file_get_contents($value->getRealPath()));
        } catch (\Throwable) {
            $warning = true;
        } finally {
            restore_error_handler();
        }
        $valid = $image !== false && !$warning;
        unset($image);
        if (!$valid) {
            $fail('This photo is damaged or unreadable. Export a fresh JPG or PNG and try again.');
        }
    }
}
