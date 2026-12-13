<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\KoenUploadResult;
use App\Services\KoenPdfService;
use Illuminate\Contracts\Console\Isolatable;

class KoenPdfStampCommand extends Command implements Isolatable
{
    protected $signature = 'koen:pdf-stamp';

    protected $description = 'PDFへの発表番号一括印字';

    public function handle(KoenPdfService $service): int
    {
        $query = KoenUploadResult::where(
            'status',
            KoenUploadResult::STATUS_PENDING
        );

        $this->info('対象件数：' . $query->count());

        $query->chunkById(20, function ($results) use ($service) {
            foreach ($results as $result) {
                $service->process($result);

                $this->info(
                    $result->announcenumber . '：' .
                    $result->refresh()->status
                );
            }
        });

        $this->info('PDF印字処理完了');

        return self::SUCCESS;
    }
}
