<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Doctor;
use App\Models\Nurse;
use App\Models\User;
use App\Rules\PasswordBytes;
use App\Support\Hospital;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StaffController extends Controller
{
    public function index()
    {
        return view('admin.staff', ['staff' => User::whereIn('role', ['doctor', 'nurse', 'receptionist'])->with('doctor.department', 'nurse.department')->orderBy('name')->paginate(15)]);
    }

    public function form(?User $member = null)
    {
        abort_if($member?->exists && ! in_array($member->role, ['doctor', 'nurse', 'receptionist']), 404);

        return view('admin.staff-form', ['member' => $member, 'departments' => Department::orderBy('name')->get()]);
    }

    public function save(Request $request, ?User $member = null)
    {
        $member = $member?->exists ? $member : null;
        abort_if($member && ! in_array($member->role, ['doctor', 'nurse', 'receptionist']), 404);
        $role = $member?->role ?? $request->input('role');
        $clinical = in_array($role, ['doctor', 'nurse'], true);
        $doctor = $role === 'doctor';
        $data = $request->validate([
            'role' => $member ? 'prohibited' : 'required|in:doctor,nurse,receptionist',
            'name' => 'required|string|max:150', 'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($member)],
            'password' => [$member ? 'nullable' : 'required', 'confirmed', Password::min(12), new PasswordBytes],
            'department_id' => $clinical ? 'required|exists:departments,id' : 'exclude',
            'qualifications' => $clinical ? 'required|string|max:255' : 'exclude',
            'specialization' => $doctor ? 'required|string|max:255' : 'exclude',
            'experience' => $doctor ? 'required|integer|between:0,80' : 'exclude',
            'fee' => $doctor ? ['required', 'numeric', 'min:0', 'regex:/^\d{1,8}(\.\d{1,2})?$/'] : 'exclude',
            'bio' => $doctor ? 'nullable|string|max:6000' : 'exclude',
            'image' => $doctor ? 'nullable|image|mimes:jpeg,jpg,png,webp|max:4096|dimensions:max_width=6000,max_height=6000' : 'exclude',
            'active' => 'nullable|boolean', 'published' => 'nullable|boolean',
        ]);
        $member = DB::transaction(function () use ($request, $data, $member, $role, $clinical, $doctor) {
            $identity = ['name' => $data['name'], 'email' => $data['email'], 'role' => $role, 'active' => $request->boolean('active')];
            if (! empty($data['password'])) {
                $identity['password'] = $data['password'];
            }
            if ($member) {
                $member->update($identity);
                if (! $member->active || isset($identity['password'])) {
                    DB::table('sessions')->where('user_id', $member->id)->delete();
                }
            } else {
                $member = User::create($identity);
            }
            if ($clinical) {
                $profile = collect($data)->only(['department_id', 'qualifications', 'specialization', 'experience', 'bio'])->all();
                if ($doctor) {
                    [$whole, $decimals] = array_pad(explode('.', $data['fee'], 2), 2, '');
                    $profile += ['fee_minor' => (int) $whole * 100 + (int) str_pad($decimals, 2, '0'), 'published' => $request->boolean('published')];
                    if ($request->hasFile('image')) {
                        $profile['image'] = $request->file('image')->store('branding', 'public');
                        abort_unless($profile['image'], 500);
                    }
                    $member->doctor()->updateOrCreate([], $profile);
                } else {
                    $member->nurse()->updateOrCreate([], $profile);
                }
            }
            Hospital::audit('staff.saved', $member);

            return $member;
        });

        return redirect()->route('staff.edit', $member)->with('status', 'Staff profile saved.');
    }

    public function assign(Request $request, Nurse $nurse)
    {
        $data = $request->validate(['patient_id' => 'required|exists:patients,id', 'action' => 'required|in:add,remove']);
        DB::transaction(function () use ($data, $nurse) {
            $nurse = Nurse::lockForUpdate()->findOrFail($nurse->id);
            if ($data['action'] === 'add') {
                $nurse->patients()->syncWithoutDetaching([$data['patient_id']]);
            } else {
                $nurse->patients()->detach($data['patient_id']);
            }
            Hospital::audit('nurse.assignment_'.$data['action'], $nurse);
        });

        return back()->with('status', 'Assignment updated.');
    }

    public function schedule(Request $request, Doctor $doctor)
    {
        return app(AccountController::class)->saveDoctorSchedule($request, $doctor);
    }
}
