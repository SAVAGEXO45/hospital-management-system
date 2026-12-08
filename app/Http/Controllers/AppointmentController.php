<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\Doctor;
use App\Services\Access;
use App\Services\Scheduling;
use App\Support\Hospital;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function form(Request $request, bool $staff = false)
    {
        $departments = Department::query()->when(! $staff, fn ($query) => $query->where('published', true))->orderBy('name')->get();
        $doctors = Doctor::with(['user', 'department'])->whereHas('user', fn ($query) => $query->where('active', true))
            ->when(! $staff, fn ($query) => $query->where('published', true)->whereHas('department', fn ($department) => $department->where('published', true)))->get();
        $patient = null;
        if ($staff && $request->filled('patient_id')) {
            $patient = Access::patients($request->user())->findOrFail($request->integer('patient_id'));
        }

        return view('booking', compact('doctors', 'departments', 'staff', 'patient') + ['settings' => Hospital::settings()]);
    }

    public function staffForm(Request $request)
    {
        return $this->form($request, true);
    }

    public function slots(Request $request, Doctor $doctor, Scheduling $scheduling)
    {
        $data = $request->validate(['date' => 'required|date_format:Y-m-d']);
        $staff = $request->user()?->active && in_array($request->user()->role, ['administrator', 'receptionist'], true);
        abort_unless($staff || ($doctor->published && $doctor->department->published), 404);

        return response()->json($scheduling->slots($doctor, $data['date']));
    }

    public function index(Request $request)
    {
        $data = $request->validate(['status' => 'nullable|in:pending,confirmed,completed,cancelled,no-show',
            'q' => 'nullable|string|max:150', 'date' => 'nullable|date_format:Y-m-d']);
        $query = Access::appointments($request->user())->with('doctor.user', 'patient', 'department');
        $query->when($data['status'] ?? null, fn ($q, $value) => $q->where('status', $value))
            ->when($data['date'] ?? null, fn ($q, $value) => $q->whereDate('starts_at', $value))
            ->when($data['q'] ?? null, fn ($q, $value) => $q->whereHas('patient', fn ($patient) => $patient->whereLike('name', "%$value%")->orWhere('number', $value)));

        return view('portal.appointments', ['appointments' => $query->latest('starts_at')->paginate(15)->withQueryString()]);
    }

    public function store(Request $request, Scheduling $scheduling)
    {
        $staff = $request->user()->role !== 'patient';
        $data = $request->validate($this->slotRules() + [
            'department_id' => 'required|integer',
            'doctor_id' => 'required|integer', 'patient_id' => $staff ? 'required|integer' : 'prohibited',
            'reason' => 'nullable|string|max:2000',
        ]);
        $patient = $staff ? Access::patients($request->user())->findOrFail($data['patient_id']) : $request->user()->patient()->firstOrFail();
        $doctor = Doctor::where('department_id', $data['department_id'])->findOrFail($data['doctor_id']);
        $appointment = $scheduling->book($patient, $doctor, $data, $staff);

        return redirect()->route('appointments.show', $appointment)->with('status', $staff ? 'Appointment confirmed.' : 'Appointment request received.');
    }

    public function show(Request $request, Appointment $appointment)
    {
        $appointment = Access::appointments($request->user())->with('doctor.user', 'patient', 'department')->findOrFail($appointment->id);
        $clinical = Access::clinical($request->user(), $appointment);
        if ($clinical) {
            Hospital::audit('appointment.viewed', $appointment);
        }

        return view('portal.appointment', compact('appointment', 'clinical'));
    }

    public function status(Request $request, Appointment $appointment, Scheduling $scheduling)
    {
        $appointment = Access::appointments($request->user())->findOrFail($appointment->id);
        $data = $request->validate(['status' => 'required|in:confirmed,completed,cancelled,check-in,no-show']);
        $scheduling->change($appointment, $data['status'], $request->user()->role);

        return back()->with('status', 'Appointment updated.');
    }

    public function reschedule(Request $request, Appointment $appointment, Scheduling $scheduling)
    {
        $data = $request->validate($this->slotRules());
        $scheduling->reschedule($appointment, $data['date'], $data['time']);

        return back()->with('status', 'Appointment rescheduled.');
    }

    private function slotRules(): array
    {
        return ['date' => 'required|date_format:Y-m-d', 'time' => 'required|date_format:H:i'];
    }
}
