<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;

class Access
{
    public static function patients(User $user)
    {
        return match ($user->role) {
            'administrator', 'receptionist' => Patient::query(),
            'patient' => Patient::where('user_id', $user->id),
            'doctor' => Patient::whereHas('appointments', fn ($query) => $query->where('doctor_id', $user->doctor?->id)
                ->whereIn('status', ['confirmed', 'completed'])),
            'nurse' => Patient::whereHas('nurses', fn ($query) => $query->where('nurses.user_id', $user->id)),
            default => Patient::whereRaw('1 = 0'),
        };
    }

    public static function appointments(User $user)
    {
        return match ($user->role) {
            'administrator', 'receptionist' => Appointment::query(),
            'patient' => Appointment::whereHas('patient', fn ($query) => $query->where('user_id', $user->id)),
            'doctor' => Appointment::where('doctor_id', $user->doctor?->id),
            default => Appointment::whereRaw('1 = 0'),
        };
    }

    public static function clinical(User $user, Appointment $appointment, bool $released = false): bool
    {
        return match ($user->role) {
            'doctor' => $user->doctor?->id === $appointment->doctor_id
                && in_array($appointment->status, ['confirmed', 'completed']),
            'nurse' => Access::patients($user)->whereKey($appointment->patient_id)->exists(),
            'patient' => $released && $appointment->patient->user_id === $user->id,
            default => false,
        };
    }
}
