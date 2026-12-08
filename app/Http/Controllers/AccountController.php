<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Rules\PasswordBytes;
use App\Support\Hospital;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function profile(Request $request)
    {
        $user = $request->user();

        return view('portal.profile', ['account' => $user, 'doctor' => $user->doctor]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:150']);
        $user = $request->user();
        DB::transaction(function () use ($user, $data) {
            $user->update($data);
            Hospital::audit('account.updated', $user);
        });

        return back()->with('status', 'Profile saved.');
    }

    public function password(Request $request)
    {
        $data = $request->validate(['current_password' => 'required|current_password', 'password' => ['required', 'confirmed', Password::min(12), new PasswordBytes]]);
        $user = $request->user();
        DB::transaction(function () use ($user, $data, $request) {
            $user->forceFill(['password' => $data['password'], 'remember_token' => null])->save();
            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
            Hospital::audit('account.password_changed', $user);
        });
        $request->session()->regenerate();

        return back()->with('status', 'Password updated.');
    }

    public function schedule(Request $request)
    {
        return $this->saveDoctorSchedule($request, $request->user()->doctor()->firstOrFail());
    }

    public function saveDoctorSchedule(Request $request, Doctor $doctor)
    {
        $data = $request->validate(['weekday' => 'required|integer|between:1,7',
            'opens_at' => 'required|date_format:H:i', 'closes_at' => 'required|date_format:H:i|after:opens_at']);
        $doctorId = $doctor->id;
        DB::transaction(function () use ($data, $doctorId) {
            $doctor = Doctor::lockForUpdate()->findOrFail($doctorId);
            $future = $doctor->appointments()->whereNotNull('reserved_at')->where('starts_at', '>', now())->get();
            [$openHour, $openMinute] = array_map('intval', explode(':', $data['opens_at']));
            [$closeHour, $closeMinute] = array_map('intval', explode(':', $data['closes_at']));
            $open = 60 * $openHour + $openMinute;
            $close = 60 * $closeHour + $closeMinute;
            if ($close - $open < 30) {
                throw ValidationException::withMessages(['closes_at' => 'Allow at least 30 minutes.']);
            }
            $conflict = $future->contains(function (Appointment $appointment) use ($data, $open, $close) {
                $start = $appointment->starts_at;
                $minute = $start->hour * 60 + $start->minute;

                return $start->dayOfWeekIso === (int) $data['weekday']
                    && ($minute < $open || $minute + 30 > $close || ($minute - $open) % 30 !== 0);
            });
            if ($conflict) {
                throw ValidationException::withMessages(['opens_at' => 'Reschedule affected bookings before changing this availability.']);
            }
            $schedule = $doctor->schedules()->updateOrCreate(['weekday' => $data['weekday']],
                ['opens_at' => $data['opens_at'], 'closes_at' => $data['closes_at']]);
            Hospital::audit('schedule.updated', $schedule);
        }, 3);

        return back()->with('status', 'Availability updated.');
    }

    public function notifications(Request $request)
    {
        return view('portal.notifications', ['notifications' => $request->user()->notifications()->paginate(20)]);
    }

    public function readNotifications(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'Notifications marked as read.');
    }
}
