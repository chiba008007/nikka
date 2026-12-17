<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SankaPaymentSession;
use App\Services\StripePaymentService;
use App\Services\SankaParticipantService;
use App\Services\SankaRegistrationCompletionService;

class SankaPaymentController extends Controller
{
    //
    /**
     * Stripe決済完了後の処理
     */
    public function success(
        Request $request,
        StripePaymentService $stripePaymentService,
        SankaParticipantService $participantService,
        SankaRegistrationCompletionService $completionService
    ) {
        $validated = $request->validate([
            'payment_type' => 'required|in:participation,banquet',
        ]);

        $payment = SankaPaymentSession::findOrFail(
            session('sanka_payment_session_id')
        );

        // PaymentIntentの決済結果を照合する
        $stripePaymentService->completePaymentIntent(
            $payment,
            $validated['payment_type']
        );

        $payment->refresh();

        // 未払いの項目があれば次の決済へ進む
        if (!$stripePaymentService->isPaymentCompleted($payment)) {
            return response()->json([
                'completed' => false,
            ]);
        }

        // 正式登録処理は次の工程で接続
        // 正式な参加登録
        $data = $payment->registration_data;

        $participant = $stripePaymentService->finalizeRegistration(
            $payment,
            $participantService
        );

        // ログイン状態にする
        $response = $completionService->complete($data, $participant);

        return response()->json([
            'completed' => true,
            'redirectUrl' => $response->getTargetUrl(),
        ]);
    }

    /**
     * 決済未完了時に参加登録画面へ戻る
     */
    public function cancel()
    {
        return redirect()->route('top.sanka');
    }

    /**
     * 次の決済に必要な情報を取得する
     */
    public function start(
        StripePaymentService $stripePaymentService
    ) {
        $data = session('sanka_input');

        abort_unless($data, 403);

        $payment = $stripePaymentService
            ->getOrCreatePaymentSession($data);

        abort_unless(
            $stripePaymentService->requiresPayment($data),
            403
        );

        $paymentType = $stripePaymentService
            ->getNextPaymentType($payment);

        abort_if($paymentType === null, 409);

        $intent = $stripePaymentService
            ->preparePaymentIntent($payment, $paymentType);

        return response()->json([
            'clientSecret' => $intent->client_secret,
            'paymentType' => $paymentType,
        ]);
    }


}
