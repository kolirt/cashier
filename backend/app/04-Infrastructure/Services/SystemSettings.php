<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Interfaces\Services\SystemSettingsInterface;
use App\Infrastructure\Persistence\Eloquent\Models\SystemSettingModel;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

final class SystemSettings implements SystemSettingsInterface
{
    public function get(string $key, ?string $default = null): ?string
    {
        /** @var SystemSettingModel|null $setting */
        $setting = SystemSettingModel::query()->find($key);

        if (is_null($setting) || is_null($setting->value)) {
            return $default;
        }

        if (!$setting->is_encrypted) {
            return (string) $setting->value;
        }

        try {
            return (string) Crypt::decryptString((string) $setting->value);
        } catch (DecryptException) {
            return $default;
        }
    }

    public function set(string $key, ?string $value, bool $encrypted = false): void
    {
        $stored = is_null($value) || !$encrypted ? $value : Crypt::encryptString($value);

        SystemSettingModel::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $stored, 'is_encrypted' => $encrypted],
        );
    }
}
