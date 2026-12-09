<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ContactMessage;
use App\Models\Department;
use App\Models\Invoice;
use App\Models\NursingNote;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\User;
use App\Services\Access;
use App\Support\Hospital;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        return redirect()->route('dashboard.'.$request->user()->role);
    }

    public function show(Request $request)
    {
        $user = $request->user();
        $role = $user->role;
        $appointments = Access::appointments($user);
        $patients = Access::patients($user);
        $today = today()->toImmutable();
        $activity = $registrations = [];
        $revenue = collect();
        $stats = match ($role) {
            'administrator' => [
                'Patients' => Patient::count(), 'Doctors' => User::where('role', 'doctor')->count(),
                'Nurses' => User::where('role', 'nurse')->count(), 'Receptionists' => User::where('role', 'receptionist')->count(),
                'Appointments' => (clone $appointments)->count(), 'Departments' => Department::count(),
                'Verified revenue' => Hospital::money((int) Payment::where('status', 'verified')->sum('amount_minor')),
                'Outstanding balance' => Hospital::money((int) Invoice::selectRaw('COALESCE(SUM(total_minor - paid_minor), 0) AS balance')
                    ->whereColumn('total_minor', '>', 'paid_minor')->value('balance')),
            ],
            'doctor', 'receptionist' => ['Patients' => $patients->count(), 'Appointments today' => (clone $appointments)->whereDate('starts_at', $today)->count(),
                'Upcoming appointments' => (clone $appointments)->where('starts_at', '>=', now())->whereIn('status', ['pending', 'confirmed'])->count()],
            'nurse' => ['Assigned patients' => $patients->count(), 'My care notes' => $user->nurse ? NursingNote::where('nurse_id', $user->nurse->id)->count() : 0],
            'patient' => ['Upcoming' => (clone $appointments)->where('starts_at', '>=', now())->whereIn('status', ['pending', 'confirmed'])->count(),
                'Appointments' => (clone $appointments)->count(), 'Open invoices' => $user->patient?->invoices()->where('status', '!=', 'paid')->count() ?? 0],
        };
        $summary = (clone $appointments)->selectRaw('status, count(*) AS total')->groupBy('status')->pluck('total', 'status');
        if ($role === 'administrator') {
            $activity = ActivityLog::with('user')->latest()->limit(8)->get();

            $registrations = Patient::latest()->limit(6)->get();
            $revenue = Payment::where('status', 'verified')->whereBetween('verified_at', [$today->subDays(6), $today->endOfDay()])
                ->selectRaw('DATE(verified_at) AS payment_date, SUM(amount_minor) AS total')
                ->groupByRaw('DATE(verified_at)')->pluck('total', 'payment_date');
            $revenue = collect(range(6, 0))->mapWithKeys(function (int $offset) use ($revenue, $today) {
                $day = $today->subDays($offset);

                return [$day->format('D, j M') => (int) ($revenue[$day->toDateString()] ?? 0)];
            });
        }
        $upcoming = $appointments->with('patient', 'doctor.user')->where('starts_at', '>=', now())
            ->whereIn('status', ['pending', 'confirmed'])->orderBy('starts_at')->limit(8)->get();

        return view('portal.dashboard', compact('role', 'stats', 'summary', 'activity', 'registrations', 'upcoming', 'revenue'));
    }

    public function inbox()
    {
        return view('admin.inbox', ['messages' => ContactMessage::latest()->paginate(20)]);
    }
}
