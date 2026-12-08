<?php

namespace App\Http\Controllers;

use App\Http\Requests\PatientDetails;
use App\Models\Patient;
use App\Models\User;
use App\Rules\PasswordBytes;
use App\Services\Access;
use App\Support\Hospital;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['q' => 'nullable|string|max:150', 'gender' => 'nullable|string|max:30']);
        $patients = Access::patients($request->user())
            ->when($data['q'] ?? null, fn ($query, $term) => $query->where(fn ($query) => $query->whereLike('name', "%$term%")->orWhere('number', $term)))
            ->when($data['gender'] ?? null, fn ($query, $gender) => $query->where('gender', $gender))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('portal.patients', compact('patients'));
    }

    public function store(PatientDetails $request)
    {
        $patient = DB::transaction(function () use ($request) {
            $patient = Patient::create($request->validated() + ['number' => 'PT-'.Str::upper(Str::random(16))]);
            Hospital::audit('patient.created', $patient);

            return $patient;
        });

        return redirect()->route('patients.show', $patient)->with('status', 'Patient registered.');
    }

    public function show(Request $request, Patient $patient)
    {
        $patient = Access::patients($request->user())->findOrFail($patient->id);
        Hospital::audit('patient.viewed', $patient);
        $role = $request->user()->role;
        $clinical = in_array($role, ['nurse', 'doctor']);
        $notes = $clinical ? $patient->nursingNotes()->with('nurse.user')->latest()->paginate(10, pageName: 'notes') : null;
        $appointments = Access::appointments($request->user())->where('patient_id', $patient->id)->with('doctor.user')->latest('starts_at')->paginate(8);

        return view('portal.patient', compact('patient', 'clinical', 'notes', 'appointments'));
    }

    public function update(PatientDetails $request, Patient $patient)
    {
        $user = $request->user();
        $patient = Access::patients($user)->findOrFail($patient->id);
        $data = $request->validated();
        if ($user->role === 'patient') {
            $data = array_intersect_key($data, array_flip(['phone', 'address', 'emergency_contact']));
        } elseif ($user->role === 'receptionist') {
            unset($data['blood_group']);
        }
        DB::transaction(function () use ($patient, $data) {
            $patient->update($data);
            Hospital::audit('patient.updated', $patient);
        });

        return back()->with('status', 'Patient information updated.');
    }

    public function link(Request $request, Patient $patient)
    {
        $data = $request->validate(['email' => 'required|email|max:190|unique:users,email',
            'password' => ['required', 'confirmed', Password::min(12), new PasswordBytes]]);
        DB::transaction(function () use ($data, $patient) {
            $patient = Patient::lockForUpdate()->findOrFail($patient->id);
            abort_if($patient->user_id, 409);
            $user = User::create($data + ['name' => $patient->name, 'role' => 'patient']);
            $patient->update(['user_id' => $user->id, 'email' => $user->email]);
            Hospital::audit('patient.account_created', $patient);
        });

        return back()->with('status', 'Portal account linked.');
    }
}
