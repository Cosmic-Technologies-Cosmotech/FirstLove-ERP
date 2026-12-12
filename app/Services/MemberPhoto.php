<?php

namespace App\Services;

use App\Rules\DecodableMemberPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

class MemberPhoto
{
    public static function rules(bool $required = false): array
    {
        return ['bail', $required ? 'required' : 'nullable', 'file', 'max:2048', new DecodableMemberPhoto()];
    }

    public static function messages(): array
    {
        return [
            'profile_picture.required' => 'Choose a JPG or PNG photo before saving.',
            'profile_picture.file' => 'Choose a valid JPG or PNG photo file.',
            'profile_picture.max' => 'This photo exceeds 2 MB. Compress it or choose a smaller JPG or PNG.',
            'profile_picture.uploaded' => 'The photo upload did not complete or exceeded the server limit. Choose a JPG or PNG up to 2 MB and try again.',
        ];
    }

    public function store(UploadedFile $photo, string $errorBag = 'default'): string
    {
        // Keep uploads directly accessible on hosting without storage symlinks.
        $filename = $photo->hashName();
        try {
            $photo->move(public_path('profile_pictures'), $filename);
        } catch (FileException) {
            throw ValidationException::withMessages([
                'profile_picture' => 'The server could not save this photo. Your existing photo has not changed. Please try again or contact your administrator.',
            ])->errorBag($errorBag);
        }

        return 'profile_pictures/'.$filename;
    }
}
