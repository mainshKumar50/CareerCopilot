<?php

namespace App\Services;

use App\Models\Resume;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use RuntimeException;

class ResumeUploadService
{
    public function store(User $user, UploadedFile $file, ?string $title = null): Resume
    {
        $path = $file->store('resumes/'.$user->id, 'local');

        if ($path === false) {
            throw new RuntimeException('The resume file could not be stored.');
        }

        return $user->resumes()->create([
            'title' => $title ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'is_primary' => ! $user->resumes()->exists(),
        ]);
    }
}
