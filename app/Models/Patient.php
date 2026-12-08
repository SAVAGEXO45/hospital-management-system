<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    protected $fillable = ['user_id', 'number', 'name', 'email', 'phone', 'birth_date', 'gender', 'address', 'blood_group', 'emergency_contact', 'medical_history'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function nurses()
    {
        return $this->belongsToMany(Nurse::class);
    }

    public function nursingNotes()
    {
        return $this->hasMany(NursingNote::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }
}
