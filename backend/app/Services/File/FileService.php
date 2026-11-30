<?php

namespace App\Services\File;

class FileService implements IFileService
{
    public function uploadFile($file)
    {
        $filename = str_replace(' ', '_', $file->getClientOriginalName());
        if ($filename == 'blob') {
            $filename = $filename . ".jpg";
        }
        $path = $file->storeAs('/uploads/' . date('Y-m-d-h-m-s'), $filename, 'public');

        return $path;
    }
}
