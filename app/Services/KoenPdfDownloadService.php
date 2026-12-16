<?php

namespace App\Services;

use App\Models\KoenUploadResult;
use Illuminate\Support\Facades\Storage;
use App\Models\KoenParticipant;
use ZipArchive;

class KoenPdfDownloadService
{
    public function createFailedZip(): string
    {
        $disk = Storage::disk('local');
        $path = tempnam(sys_get_temp_dir(), 'koen_');

        if ($path === false) {
            throw new \RuntimeException('一時ファイル作成失敗');
        }

        $zip = new ZipArchive();

        try {
            if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('ZIP作成失敗');
            }

            $results = KoenUploadResult::where(
                'status',
                KoenUploadResult::STATUS_FAILED
            )->get();

            foreach ($results as $result) {
                if (!$result->file_path ||
                    !$disk->exists($result->file_path)) {
                    continue;
                }

                if (!$zip->addFile(
                    $disk->path($result->file_path),
                    basename($result->file_path)
                )) {
                    throw new \RuntimeException('PDF追加失敗');
                }
            }

            if ($zip->numFiles === 0) {
                $zip->close();
                throw new \RuntimeException('対象PDFがありません');
            }

            if (!$zip->close()) {
                throw new \RuntimeException('ZIP保存失敗');
            }

            return $path;
        } catch (\Throwable $e) {
            @unlink($path);
            throw $e;
        }
    }

    public function createFileZip(
        KoenPdfService $koenPdfService,
        string $file,
        string $fileTitle
    ): string {
        $disk = Storage::disk('local');
        $path = tempnam(sys_get_temp_dir(), 'koen_');

        if ($path === false) {
            throw new \RuntimeException('一時ファイル作成失敗');
        }

        $zip = new ZipArchive();

        try {
            if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('ZIP作成失敗');
            }

            $participants = KoenParticipant::where('status', 1)
                ->whereNotNull($file)
                ->orderBy('announcenumber')
                ->cursor();

            foreach ($participants as $koen) {
                $filePath = $koenPdfService->resolvePath($koen, $file);

                if (!$filePath || !$disk->exists($filePath)) {
                    continue;
                }

                if (!$zip->addFile(
                    $disk->path($filePath),
                    basename($filePath)
                )) {
                    throw new \RuntimeException('ファイル追加失敗');
                }
            }

            if ($zip->numFiles === 0) {
                $zip->close();
                throw new \RuntimeException(
                    "ダウンロード対象の{$fileTitle}がありません。"
                );
            }

            if (!$zip->close()) {
                throw new \RuntimeException('ZIP保存失敗');
            }

            return $path;

        } catch (\Throwable $e) {
            @unlink($path);
            throw $e;
        }
    }

    public function createManuscriptZip(
        KoenPdfService $koenPdfService
    ): string {
        return $this->createFileZip(
            $koenPdfService,
            'uploadfile3',
            '予稿原稿PDF'
        );
    }
}
