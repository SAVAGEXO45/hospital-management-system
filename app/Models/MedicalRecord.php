<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicalRecord extends Model
{
    protected $fillable = ['appointment_id', 'symptoms', 'diagnosis', 'treatment', 'notes', 'patient_visible', 'attachment'];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    protected function casts(): array
    {
        return ['patient_visible' => 'boolean'];
    }
}
