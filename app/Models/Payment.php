<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = ['invoice_id', 'reference', 'provider', 'provider_id', 'amount_minor', 'status', 'verified_at', 'checkout_url'];

    protected $hidden = ['checkout_url'];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
