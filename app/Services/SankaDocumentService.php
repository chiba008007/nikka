<?php

namespace App\Services;

use App\Models\SankaParticipant;
use App\Models\SankaPaymentSession;
use TCPDF;
use App\Models\SankaFeeOption;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

class SankaDocumentService
{
    public function participationReceipt(SankaParticipant $participant): string
    {
        return $this->createReceipt($participant, false);
    }

    public function banquetReceipt(SankaParticipant $participant): string
    {
        return $this->createReceipt($participant, true);
    }

    private function createReceipt(
        SankaParticipant $participant,
        bool $isBanquet
    ): string {

        $prefix = $isBanquet ? 'banquet' : 'participation';
        $paymentId = $participant->{$prefix . '_stripe_payment_id'};

        $payment = null;

        if ($paymentId) {
            $payment = SankaPaymentSession::where(
                $prefix . '_stripe_payment_id',
                $paymentId
            )
                ->whereNotNull($prefix . '_paid_at')
                ->whereNotNull('completed_at')
                ->firstOrFail();
        }

        $amount = $isBanquet
            ? $payment?->banquet_fee_amount
            : $payment?->registration_fee_amount;

        if ($amount === null) {
            $option = SankaFeeOption::whereHas('item', function ($query) use ($isBanquet) {
                $query->where('name', $isBanquet ? 'banquet_fee' : 'registration_fee');
            })->where(
                'value',
                $isBanquet
                ? $participant->banquet_status
                : $participant->participation_status
            )->first();

            $amount = $isBanquet
                ? $option?->prices()
                    ->where('join_type_id', $participant->participation_status)
                    ->value('amount')
                : $option?->amount;
        }

        $settings = Setting::whereIn('type', [
            'receiptname',
            'receiptiss',
            'receiptseal',
        ])->pluck('name_ja', 'type');

        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8');

        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(15, 15, 15);
        $pdf->AddPage();

        $title = $participant->{$prefix . '_receipt_count'} > 0
            ? '領収書（再発行）'
            : '領収書';

        $pdf->SetFont('kozgopromedium', '', 18);
        $pdf->Cell(0, 10, $title, 0, 1, 'C');

        $pdf->SetFont('kozgopromedium', '', 10);

        // 発行日
        $pdf->Cell(
            0,
            6,
            '発行日：' . now()->format('Y年n月j日'),
            0,
            1,
            'R'
        );
        // 注文日
        $pdf->Cell(
            0,
            6,
            '注文日：' . $participant->created_at->format('Y年n月j日'),
            0,
            1,
            'R'
        );
        // 受付番号
        $pdf->Cell(
            0,
            6,
            'No. ' . $participant->reception_number,
            0,
            1,
            'R'
        );

        // 支払金額が取得できない場合は発行しない
        abort_if($amount === null, 403, '支払金額を確認できません。');

        $pdf->Ln(15);
        $pdf->SetFont('kozgopromedium', '', 12);

        // 所属
        $pdf->Cell(0, 8, $participant->add_column_5, 0, 1);

        // 氏名
        $pdf->Cell(
            0,
            10,
            $participant->add_column_1 . ' ' .
            $participant->add_column_2 . ' 様',
            0,
            1
        );

        // 発行者情報
        $pdf->Ln(8);
        $pdf->SetFont('kozgopromedium', '', 11);
        $pdf->Cell(0, 7, $settings->get('receiptname') ?? '', 0, 1, 'R');
        $pdf->Cell(0, 7, $settings->get('receiptiss') ?? '', 0, 1, 'R');

        // 印影画像
        $sealPath = $settings->get('receiptseal');
        $disk = Storage::disk('local');

        if ($sealPath && $disk->exists($sealPath)) {
            $y = $pdf->GetY();

            $pdf->Image(
                $disk->path($sealPath),
                175,
                $y,
                20,
                0
            );

            $pdf->SetY($y + 25);
        }

        $pdf->Ln(5);
        $pdf->Cell(0, 8, '下記正に領収いたしました。', 0, 1);

        $pdf->SetFont('kozgopromedium', '', 12);

        // お支払い方法
        $paymentMethod = $paymentId
            ? 'クレジットカード'
            : '';

        $pdf->Cell(45, 10, 'お支払い方法', 1, 0, 'C');
        $pdf->Cell(135, 10, $paymentMethod, 1, 1, 'C');

        $paidAt = $participant->{$prefix . '_paid_at'};

        $pdf->Cell(45, 10, 'お支払い日', 1, 0, 'C');
        $pdf->Cell(
            135,
            10,
            $paidAt
                ? \Carbon\Carbon::parse($paidAt)->format('Y年n月j日')
                : '',
            1,
            1,
            'C'
        );

        // 領収金額
        $pdf->SetFont('kozgopromedium', '', 16);
        $pdf->Cell(45, 15, '金額', 1, 0, 'C');
        $pdf->Cell(135, 15, number_format($amount) . ' 円', 1, 1, 'C');


        // 領収明細
        $pdf->Ln(15);
        $pdf->SetFont('kozgopromedium', '', 11);

        // 見出し
        $pdf->SetFillColor(230, 230, 230);
        $pdf->Cell(90, 10, '区分／項目', 1, 0, 'C', true);
        $pdf->Cell(35, 10, '単価', 1, 0, 'C', true);
        $pdf->Cell(20, 10, '数量', 1, 0, 'C', true);
        $pdf->Cell(35, 10, '金額', 1, 1, 'C', true);

        // 明細
        $itemName = $isBanquet ? '懇親会費' : '参加登録費';
        $pdf->Cell(90, 12, $itemName, 1, 0, 'L');
        $pdf->Cell(35, 12, number_format($amount), 1, 0, 'R');
        $pdf->Cell(20, 12, '1', 1, 0, 'C');
        $pdf->Cell(35, 12, number_format($amount), 1, 1, 'R');

        // 合計
        $pdf->Cell(145, 10, '合計', 1, 0, 'R');
        $pdf->Cell(35, 10, number_format($amount), 1, 1, 'R');

        // 但し書き
        $pdf->Ln(15);
        $pdf->SetFont('kozgopromedium', '', 11);

        $pdf->MultiCell(
            180,
            15,
            $isBanquet
        ? '懇親会費として領収いたしました。'
        : '参加費として領収いたしました。',
            1,
            'L'
        );

        return $pdf->Output('', 'S');
    }
}
