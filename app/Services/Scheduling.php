<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Support\Hospital;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Scheduling
{
    public function slots(Doctor $doctor, string $day): array
    {
        $now = now()->toImmutable();
        $today = $now->startOfDay();
        $date = CarbonImmutable::createFromFormat('!Y-m-d', $day, $now->getTimezone());
        $schedule = $doctor->schedules()->where('weekday', $date->dayOfWeekIso)->first();
        $horizon = (int) (Hospital::settings()['booking_days'] ?? 60);
        if (! $schedule || $date->lt($today) || $date->gt($today->addDays($horizon)) || ! $doctor->user->active) {
            return [];
        }
        $taken = $doctor->appointments()->whereBetween('reserved_at', [$date, $date->endOfDay()])
            ->pluck('reserved_at')->flip();
        $end = $date->setTimeFromTimeString($schedule->closes_at);
        $slots = [];
        for ($start = $date->setTimeFromTimeString($schedule->opens_at); $start->addMinutes(30)->lte($end); $start = $start->addMinutes(30)) {
            if ($start->gt($now) && ! $taken->has($start->toDateTimeString())) {
                $slots[] = $start->format('H:i');
            }
        }

        return $slots;
    }

    public function book(Patient $patient, Doctor $doctor, array $data, bool $staff): Appointment
    {
        return DB::transaction(function () use ($patient, $doctor, $data, $staff) {
            $doctor = Doctor::with(['user', 'department'])->lockForUpdate()->findOrFail($doctor->id);
            if ($doctor->department_id !== (int) $data['department_id'] || ! $doctor->user->active || (! $staff && (! $doctor->published || ! $doctor->department->published))) {
                throw ValidationException::withMessages(['doctor_id' => 'This doctor is unavailable for booking.']);
            }
            $start = $this->validatedSlot($doctor, $data['date'], $data['time']);
            $appointment = $doctor->appointments()->create([
                'patient_id' => $patient->id, 'department_id' => $doctor->department_id,
                'starts_at' => $start, 'reserved_at' => $start, 'status' => $staff ? 'confirmed' : 'pending',
                'reason' => $data['reason'] ?? null,
            ]);
            $this->announce($appointment, $staff ? 'Appointment booked and confirmed.' : 'Appointment request received.', 'booked');

            return $appointment;
        }, 3);
    }

    public function reschedule(Appointment $appointment, string $day, string $time): void
    {
        DB::transaction(function () use ($appointment, $day, $time) {
            $doctor = Doctor::lockForUpdate()->findOrFail($appointment->doctor_id);
            $appointment = Appointment::lockForUpdate()->findOrFail($appointment->id);
            $this->requireStatus($appointment, ['pending', 'confirmed']);
            if ($appointment->checked_in_at) {
                throw ValidationException::withMessages(['status' => 'A checked-in appointment cannot be rescheduled.']);
            }
            $start = $this->validatedSlot($doctor, $day, $time);
            $appointment->update(['starts_at' => $start, 'reserved_at' => $start]);
            $this->announce($appointment, 'Appointment rescheduled.', 'rescheduled');
        }, 3);
    }

    public function change(Appointment $appointment, string $status, string $role): void
    {
        DB::transaction(function () use ($appointment, $status, $role) {
            Doctor::lockForUpdate()->findOrFail($appointment->doctor_id);
            $appointment = Appointment::lockForUpdate()->findOrFail($appointment->id);
            $transitions = match ($role) {
                'patient' => ['cancelled' => ['pending', 'confirmed']],
                'doctor' => ['confirmed' => ['pending'], 'completed' => ['confirmed'], 'no-show' => ['confirmed']],
                default => ['confirmed' => ['pending'], 'cancelled' => ['pending', 'confirmed'],
                    'check-in' => ['confirmed'], 'no-show' => ['confirmed']],
            };
            $this->requireStatus($appointment, $transitions[$status] ?? []);
            $cancelHours = (int) (Hospital::settings()['cancel_hours'] ?? 24);
            if (($status === 'cancelled' && $role === 'patient' && $appointment->starts_at->lt(now()->addHours($cancelHours)))
                || ($status === 'cancelled' && $appointment->checked_in_at)
                || ($status === 'check-in' && (! $appointment->starts_at->isToday() || $appointment->checked_in_at))
                || ($status === 'no-show' && ($appointment->starts_at->isFuture() || $appointment->checked_in_at))
                || ($status === 'completed' && ! $appointment->canComplete())) {
                throw ValidationException::withMessages(['status' => 'This appointment does not meet the requirements for that action.']);
            }
            if ($status === 'check-in') {
                $appointment->update(['checked_in_at' => now()]);
            } else {
                $appointment->update(['status' => $status, 'reserved_at' => $status === 'cancelled' ? null : $appointment->reserved_at]);
            }
            $this->announce($appointment, 'Appointment update: '.$status.'.', $status);
        }, 3);
    }

    private function validatedSlot(Doctor $doctor, string $day, string $time): string
    {
        if (! in_array($time, $this->slots($doctor, $day), true)) {
            throw ValidationException::withMessages(['time' => 'This slot is unavailable. Choose another time.']);
        }

        return "$day $time:00";
    }

    private function requireStatus(Appointment $appointment, array $allowed): void
    {
        if (! in_array($appointment->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => 'This action is unavailable for the current appointment status.']);
        }
    }

    private function announce(Appointment $appointment, string $message, string $action): void
    {
        Hospital::audit('appointment.'.$action, $appointment);
        Hospital::notify($appointment->patient->user, $message, 'appointments');
        Hospital::notify($appointment->doctor->user, $message, 'appointments');
    }
}
