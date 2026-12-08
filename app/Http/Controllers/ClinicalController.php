<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Prescription;
use App\Services\Access;
use App\Support\Hospital;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ClinicalController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $appointments = $user->role === 'nurse'
            ? Appointment::whereIn('patient_id', Access::patients($user)->select('id'))
            : Access::appointments($user);
        if ($user->role === 'doctor') {
            $appointments->whereIn('status', ['confirmed', 'completed']);
        }
        $records = MedicalRecord::with('appointment.patient', 'appointment.doctor.user')->whereIn('appointment_id', (clone $appointments)->select('id'))
            ->when($user->role === 'patient', fn ($query) => $query->where('patient_visible', true))->latest()->paginate(12, pageName: 'records');
        $prescriptions = Prescription::with('appointment.patient', 'appointment.doctor.user')->whereIn('appointment_id', $appointments->select('id'))
            ->latest()->paginate(12, pageName: 'prescriptions');

        return view('portal.clinical', compact('records', 'prescriptions'));
    }

    public function save(Request $request, Appointment $appointment)
    {
        abort_unless(Access::clinical($request->user(), $appointment), 404);
        $data = $request->validate([
            'symptoms' => 'required|string|max:10000', 'diagnosis' => 'required|string|max:10000',
            'treatment' => 'required|string|max:10000', 'notes' => 'nullable|string|max:10000',
            'patient_visible' => 'nullable|boolean', 'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:8192',
        ]);
        $data['patient_visible'] = $request->boolean('patient_visible');
        $file = $request->file('attachment');
        unset($data['attachment']);
        if ($file) {
            $data['attachment'] = $file->store('clinical', 'local');
            abort_unless($data['attachment'], 500);
        }
        try {
            $previous = DB::transaction(function () use ($request, $appointment, $data, $file) {
                $appointment = Appointment::lockForUpdate()->findOrFail($appointment->id);
                abort_unless(Access::clinical($request->user(), $appointment), 404);
                $previous = $appointment->medicalRecord?->attachment;
                $record = $appointment->medicalRecord()->updateOrCreate([], $data);
                Hospital::audit('clinical.saved', $record);

                return $file ? $previous : null;
            });
        } catch (Throwable $exception) {
            if ($file) {
                Storage::disk('local')->delete($data['attachment']);
            }
            throw $exception;
        }
        if ($previous) {
            Storage::disk('local')->delete($previous);
        }

        return back()->with('status', 'Consultation saved.');
    }

    public function record(Request $request, MedicalRecord $record, bool $download = false)
    {
        abort_unless(Access::clinical($request->user(), $record->appointment, $record->patient_visible), 404);
        if ($download) {
            abort_if(! $record->attachment || $request->user()->role === 'patient', 404);
            Hospital::audit('clinical.attachment_downloaded', $record);

            return Storage::disk('local')->download($record->attachment, 'consultation-attachment.'.pathinfo($record->attachment, PATHINFO_EXTENSION));
        }
        Hospital::audit('clinical.viewed', $record);

        return view('portal.record', compact('record'));
    }

    public function attachment(Request $request, MedicalRecord $record)
    {
        return $this->record($request, $record, true);
    }

    public function prescribe(Request $request, Appointment $appointment)
    {
        abort_unless(Access::clinical($request->user(), $appointment), 404);
        $data = $request->validate([
            'instructions' => 'nullable|string|max:5000', 'items' => 'required|array|min:1|max:20',
            'items.*' => 'array:medication,dosage,frequency,duration', 'items.*.*' => 'required|string|max:200',
            'items.*.medication' => 'required|string|max:200', 'items.*.dosage' => 'required|string|max:200',
            'items.*.frequency' => 'required|string|max:200', 'items.*.duration' => 'required|string|max:200',
        ]);
        $prescription = DB::transaction(function () use ($request, $appointment, $data) {
            $appointment = Appointment::lockForUpdate()->findOrFail($appointment->id);
            abort_unless(Access::clinical($request->user(), $appointment), 404);
            $prescription = $appointment->prescriptions()->create(['instructions' => $data['instructions'] ?? null]);
            $prescription->items()->createMany($data['items']);
            Hospital::audit('prescription.created', $prescription);
            Hospital::notify($appointment->patient->user, 'A new prescription is available.', 'clinical');

            return $prescription;
        });

        return redirect()->route('prescriptions.show', $prescription)->with('status', 'Prescription created.');
    }

    public function prescription(Request $request, Prescription $prescription)
    {
        abort_unless(Access::clinical($request->user(), $prescription->appointment, true), 404);
        Hospital::audit('prescription.viewed', $prescription);

        return view('portal.prescription', compact('prescription'));
    }

    public function nursing(Request $request, Patient $patient)
    {
        $data = $request->validate(['vitals' => 'required|string|max:255', 'notes' => 'required|string|max:10000']);
        DB::transaction(function () use ($request, $patient, $data) {
            $nurse = $request->user()->nurse()->lockForUpdate()->firstOrFail();
            $patient = Access::patients($request->user())->findOrFail($patient->id);
            $note = $patient->nursingNotes()->create($data + ['nurse_id' => $nurse->id]);
            Hospital::audit('nursing_note.created', $note);
        });

        return back()->with('status', 'Care note saved.');
    }

    public function history(Request $request, Patient $patient)
    {
        $patient = Access::patients($request->user())->findOrFail($patient->id);
        $data = $request->validate(['medical_history' => 'nullable|string|max:10000']);
        DB::transaction(function () use ($patient, $data) {
            $patient->update($data);
            Hospital::audit('patient.history_updated', $patient);
        });

        return back()->with('status', 'Medical history updated.');
    }
}
