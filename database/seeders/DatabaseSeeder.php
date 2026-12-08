<?php

namespace Database\Seeders;

use App\Models\ContentEntry;
use App\Models\Department;
use App\Models\HospitalSetting;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $images = ['General Medicine' => 'care.jpg', 'Surgery' => 'surgical-care.jpg'];
        foreach ([
            'name' => 'Hospital & Patient Care',
            'tagline' => 'Find the right care, closer to home.',
            'intro' => 'Explore hospital departments, find a doctor and manage your appointments in one secure place.',
            'booking_days' => '60',
            'cancel_hours' => '24',
        ] as $key => $value) {
            HospitalSetting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
        foreach ([
            'Cardiology' => 'Specialist assessment and follow-up for heart and circulatory health.',
            'General Medicine' => 'Medical assessment, preventive care and coordination of ongoing treatment.',
            'Pediatrics' => 'Healthcare visits and follow-up for children and adolescents.',
            'Neurology' => 'Specialist consultations for conditions affecting the brain, nerves and nervous system.',
            'Orthopedics' => 'Assessment and management of bone, joint and musculoskeletal concerns.',
            'Dermatology' => 'Consultations for skin, hair and nail conditions.',
            'Gynecology' => 'Consultations focused on reproductive and gynecologic health.',
            'Emergency Medicine' => 'Use the emergency information page for urgent care guidance.',
            'Surgery' => 'Specialist assessment for surgical consultations and follow-up.',
            'Dentistry' => 'Appointments for oral health assessment and dental care.',
        ] as $name => $description) {

            Department::firstOrCreate(['name' => $name], ['description' => $description, 'published' => true, 'image' => $images[$name] ?? null]);
        }
        foreach ([
            ['service', 'Specialist consultations', 'Browse the doctor directory by department and request an outpatient appointment.'],
            ['service', 'Follow-up visits', 'Use the appointment calendar to choose a suitable time with your clinician.'],
            ['service', 'Online patient services', 'Access visit updates, released care documents, prescriptions and billing in your portal.'],
            ['faq', 'How do I request an appointment?', 'Open the booking page, select your department, doctor and date, then sign in to submit a request.'],
            ['faq', 'How can I check my appointment status?', 'Sign in to the patient portal and open Appointments.'],
            ['faq', 'Can I cancel a visit online?', 'Eligible appointments show a cancellation action in the patient portal. Please contact the hospital if you need help.'],
        ] as [$type, $title, $body]) {
            ContentEntry::firstOrCreate(['type' => $type, 'title' => $title], ['body' => $body, 'published' => true]);
        }
    }
}
