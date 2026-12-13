<?php

namespace App\Services;

use App\Models\KoenUploadResult;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class KoenPdfReuploadService
{
    public function upload(UploadedFile $file): array
    {
        $zip = new ZipArchive();

        if ($zip->open($file->getRealPath()) !== true) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'zip_file' => 'ZIPを読み込めません。',
            ]);
        }

        $success = 0;
        $failed = [];
        $disk = Storage::disk('local');

        $results = KoenUploadResult::where(
            'status',
            KoenUploadResult::STATUS_FAILED
        )->whereNotNull('file_path')->get()
            ->groupBy(fn ($result) => basename($result->file_path));

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);

                if (!$name || str_ends_with($name, '/')) {
                    continue;
                }

                $filename = basename($name);
                $matches = $results->get($filename);

                if (!$matches || $matches->count() !== 1 ||
                    strtolower(pathinfo($filename, PATHINFO_EXTENSION)) !== 'pdf') {
                    $failed[] = $filename;
                    continue;
                }

                $result = $matches->first();
                $content = $zip->getFromIndex($i, 10485761);

                if ($content === false ||
                    strlen($content) > 10485760 ||
                    !str_starts_with($content, '%PDF-') ||
                    !$disk->put($result->file_path, $content)) {
                    $failed[] = $filename;
                    continue;
                }

                $result->update([
                    'status' => KoenUploadResult::STATUS_PENDING,
                    'error_message' => null,
                ]);

                $results->forget($filename);
                $success++;
            }
        } finally {
            $zip->close();
        }

        return compact('success', 'failed');
    }
}
