<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PageTop;
use App\Models\Banner;
use App\Services\SankaFormService;
use App\Services\SankaParticipantMailService;
use App\Http\Requests\SankaParticipantStoreRequest;
use App\Services\SankaParticipantService;
use App\Models\Setting;
use App\Models\SankaParticipant;
use Illuminate\Support\Facades\Hash;
use App\Models\SankaFormItem;
use App\Services\LoginFormService;
use App\Models\KoenParticipant;
use App\Services\StripePaymentService;
use App\Services\SankaRegistrationCompletionService;
use App\Services\StripeSettingService;

class TopController extends Controller
{
    public function index(LoginFormService $loginFormService)
    {
        $pageTops = PageTop::whereBetween('num', [1, 100])->get();
        $banners = Banner::where('status', 1)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
        $logoutButton = $loginFormService->getLogoutButton();

        return view('guest.top', compact(
            'pageTops',
            'banners',
            'logoutButton'
        ));

    }

    public function koen(LoginFormService $loginFormService)
    {

        $pageTops = PageTop::where('num', '>=', 101)->get()->keyBy('num');
        $banners = Banner::where('status', 1)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
        $logoutButton = $loginFormService->getLogoutButton();

        return view('guest.koen', compact(
            'pageTops',
            'banners',
            'logoutButton'
        ));
    }
    public function sanka(
        SankaFormService $sankaFormService
    ) {

        // ログイン済みの場合はトップページへ戻す
        if (session()->has('sanka_participant_id')) {
            return redirect()->to('/top');
        }
        $data = $sankaFormService->getFormData();
        return view('guest.sanka', $data);
    }


    // 確認画面
    public function sankaConfirm(
        SankaParticipantStoreRequest $request,
        SankaFormService $sankaFormService,
        StripePaymentService $stripePaymentService,
        StripeSettingService $stripeSettingService
    ) {
        $data = $sankaFormService->getFormData();

        $input = $request->validated();
        $input['registration_fee'] = $request->input('registration_fee');
        $input['banquet_fee'] = $request->input('banquet_fee', 0);

        $feeItems = $data['feeItems'];

        // 参加登録費
        $registration = $feeItems['registration_fee']->options
            ->firstWhere('value', $input['registration_fee']);

        if (!$registration) {
            return back()->withInput()->withErrors([
                'registration_fee' => '参加区分を選択してください。',
            ]);
        }

        $registrationFee = $registration->amount;
        $banquetFee = 0;

        // 懇親会費
        if ($input['banquet_fee']) {
            $banquet = $feeItems['banquet_fee']->options
                ->firstWhere('value', $input['banquet_fee']);

            $price = $banquet?->prices
                ->firstWhere('join_type_id', $input['registration_fee']);

            if (!$price) {
                return back()->withInput()->withErrors([
                    'banquet_fee' => '懇親会の選択が不正です。',
                ]);
            }

            $banquetFee = $price->amount;
        }
        $input['registration_fee_amount'] = $registrationFee;
        $input['banquet_fee_amount'] = $banquetFee;

        $input['total_fee_amount'] = $registrationFee + $banquetFee;

        session(['sanka_input' => $input]);

        $data['input'] = $input;
        $data['registrationFee'] = $registrationFee;
        $data['banquetFee'] = $banquetFee;

        $data['isUpdate'] = false;

        // Stripe決済の要否を判定
        $data['requiresPayment'] =
            $stripePaymentService->requiresPayment($input);
        // Stripe公開キーを取得
        $data['stripePublicKey'] = $data['requiresPayment']
            ? $stripeSettingService->getKey('public')
            : null;
        return view('guest.sanka_confirm', $data);
    }

    // 登録確定
    public function sankaRegist(
        SankaParticipantService $service,
        SankaRegistrationCompletionService $completionService,
        StripePaymentService $stripePaymentService
    ) {
        $data = session('sanka_input');

        if (!$data) {
            return redirect()->route('top.sanka');
        }

        // Stripe決済が必要な場合
        if ($stripePaymentService->requiresPayment($data)) {
            $payment = $stripePaymentService
                ->getOrCreatePaymentSession($data);

            return redirect()->away(
                $stripePaymentService->getCheckoutUrl($payment)
            );
        }

        // 参加者登録
        $participant = $service->create($data);

        // 共通の登録完了処理
        return $completionService->complete($data, $participant);
    }

    // 完了画面
    public function sankaComplete(
        SankaFormService $sankaFormService
    ) {
        $data = $sankaFormService->getFormData();

        $data['sankaNumber'] = Setting::where('type', 'sankanumber')
            ->firstOrFail();

        return view('guest.sanka_complete', $data);
    }

    public function sankaUpdateConfirm(
        SankaParticipantStoreRequest $request,
        SankaFormService $sankaFormService
    ) {
        $data = $sankaFormService->getFormData();

        $input = $request->validated();

        // 更新内容をセッションに保存
        session(['sanka_update_input' => $input]);

        $data['input'] = $input;
        $data['isUpdate'] = true;

        return view('guest.sanka_confirm', $data);
    }

    public function sankaUpdate(
        SankaParticipantService $service
    ) {
        $participant = SankaParticipant::where('status', 1)
            ->findOrFail(session('sanka_participant_id'));

        $data = session('sanka_update_input');

        if (!$data) {
            return redirect()->route('top.sanka.edit');
        }

        // 登録済みの参加区分・懇親会区分を維持
        $data['registration_fee'] = $participant->participation_status;
        $data['banquet_fee'] = $participant->banquet_status;

        $service->update($participant, $data);

        session()->forget('sanka_update_input');

        return redirect()
            ->route('top.sanka.complete')
            ->with('reception_number', $participant->reception_number);
    }

    public function sankaLoginForm(
        Request $request,
        SankaFormService $sankaFormService,
        LoginFormService $loginFormService
    ) {
        $data = $sankaFormService->getFormData();

        $type = $request->query('type', 'sanka');

        $data = $loginFormService->apply($data, $type);

        $data['code'] = Setting::whereIn('type', [
            'sankacode1', 'sankacode2', 'sankacode3',
        ])->pluck('name_ja', 'type');

        return view('guest.sanka_login', $data);
    }

    public function sankaEdit(SankaFormService $sankaFormService)
    {
        $data = $sankaFormService->getFormData();

        $participant = SankaParticipant::find(
            session('sanka_participant_id')
        );

        if (!$participant) {
            return view('guest.sanka_login', $data);
        }

        $data['participant'] = $participant;

        return view('guest.sanka_edit', $data);
    }

    public function sankaLogin(
        Request $request,
        LoginFormService $loginFormService
    ) {

        $formItems = SankaFormItem::where('status', 1)
        ->whereIn('name', [
            'login_form_login_id',
            'login_form_login_password',
            'login_form_login_error',
        ])
        ->get()
        ->keyBy('name');

        $errorField = session('language', 'jp') === 'en'
            ? 'error_message_en'
            : 'error_message_ja';

        $request->validate([
            'login_id' => 'required|digits:4',
            'password' => 'required|string',
        ], [
            'login_id.required' => $formItems['login_form_login_id']->{$errorField},
            'password.required' => $formItems['login_form_login_password']->{$errorField},
        ]);

        $code = Setting::whereIn('type', [
            'sankacode1', 'sankacode2', 'sankacode3',
        ])->pluck('name_ja', 'type');

        $loginId = sprintf(
            '%s%04d-%s-%s',
            $code['sankacode1'],
            $request->login_id,
            $code['sankacode2'],
            $code['sankacode3']
        );

        $participant = SankaParticipant::where(
            'reception_number',
            $loginId
        )->where('status', 1)->first();

        // パスワード項目を動的に取得する
        $passwordColumn = SankaFormItem::query()
            ->where('status', 1)
            ->where('group_key', 'password')
            ->where('name', 'like', 'add_column_%')
            ->value('name');

        $label = session('language', 'jp') === 'en'
                ? 'label_en'
                : 'label_ja';
        // パスワード照合
        if (
            !$participant ||
            !$passwordColumn ||
            empty($participant->{$passwordColumn}) ||
            !Hash::check(
                $request->password,
                $participant->{$passwordColumn}
            )
        ) {


            return back()->withErrors([
                'login_id' => $loginFormService->getErrorMessage(
                    $request->input('type', 'sanka'),
                    $formItems['login_form_login_error']->{$label}
                ),
            ])->withInput($request->only('login_id'));
        }

        // 講演登録済みチェック
        if (
            in_array($request->input('type'), ['koen_edit', 'koen_pdf'], true)
            && !KoenParticipant::where('participant_id', $participant->id)->exists()
        ) {
            return back()->withErrors([
                'login_id' => $loginFormService->getErrorMessage(
                    $request->input('type'),
                    $formItems['login_form_login_error']->{$label}
                ),
            ])->withInput($request->only('login_id'));
        }


        $request->session()->regenerate();

        session(['sanka_participant_id' => $participant->id]);

        $route = match ($request->input('type')) {
            'top' => 'top',
            'koen_edit' => 'top.koen.edit',
            'koen_pdf' => 'top.koen.pdf',
            default => 'top.sanka.edit',
        };

        return redirect()->route($route);
    }

    public function sankaLogout(Request $request)
    {
        // 参加者関連のセッションを削除
        $request->session()->forget([
            'sanka_participant_id',
            'sanka_input',
            'sanka_update_input',
            'koen_input',
            'koen_is_update',
        ]);

        // セッションIDとCSRFトークンを再生成
        $request->session()->regenerate();

        return redirect()->route('top');
    }

}
