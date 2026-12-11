<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

class MemberPhoto
{
    public function store(UploadedFile $photo): string
    {
        // Keep uploads directly accessible on hosting without storage symlinks.
        $filename = $photo->hashName();
        $photo->move(public_path('profile_pictures'), $filename);

        return 'profile_pictures/'.$filename;
    }
}
