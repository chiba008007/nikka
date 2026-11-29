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

class TopController extends Controller
{
    public function index()
    {
        $pageTops = PageTop::whereBetween('num', [1, 100])->get();
        $banners = Banner::where('status', 1)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
        return view('guest.top', compact('pageTops', 'banners'));
    }
    public function koen()
    {

        $pageTops = PageTop::where('num', '>=', 101)->get()->keyBy('num');
        $banners = Banner::where('status', 1)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
        return view('guest.koen', compact('pageTops', 'banners'));
    }
    public function sanka(
        SankaFormService $sankaFormService
    ) {
        $data = $sankaFormService->getFormData();
        return view('guest.sanka', $data);
    }


    // 確認画面
    public function sankaConfirm(
        SankaParticipantStoreRequest $request,
        SankaFormService $sankaFormService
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

        $input['total_fee_amount'] = $registrationFee + $banquetFee;

        session(['sanka_input' => $input]);

        $data['input'] = $input;
        $data['registrationFee'] = $registrationFee;
        $data['banquetFee'] = $banquetFee;

        return view('guest.sanka_confirm', $data);
    }

    // 登録確定
    public function sankaRegist(
        SankaParticipantService $service,
        SankaParticipantMailService $mailService
    ) {
        $data = session('sanka_input');

        if (!$data) {
            return redirect()->route('top.sanka');
        }

        // 参加者登録
        $participant = $service->create($data);

        // 二重登録防止のため登録後に削除
        session()->forget('sanka_input');

        // 登録完了メール送信
        $mailService->sendRegistrationMail(
            $data,
            $participant,
            true
        );

        return redirect()->route('top.sanka.complete')->with('reception_number', $participant->reception_number);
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

}
