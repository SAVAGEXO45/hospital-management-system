<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    public function canComplete(): bool
    {
        return $this->status === 'confirmed'
            && ($this->checked_in_at !== null || ! $this->starts_at->isFuture())
            && $this->medicalRecord !== null;
    }

    protected $fillable = ['doctor_id', 'department_id', 'patient_id', 'starts_at', 'reserved_at', 'status', 'reason', 'checked_in_at'];

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function medicalRecord()
    {
        return $this->hasOne(MedicalRecord::class);
    }

    public function prescriptions()
    {
        return $this->hasMany(Prescription::class);
    }

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'checked_in_at' => 'datetime'];
    }
}
