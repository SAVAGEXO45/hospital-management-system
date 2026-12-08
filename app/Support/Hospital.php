<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\HospitalSetting;
use App\Models\User;
use App\Notifications\HospitalMail;
use App\Notifications\HospitalUpdate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Hospital
{
    public static function expectedDatabaseName(): string
    {
        return app()->isProduction() ? 'hospital_management_production' : 'hospital_management_new';
    }

    public static function settings(): array
    {
        return HospitalSetting::pluck('value', 'key')->all();
    }

    public static function audit(string $action, Model $subject): void
    {
        ActivityLog::create([
            'user_id' => auth()->id(), 'action' => $action,
            'subject_type' => $subject->getMorphClass(), 'subject_id' => $subject->getKey(),
        ]);
    }

    public static function notify(?User $user, string $message, string $section): void
    {
        if ($user?->active) {
            $user->notify(new HospitalUpdate($message, $section));
            if (config('hospital.mail_updates') && config('mail.default') === 'smtp') {
                DB::afterCommit(fn () => $user->notify(new HospitalMail($message, $section, true)));
            }
        }
    }

    public static function money(int $minor): string
    {
        return '₦'.number_format($minor / 100, 2);
    }
}
