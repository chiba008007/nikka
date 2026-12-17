<?php

namespace App\Services;

use Stripe\StripeClient;
use RuntimeException;
use App\Models\SankaPaymentSession;
use Illuminate\Support\Str;

class StripePaymentService
{
    public function __construct(
        private StripeSettingService $stripeSettingService
    ) {
    }

    /**
     * 指定された環境のStripeクライアントを生成する
     */
    private function getClient(
        ?string $mode = null
    ): StripeClient {
        $secretKey = $this->stripeSettingService
            ->getKey('secret', $mode);

        if (blank($secretKey)) {
            throw new RuntimeException(
                'Stripe秘密キーが設定されていません。'
            );
        }

        return new StripeClient($secretKey);
    }

    /**
     * Stripe APIへの接続を確認する
     */
    public function checkConnection(): bool
    {
        $this->getClient()->balance->retrieve([]);

        return true;
    }

    /**
     * 決済セッションを作成する
     */
    public function createCheckoutSession(
        int $amount,
        string $name,
        array $metadata,
        string $successUrl,
        string $cancelUrl,
        string $idempotencyKey,
        string $mode
    ): \Stripe\Checkout\Session {

        return $this->getClient($mode)->checkout->sessions->create([
            'mode' => 'payment',
            'allowed_payment_method_types' => ['card'],
            'line_items' => [[
                'price_data' => [
                    'currency' => 'jpy',
                    'product_data' => ['name' => $name],
                    'unit_amount' => $amount,
                ],
                'quantity' => 1,
            ]],
            'metadata' => $metadata,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
        ], [
            'idempotency_key' => $idempotencyKey,
        ]);
    }

    /**
     * 	決済セッション情報を取得する
     */
    public function retrieveCheckoutSession(
        string $sessionId,
        string $mode
    ): \Stripe\Checkout\Session {
        return $this->getClient($mode)
            ->checkout->sessions->retrieve($sessionId, []);
    }

    /**
   * 次の未払い決済区分を取得する
   */
    public function getNextPaymentType(
        SankaPaymentSession $payment
    ): ?string {
        if (
            $payment->registration_fee_amount > 0
            && $payment->participation_paid_at === null
        ) {
            return 'participation';
        }

        if (
            $payment->banquet_fee_amount > 0
            && $payment->banquet_paid_at === null
        ) {
            return 'banquet';
        }

        return null;
    }

    /**
   * 必要な決済がすべて完了しているか確認する
   */
    public function isPaymentCompleted(
        SankaPaymentSession $payment
    ): bool {
        return $this->getNextPaymentType($payment) === null;
    }

    /**
     * 決済区分に応じた名称と金額を取得する
     */
    public function getPaymentDetails(
        string $paymentType,
        array $data
    ): array {
        return match ($paymentType) {
            'participation' => [
                'name' => '参加登録費',
                'amount' => (int) $data['registration_fee_amount'],
            ],
            'banquet' => [
                'name' => '懇親会費',
                'amount' => (int) $data['banquet_fee_amount'],
            ],
        };
    }

    /**
     * 	セッションIDの保存先カラムを取得する
     */
    private function getSessionColumn(string $paymentType): string
    {
        return match ($paymentType) {
            'participation' => 'participation_stripe_session_id',
            'banquet' => 'banquet_stripe_session_id',
        };
    }
    /**
     * 決済IDの保存先カラムを取得する
     */
    private function getPaymentColumn(string $paymentType): string
    {
        return match ($paymentType) {
            'participation' => 'participation_stripe_payment_id',
            'banquet' => 'banquet_stripe_payment_id',
        };
    }

    /**
   * 決済開始時の動作モードを取得する
   */
    private function getPaymentMode(array $paymentData): string
    {
        return $paymentData['stripe_mode']
            ?? $this->stripeSettingService->getMode();
    }
    /**
   * 保存済みの決済セッションを取得する
   */
    private function findExistingSession(
        array $paymentData,
        string $paymentType,
        string $mode
    ): ?\Stripe\Checkout\Session {
        $column = $this->getSessionColumn($paymentType);
        $sessionId = $paymentData[$column] ?? null;

        if (blank($sessionId)) {
            return null;
        }

        return $this->retrieveCheckoutSession(
            $sessionId,
            $mode
        );
    }
    /**
     * 既存セッションの再利用可否を判定する
     */
    private function canReuseSession(
        \Stripe\Checkout\Session $session
    ): bool {
        return $session->status === 'open'
            && $session->payment_status === 'unpaid'
            && !blank($session->url);
    }

    /**
   * 新規セッションの作成可否を判定する
   */
    private function canCreateSession(
        ?\Stripe\Checkout\Session $session
    ): bool {
        return $session === null
            || (
                $session->status === 'expired'
                && $session->payment_status === 'unpaid'
            );
    }

    /**
    * 決済セッションを取得または新規作成する
    */
    public function startPayment(
        SankaPaymentSession $payment,
        string $paymentType,
        string $successUrl,
        string $cancelUrl
    ): \Stripe\Checkout\Session {
        return \Illuminate\Support\Facades\DB::transaction(
            function () use ($payment, $paymentType, $successUrl, $cancelUrl) {
                $payment = SankaPaymentSession::lockForUpdate()
                    ->findOrFail($payment->id);

                $data = $payment->toArray();
                $mode = $payment->stripe_mode;

                $session = $this->findExistingSession(
                    $data,
                    $paymentType,
                    $mode
                );

                if ($session && $this->canReuseSession($session)) {
                    return $session;
                }

                if (!$this->canCreateSession($session)) {
                    throw new RuntimeException('決済状態を確認してください。');
                }

                $details = $this->getPaymentDetails($paymentType, $data);

                if ($details['amount'] <= 0 || $payment->completed_at) {
                    throw new RuntimeException('決済対象外です。');
                }

                $session = $this->createCheckoutSession(
                    $details['amount'],
                    $details['name'],
                    [
                        'payment_session_id' => $payment->id,
                        'payment_type' => $paymentType,
                    ],
                    $successUrl,
                    $cancelUrl,
                    implode(':', [
                        $payment->id, $paymentType, $mode,
                        $session->id ?? 'initial',
                        'v2',
                    ]),
                    $mode
                );

                $payment->update([
                    $this->getSessionColumn($paymentType) => $session->id,
                ]);

                return $session;
            }
        );
    }

    /**
     * Stripeの決済結果と決済管理情報の一致を確認する
     */
    private function validatePaymentResult(
        \Stripe\Checkout\Session $session,
        SankaPaymentSession $payment,
        string $paymentType,
        int $amount
    ): void {
        $column = $this->getSessionColumn($paymentType);

        if (
            $session->status !== 'complete'
            || $session->payment_status !== 'paid'
            || $session->currency !== 'jpy'
            || $session->amount_total !== $amount
            || $session->id !== $payment->$column
            || ($session->metadata->payment_session_id ?? null)
                !== $payment->id
            || ($session->metadata->payment_type ?? null)
                !== $paymentType
            || blank($session->payment_intent)
            || $session->livemode !== ($payment->stripe_mode === 'live')
        ) {
            throw new RuntimeException(
                'Stripe決済情報が一致しません。'
            );
        }
    }

    /**
   * Stripe決済結果を照合し、決済管理情報を更新する
   */
    public function completePayment(
        SankaPaymentSession $payment,
        string $paymentType
    ): void {
        \Illuminate\Support\Facades\DB::transaction(function () use (
            $payment,
            $paymentType
        ) {
            $payment = SankaPaymentSession::lockForUpdate()
                ->findOrFail($payment->id);

            $data = $payment->toArray();

            $session = $this->findExistingSession(
                $data,
                $paymentType,
                $payment->stripe_mode
            );

            if (!$session) {
                throw new RuntimeException(
                    '決済情報が見つかりません。'
                );
            }

            $details = $this->getPaymentDetails($paymentType, $data);

            // 決済結果の照合
            $this->validatePaymentResult(
                $session,
                $payment,
                $paymentType,
                $details['amount']
            );

            // 決済ID・支払日時を保存
            $dateColumn = match ($paymentType) {
                'participation' => 'participation_paid_at',
                'banquet' => 'banquet_paid_at',
            };

            $payment->update([
                $this->getPaymentColumn($paymentType)
                    => $session->payment_intent,
                $dateColumn => $payment->$dateColumn ?? now(),
            ]);
        });
    }

    /**
    * 参加登録前の決済管理情報を作成する
    */
    public function createPaymentSession(
        array $data
    ): SankaPaymentSession {
        return SankaPaymentSession::create([
            'id' => (string) Str::uuid(),
            'registration_data' => $data,
            'stripe_mode' => $this->stripeSettingService->getMode(),
            'registration_fee_amount' => $data['registration_fee_amount'],
            'banquet_fee_amount' => $data['banquet_fee_amount'],
        ]);
    }


    /**
    * 決済完了済みのStripe情報を取得する
    */
    public function getCompletedPaymentData(
        SankaPaymentSession $payment
    ): array {
        if (!$this->isPaymentCompleted($payment)) {
            throw new RuntimeException('未完了の決済があります。');
        }

        return [
            'stripe_mode' => $payment->stripe_mode,
            'participation_stripe_session_id'
                => $payment->participation_stripe_session_id,
            'participation_stripe_payment_id'
                => $payment->participation_stripe_payment_id,
            'banquet_stripe_session_id'
                => $payment->banquet_stripe_session_id,
            'banquet_stripe_payment_id'
                => $payment->banquet_stripe_payment_id,
            'participation_payment_status' =>
                $payment->participation_stripe_payment_id
                    ? config('const.payment_status.paid.value')
                    : config('const.payment_status.unpaid.value'),

            'banquet_payment_status' =>
                $payment->banquet_stripe_payment_id
                    ? config('const.payment_status.paid.value')
                    : config('const.payment_status.unpaid.value'),

            'participation_paid_at' =>
                $payment->participation_paid_at?->toDateString(),

            'banquet_paid_at' =>
                $payment->banquet_paid_at?->toDateString(),
        ];
    }


    /**
   * 全決済完了後に参加者を正式登録する
   */
    public function finalizeRegistration(
        SankaPaymentSession $payment,
        SankaParticipantService $participantService
    ): \App\Models\SankaParticipant {
        return \Illuminate\Support\Facades\DB::transaction(
            function () use ($payment, $participantService) {
                $payment = SankaPaymentSession::lockForUpdate()
                    ->findOrFail($payment->id);

                if ($payment->completed_at) {
                    throw new RuntimeException('登録済みです。');
                }

                $paymentData = $this->getCompletedPaymentData($payment);

                $participant = $participantService->create(
                    $payment->registration_data,
                    $paymentData
                );

                $payment->update([
                    'completed_at' => now(),
                    'registration_data' => null,
                ]);

                return $participant;
            }
        );
    }

    /**
   * Stripe決済が必要か判定する
   */
    public function requiresPayment(array $data): bool
    {
        return $this->stripeSettingService->isEnabled()
            && (
                $data['registration_fee_amount'] > 0
                || $data['banquet_fee_amount'] > 0
            );
    }

    /**
     * 次の未払い項目の決済画面URLを取得する
     */
    public function getCheckoutUrl(
        SankaPaymentSession $payment
    ): string {
        $paymentType = $this->getNextPaymentType($payment);

        if ($paymentType === null) {
            throw new RuntimeException('未払いの決済はありません。');
        }

        $session = $this->startPayment(
            $payment,
            $paymentType,
            route('top.sanka.payment.success', [
                'payment_type' => $paymentType,
            ]),
            route('top.sanka.payment.cancel')
        );

        return $session->url;
    }


    /**
     * 決済管理情報を取得または新規作成する
     */
    public function getOrCreatePaymentSession(
        array $data
    ): SankaPaymentSession {
        $paymentId = session('sanka_payment_session_id');

        if ($paymentId) {
            return SankaPaymentSession::findOrFail($paymentId);
        }

        $payment = $this->createPaymentSession($data);

        session(['sanka_payment_session_id' => $payment->id]);

        return $payment;
    }

    /**
   * カード決済用のPaymentIntentを作成する
   */
    public function createPaymentIntent(
        int $amount,
        array $metadata,
        string $idempotencyKey,
        string $mode
    ): \Stripe\PaymentIntent {
        return $this->getClient($mode)->paymentIntents->create([
            'amount' => $amount,
            'currency' => 'jpy',
            'metadata' => $metadata,
        ], [
            'idempotency_key' => $idempotencyKey,
        ]);
    }

    /**
   * Stripeの決済情報を取得する
   */
    public function retrievePaymentIntent(
        string $paymentIntentId,
        string $mode
    ): \Stripe\PaymentIntent {
        return $this->getClient($mode)
            ->paymentIntents->retrieve($paymentIntentId, []);
    }


    /**
   * PaymentIntentの決済結果を照合する
   */
    private function validatePaymentIntent(
        \Stripe\PaymentIntent $intent,
        SankaPaymentSession $payment,
        string $paymentType
    ): void {
        $details = $this->getPaymentDetails(
            $paymentType,
            $payment->toArray()
        );

        if (
            $intent->status !== 'succeeded'
            || $intent->currency !== 'jpy'
            || $intent->amount_received !== $details['amount']
            || ($intent->metadata->payment_session_id ?? null)
                !== $payment->id
            || ($intent->metadata->payment_type ?? null)
                !== $paymentType
            || $intent->livemode !== ($payment->stripe_mode === 'live')
        ) {
            throw new RuntimeException(
                'Stripe決済情報が一致しません。'
            );
        }
    }

    /**
   * 決済情報を取得または新規作成する
   */
    public function preparePaymentIntent(
        SankaPaymentSession $payment,
        string $paymentType
    ): \Stripe\PaymentIntent {
        return \Illuminate\Support\Facades\DB::transaction(
            function () use ($payment, $paymentType) {
                $payment = SankaPaymentSession::lockForUpdate()
                    ->findOrFail($payment->id);

                $details = $this->getPaymentDetails(
                    $paymentType,
                    $payment->toArray()
                );

                if ($details['amount'] <= 0 || $payment->completed_at) {
                    throw new RuntimeException('決済対象外です。');
                }

                $column = $this->getPaymentColumn($paymentType);

                // 作成済みの決済情報を再利用
                if ($payment->$column) {
                    return $this->retrievePaymentIntent(
                        $payment->$column,
                        $payment->stripe_mode
                    );
                }

                $intent = $this->createPaymentIntent(
                    $details['amount'],
                    [
                        'payment_session_id' => $payment->id,
                        'payment_type' => $paymentType,
                    ],
                    "{$payment->id}:{$paymentType}:intent:v2",
                    $payment->stripe_mode
                );

                $payment->update([$column => $intent->id]);

                return $intent;
            }
        );
    }

    /**
 * PaymentIntentの決済完了を確認する
 */
    public function completePaymentIntent(
        SankaPaymentSession $payment,
        string $paymentType
    ): void {
        \Illuminate\Support\Facades\DB::transaction(
            function () use ($payment, $paymentType) {
                $payment = SankaPaymentSession::lockForUpdate()
                    ->findOrFail($payment->id);

                $column = $this->getPaymentColumn($paymentType);

                if (blank($payment->$column)) {
                    throw new RuntimeException('決済情報がありません。');
                }

                $intent = $this->retrievePaymentIntent(
                    $payment->$column,
                    $payment->stripe_mode
                );

                // Stripe APIで決済結果を照合
                $this->validatePaymentIntent(
                    $intent,
                    $payment,
                    $paymentType
                );

                $dateColumn = match ($paymentType) {
                    'participation' => 'participation_paid_at',
                    'banquet' => 'banquet_paid_at',
                };

                // 支払日時を保存
                $payment->update([
                    $dateColumn => $payment->$dateColumn ?? now(),
                ]);
            }
        );
    }

}
