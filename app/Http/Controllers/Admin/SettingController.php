<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Setting;
use App\Services\StripeSettingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    //
    public function index(Request $request)
    {
        $form = [];

        $form = Setting::get()->keyBy('type');

        return view('admin.setting', compact('form'));
    }

    public function document(string $type)
    {
        abort_unless(
            in_array($type, ['receiptseal', 'certfile'], true),
            404
        );

        $path = Setting::where('type', $type)
            ->value('name_ja');

        $disk = Storage::disk('local');

        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path);
    }

    // 設定更新
    public function edit(
        Request $request,
        StripeSettingService $stripeSettingService
    ) {
        $data = $request->validate([
            'sankanumber.name_ja' => 'required|string|max:1280',
            'sankanumber.name_en' => 'nullable|string|max:1280',
            'sankacode1.name_ja' => 'required|string|max:1280',
            'sankacode2.name_ja' => 'required|string|max:1280',
            'sankacode3.name_ja' => 'required|string|max:1280',
            'koennumber.name_ja' => 'required|string|max:1280',
            'koennumber.name_en' => 'nullable|string|max:1280',
            'koencode1.name_ja' => 'required|string|max:1280',
            'koencode2.name_ja' => 'required|string|max:1280',
            'koencode3.name_ja' => 'required|string|max:1280',
            'stripe.name_ja' => 'required|in:0,1',
            'stripemode.name_ja' => 'required|in:test,live',
            'receiptname.name_ja' => 'nullable|string|max:1280',
            'receiptiss.name_ja' => 'nullable|string|max:1280',
        ]);
        $request->validate([
            'receiptseal_file' => 'nullable|image|mimes:png,jpg,jpeg|max:5120',
            'certfile_upload' => 'nullable|file|mimes:pdf,png,jpg,jpeg|max:10240',
        ]);

        $keyRules = [];

        foreach (config('stripe.environments') as $environment) {
            foreach ($environment['keys'] as $field => $key) {
                $prefix = $environment['prefixes'][$field];

                $keyRules["{$key}.name_ja"] = [
                    'nullable',
                    'string',
                    'max:512',
                    'starts_with:' . $prefix,
                ];
            }
        }

        $stripeData = $request->validate($keyRules);

        DB::transaction(function () use (
            $data,
            $stripeData,
            $stripeSettingService,
            $request
        ) {
            foreach ($data as $type => $values) {
                Setting::where('type', $type)->update($values);
            }
            foreach ([
                    'receiptseal_file' => 'receiptseal',
                    'certfile_upload' => 'certfile',
                ] as $field => $type) {
                if ($request->hasFile($field)) {
                    $path = $request->file($field)
                        ->store('documents', 'local');

                    if (!$path) {
                        throw new \RuntimeException('ファイルの保存に失敗しました。');
                    }

                    Setting::where('type', $type)
                        ->update(['name_ja' => $path]);
                }
            }

            $stripeSettingService->updateKeys($stripeData);

            $stripeSettingService->validateEnabledSettings(
                $data['stripe']['name_ja'],
                $data['stripemode']['name_ja']
            );

        });

        return redirect()
            ->route('home.list.setting')
            ->with('success', '更新しました。');
    }
}
