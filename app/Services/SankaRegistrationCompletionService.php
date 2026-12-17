<?php

namespace App\Services;

use App\Models\SankaParticipant;
use Illuminate\Http\RedirectResponse;

class SankaRegistrationCompletionService
{
    public function __construct(
        private SankaParticipantMailService $mailService
    ) {
    }

    /**
     * 参加登録後の共通完了処理
     */
    public function complete(
        array $data,
        SankaParticipant $participant
    ): RedirectResponse {
        // ログイン状態にする
        session()->regenerate();
        session(['sanka_participant_id' => $participant->id]);

        // 使用済みセッション情報を削除
        session()->forget([
            'sanka_input',
            'sanka_payment_session_id',
        ]);

        // 登録完了メール送信
        $this->mailService->sendRegistrationMail(
            $data,
            $participant,
            true
        );

        return redirect()->route('top.sanka.complete')
            ->with('reception_number', $participant->reception_number);
    }
}
