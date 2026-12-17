<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;

class StripeSettingService
{
    public function updateKeys(array $data): void
    {
        foreach (config('stripe.environments') as $environment) {
            foreach ($environment['keys'] as $field => $key) {
                $value = $data[$key]['name_ja'] ?? null;

                // 未入力の場合は登録済みの値を維持
                if (blank($value)) {
                    continue;
                }

                if (config("stripe.fields.$field.encrypted")) {
                    $value = Crypt::encryptString($value);
                }

                Setting::where('type', $key)->update([
                    'name_ja' => $value,
                ]);
            }
        }
    }

    public function validateEnabledSettings(
        string $enabled,
        string $mode
    ): void {
        if ($enabled !== '1') {
            return;
        }

        $keys = config("stripe.environments.$mode.keys");

        foreach ($keys as $field => $key) {
            $value = Setting::where('type', $key)
                ->value('name_ja');

            if (blank($value)) {
                $label = config("stripe.fields.$field.label");

                throw \Illuminate\Validation\ValidationException::withMessages([
                    "{$key}.name_ja" => "{$label}を設定してください。",
                ]);
            }
        }
    }

    public function isEnabled(): bool
    {
        return Setting::where('type', config('stripe.enabled_key'))
            ->value('name_ja') === '1';
    }

    public function getMode(): string
    {
        return Setting::where('type', config('stripe.mode_key'))
            ->value('name_ja') ?? 'test';
    }

    public function getKey(
        string $field,
        ?string $mode = null
    ): ?string {
        $mode = $mode ?? $this->getMode();
        $key = config("stripe.environments.$mode.keys.$field");

        $value = Setting::where('type', $key)
            ->value('name_ja');

        if (blank($value)) {
            return null;
        }

        return config("stripe.fields.$field.encrypted")
            ? Crypt::decryptString($value)
            : $value;
    }

}
