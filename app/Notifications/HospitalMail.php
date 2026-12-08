<?php

namespace App\Notifications;

use Illuminate\Contracts\Queue\ShouldQueue;

class HospitalMail extends HospitalUpdate implements ShouldQueue {}
