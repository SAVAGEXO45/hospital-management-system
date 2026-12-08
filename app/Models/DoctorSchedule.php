<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoctorSchedule extends Model
{
    protected $fillable = ['doctor_id', 'weekday', 'opens_at', 'closes_at'];

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }
}
