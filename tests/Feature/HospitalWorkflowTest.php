<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Department;
use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\MedicalRecord;
use App\Models\Nurse;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HospitalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(now()->setDate(2026, 12, 7)->setTime(8, 0));
    }

    public function test_patient_registration_login_and_logout(): void
    {
        $details = $this->demographics() + [
            'password' => 'local-test-password',
            'password_confirmation' => 'local-test-password',
            'role' => 'administrator',
        ];
        $this->from(route('register'))->post(route('register.store'), $details)
            ->assertRedirect(route('register'))->assertSessionHasErrors('terms_accepted');
        $this->withViewErrors(['terms_accepted' => 'Consent is required.'])
            ->view('auth.register')->assertSee('aria-describedby="terms-error"', false);
        $details['terms_accepted'] = '1';
        $this->post(route('register.store'), array_replace($details, ['password_confirmation' => 'different-test-password']))
            ->assertSessionHasErrors('password_confirmation');
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('patients', 0);

        $this->post(route('register.store'), $details)->assertRedirect(route('dashboard'))->assertSessionHasNoErrors();
        $user = User::where('email', $details['email'])->firstOrFail();
        $this->assertTrue(Hash::check('local-test-password', $user->password));
        $this->assertSame('patient', $user->role);
        $this->assertStringStartsWith('PT-', $user->patient->number);
        $this->assertSame($user->id, $user->patient->user_id);
        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'local-test-password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_password_reset_issues_a_token_and_replaces_the_password(): void
    {
        config(['mail.default' => 'smtp']);
        Notification::fake();
        $user = User::factory()->create(['email' => 'reset@example.test']);
        $this->post(route('password.email'), ['email' => $user->email])->assertRedirect();
        $notice = Notification::sent($user, ResetPassword::class)->sole();
        $this->get(route('password.reset', [$notice->token, 'email' => $user->email]))->assertOk();
        $this->post(route('password.store'), ['token' => $notice->token, 'email' => $user->email,
            'password' => 'updated-test-password', 'password_confirmation' => 'updated-test-password'])
            ->assertRedirect(route('login'))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('updated-test-password', $user->fresh()->password));
    }

    public function test_all_portals_have_separate_role_boundaries(): void
    {
        $roles = ['administrator', 'doctor', 'nurse', 'receptionist', 'patient'];
        foreach ($roles as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('dashboard.'.$role));
            foreach ($roles as $other) {
                $this->get(route('dashboard.'.$other))->assertStatus($other === $role ? 200 : 403);
            }
        }
        $inactive = User::factory()->create(['role' => 'doctor', 'active' => false]);
        $this->actingAs($inactive)->get(route('dashboard.doctor'))->assertForbidden();
    }

    public function test_reception_can_register_and_update_patients_without_access_to_clinical_fields(): void
    {
        $user = User::factory()->create(['role' => 'receptionist']);
        $this->actingAs($user)->get(route('patients.create'))->assertOk();
        $this->post(route('patients.store'), $this->demographics())->assertRedirect();
        $patient = Patient::firstOrFail();
        $this->get(route('patients.index', ['q' => $patient->number]))->assertOk()->assertSee($patient->number);
        $this->get(route('patients.show', $patient))->assertOk();
        $this->patch(route('patients.update', $patient), array_replace($this->demographics(), ['phone' => '08010000000', 'medical_history' => 'forged']))->assertRedirect();
        $this->assertSame('08010000000', $patient->fresh()->phone);
        $this->assertNull($patient->fresh()->medical_history);
        $this->actingAs(User::factory()->create(['role' => 'patient']))->get(route('patients.show', $patient))->assertNotFound();
    }

    public function test_administrator_creates_staff_departments_and_manages_availability(): void
    {
        $admin = User::factory()->create(['role' => 'administrator']);
        $this->actingAs($admin)->get(route('departments.index'))->assertOk();
        $this->post(route('departments.save'), ['name' => 'Cardiology', 'description' => 'Outpatient clinic', 'published' => 1])->assertRedirect();
        $department = Department::firstOrFail();
        $this->post(route('departments.save', $department), ['name' => 'Cardiac care', 'description' => 'Outpatient cardiology', 'published' => 1])->assertRedirect();
        $this->assertSame('Cardiac care', $department->fresh()->name);
        $this->get(route('staff.create'))->assertOk();
        $this->post(route('staff.save'), [
            'role' => 'doctor', 'name' => 'Test Doctor', 'email' => 'doctor@example.test', 'password' => 'local-test-password',
            'password_confirmation' => 'local-test-password', 'active' => 1, 'department_id' => $department->id,
            'specialization' => 'Cardiology', 'qualifications' => 'Test qualification', 'experience' => 12,
            'fee' => '12500.25', 'published' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $doctor = Doctor::firstOrFail();
        $this->assertSame(1250025, $doctor->fee_minor);
        $this->get(route('staff.edit', $doctor->user))->assertOk();
        $this->post(route('staff.schedule', $doctor), ['weekday' => 1, 'opens_at' => '09:00', 'closes_at' => '15:00'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('doctor_schedules', ['doctor_id' => $doctor->id, 'weekday' => 1]);
        $this->get(route('site.doctor', $doctor))->assertOk()->assertSee('Test Doctor');
        $this->delete(route('departments.delete', $department))->assertSessionHasErrors('department');
        $unused = Department::create(['name' => 'Unused', 'description' => 'No references']);
        $this->delete(route('departments.delete', $unused))->assertRedirect();
        $this->assertModelMissing($unused);
        $this->get(route('settings'))->assertOk();
        $this->get(route('content.index'))->assertOk();
        $this->get(route('reports'))->assertOk();
        $this->get(route('reports', ['format' => 'csv']))->assertDownload('appointments.csv');
    }

    public function test_booking_reserves_slots_and_cancellation_reopens_the_time(): void
    {
        $doctor = $this->doctor();
        $patient = $this->patient();
        $second = $this->patient();
        $data = ['department_id' => $doctor->department_id, 'doctor_id' => $doctor->id, 'date' => '2026-12-14', 'time' => '10:00', 'reason' => 'Appointment test'];
        $this->getJson(route('slots', ['doctor' => $doctor, 'date' => $data['date']]))->assertOk()->assertJsonFragment(['10:00']);
        $this->actingAs($patient->user)->get(route('booking'))->assertOk();
        $this->post(route('appointments.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $appointment = Appointment::firstOrFail();
        $this->assertSame('pending', $appointment->status);
        $this->assertSame(1, $patient->user->unreadNotifications()->count());
        $this->assertSame(1, $doctor->user->unreadNotifications()->count());
        $this->get(route('appointments.show', $appointment))->assertOk();
        $this->actingAs($second->user)->postJson(route('appointments.store'), $data)->assertUnprocessable()->assertJsonValidationErrors('time');
        $this->get(route('appointments.show', $appointment))->assertNotFound();
        $this->actingAs($patient->user)->patch(route('appointments.status', $appointment), ['status' => 'cancelled'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNull($appointment->fresh()->reserved_at);
        $this->actingAs($second->user)->post(route('appointments.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('appointments', 2);
    }

    public function test_reception_can_confirm_and_reschedule_a_pending_booking(): void
    {
        $doctor = $this->doctor();
        $patient = $this->patient();
        $data = ['department_id' => $doctor->department_id, 'doctor_id' => $doctor->id, 'date' => '2026-12-14', 'time' => '09:30'];
        $chosen = ['booking' => 1, 'department' => $doctor->department_id, 'doctor' => $doctor->id,
            'date' => $data['date'], 'time' => $data['time']];
        $this->get(route('login', $chosen))->assertOk()->assertSessionHas('url.intended', route('booking', array_diff_key($chosen, ['booking' => 1])));
        $this->actingAs($patient->user)->post(route('appointments.store'), $data)->assertRedirect();
        $appointment = Appointment::firstOrFail();
        $this->actingAs(User::factory()->create(['role' => 'receptionist']))
            ->patch(route('appointments.status', $appointment), ['status' => 'confirmed'])->assertSessionHasNoErrors();
        $this->patch(route('appointments.reschedule', $appointment), ['date' => $data['date'], 'time' => '10:30'])->assertSessionHasNoErrors();
        $this->assertSame('confirmed', $appointment->fresh()->status);
        $this->assertSame('10:30', $appointment->fresh()->starts_at->format('H:i'));
        $this->getJson(route('slots', ['doctor' => $doctor, 'date' => $data['date']]))
            ->assertJsonFragment(['09:30'])->assertJsonMissing(['10:30']);
        $this->assertSame(3, $patient->user->unreadNotifications()->count());
    }

    public function test_clinical_release_attachments_and_prescriptions_are_scoped(): void
    {
        Storage::fake('local');
        $doctor = $this->doctor();
        $patient = $this->patient();
        $unrelated = $this->patient();
        $appointment = $this->appointment($doctor, $patient);
        $this->actingAs($doctor->user)->get(route('appointments.show', $appointment))->assertOk();
        $data = ['symptoms' => 'Sample symptom', 'diagnosis' => 'Test diagnosis', 'treatment' => 'Test treatment',
            'notes' => 'Private research note', 'attachment' => UploadedFile::fake()->image('test.png')];
        $this->put(route('records.save', $appointment), $data)->assertRedirect()->assertSessionHasNoErrors();
        $record = MedicalRecord::firstOrFail();
        Storage::disk('local')->assertExists($record->attachment);
        $this->get(route('records.attachment', $record))->assertOk();
        $this->actingAs($patient->user)->get(route('records.show', $record))->assertNotFound();
        $this->actingAs($doctor->user)->put(route('records.save', $appointment), array_replace($data, ['attachment' => null, 'patient_visible' => 1]))->assertSessionHasNoErrors();
        $this->post(route('prescriptions.store', $appointment), [
            'items' => [['medication' => 'Test item', 'dosage' => 'Test dose', 'frequency' => 'Test frequency', 'duration' => 'Test duration']],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $prescription = Prescription::firstOrFail();
        $this->actingAs($patient->user)->get(route('records.show', $record))->assertOk()->assertSee('Test diagnosis')->assertDontSee('Private research note');
        $this->get(route('records.attachment', $record))->assertNotFound();
        $this->get(route('prescriptions.show', $prescription))->assertOk()->assertSee('Test item');
        $this->actingAs($unrelated->user)->get(route('records.show', $record))->assertNotFound();
        $this->get(route('prescriptions.show', $prescription))->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'receptionist']))->get(route('records.show', $record))->assertForbidden();
        $this->assertDatabaseHas('activity_logs', ['action' => 'clinical.viewed', 'subject_id' => $record->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'prescription.created', 'subject_id' => $prescription->id]);
    }

    public function test_nurses_can_record_care_only_for_assigned_patients(): void
    {
        $nurse = Nurse::create(['user_id' => User::factory()->create(['role' => 'nurse'])->id,
            'department_id' => $this->doctor()->department_id, 'qualifications' => 'Test credential']);
        $assigned = $this->patient();
        $unassigned = $this->patient();
        $nurse->patients()->attach($assigned);
        $this->actingAs($nurse->user)->get(route('patients.show', $assigned))->assertOk();
        $this->post(route('nursing.store', $assigned), ['vitals' => 'Test vitals', 'notes' => 'Test note'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('nursing.store', $unassigned), ['vitals' => 'Test vitals', 'notes' => 'Test note'])->assertNotFound();
        $this->assertDatabaseCount('nursing_notes', 1);
    }

    public function test_hospital_dates_follow_lagos_at_midnight_and_expired_slots_are_hidden(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-06 23:15:00', 'UTC'));
        $doctor = $this->doctor();
        $doctor->schedules()->update(['opens_at' => '00:00', 'closes_at' => '01:00']);

        $this->get(route('booking'))->assertOk()
            ->assertSee('data-hospital-clock="Africa/Lagos"', false)
            ->assertSee('datetime="2026-12-07T00:15:00+01:00"', false)
            ->assertSee('min="2026-12-07" max="2027-02-05"', false);
        $this->getJson(route('slots', ['doctor' => $doctor, 'date' => '2026-12-07']))
            ->assertExactJson(['00:30']);
        $this->getJson(route('slots', ['doctor' => $doctor, 'date' => '2026-12-06']))
            ->assertExactJson([]);

        $appointment = $this->appointment($doctor, $this->patient());
        $this->actingAs(User::factory()->create(['role' => 'administrator']))
            ->get(route('appointments.show', $appointment))->assertOk()
            ->assertSee('datetime="2026-12-07T07:00:00+01:00"', false)
            ->assertSee('min="2026-12-07" max="2027-02-05"', false);
        $this->get(route('reports', ['report' => 'registrations', 'from' => '2026-12-07', 'to' => '2026-12-07']))
            ->assertOk()->assertViewHas('rows', fn ($rows) => $rows->all() === [['2026-12-07', 1]]);
        $this->getJson(route('reports', ['from' => '2026-12-08', 'to' => '2026-12-07']))
            ->assertUnprocessable()->assertJsonValidationErrors('to');
    }

    public function test_invoice_creation_offline_receipts_and_payment_verification(): void
    {
        config(['hospital.paystack_key' => 'sk_test_fixture']);
        Http::preventStrayRequests();
        $patient = $this->patient();
        $admin = User::factory()->create(['role' => 'administrator']);
        $this->actingAs($admin)->get(route('invoices.create', ['patient_id' => $patient->id]))->assertOk();
        $this->post(route('invoices.store'), ['patient_id' => $patient->id, 'due_date' => '2026-12-15',
            'items' => [['description' => 'Consultation', 'quantity' => 2, 'unit' => '1250.25']]])
            ->assertRedirect()->assertSessionHasNoErrors();
        $invoice = Invoice::firstOrFail();
        $this->assertSame(250050, $invoice->total_minor);
        $this->get(route('invoices.show', $invoice))->assertOk();
        $this->post(route('payments.offline', $invoice), ['amount' => '500.00', 'reference' => 'CASH-ONE', 'provider' => 'cash'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(50000, $invoice->fresh()->paid_minor);
        $this->get(route('payments.receipt', Payment::firstOrFail()))->assertOk()
            ->assertSee('datetime="2026-12-07T08:00:00+01:00"', false);
        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/test-token']]),
            'api.paystack.co/transaction/verify/*' => function ($request) {
                $payment = Payment::where('provider', 'paystack')->firstOrFail();

                return Http::response(['status' => true, 'data' => ['status' => 'success', 'reference' => $payment->reference,
                    'amount' => $payment->amount_minor, 'currency' => 'NGN', 'id' => 18454]]);
            },
        ]);
        $this->actingAs($patient->user)->post(route('paystack.checkout', $invoice))->assertRedirect('https://checkout.paystack.com/test-token');

        $payment = Payment::where('provider', 'paystack')->firstOrFail();
        $this->post(route('paystack.checkout', $invoice))->assertRedirect('https://checkout.paystack.com/test-token');
        $this->assertDatabaseCount('payments', 2);
        $this->assertEquals('pending', $payment->status);
        $this->assertSame(50000, $invoice->fresh()->paid_minor);
        $this->actingAs($this->patient()->user)->get(route('invoices.show', $invoice))->assertNotFound();
        $this->get(route('paystack.callback', ['reference' => $payment->reference]))->assertNotFound();
        $this->actingAs($patient->user)->get(route('paystack.callback', ['reference' => $payment->reference]))->assertRedirect(route('invoices.show', $invoice));
        $this->get(route('paystack.callback', ['reference' => $payment->reference]))->assertRedirect(route('invoices.show', $invoice));
        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertSame(250050, $invoice->fresh()->paid_minor);
        Http::assertSentCount(2);
        $this->get(route('billing'))->assertOk()->assertSee($invoice->number);
        $this->get(route('notifications'))->assertOk()->assertSee('Your online payment was verified.');
    }

    public function test_webhook_requires_a_valid_signature_and_exact_payment_values(): void
    {
        config(['hospital.paystack_key' => 'sk_test_fixture', 'hospital.paystack_webhook_secret' => 'whsec_test_fixture',
            'hospital.paystack_webhook_key_id' => 'whk_test']);
        $invoice = $this->patient()->invoices()->create(['number' => 'INV-HOOK', 'total_minor' => 10000, 'due_date' => '2026-12-16']);
        $payment = $invoice->payments()->create(['provider' => 'paystack', 'reference' => 'HMS-HOOK', 'amount_minor' => 10000, 'status' => 'pending']);
        $body = json_encode(['event' => 'charge.success', 'data' => ['reference' => $payment->reference]]);
        $this->call('POST', route('paystack.webhook'), server: ['CONTENT_TYPE' => 'application/json'], content: $body)->assertUnauthorized();
        Http::fake(['api.paystack.co/transaction/verify/*' => Http::sequence()
            ->push(['status' => true, 'data' => ['status' => 'success', 'amount' => 9999, 'currency' => 'NGN', 'reference' => 'HMS-HOOK', 'id' => 44]])
            ->push(['status' => true, 'data' => ['status' => 'success', 'amount' => 10000, 'currency' => 'NGN', 'reference' => 'HMS-HOOK', 'id' => 44]])]);
        $stamp = time();
        $signature = 't='.$stamp.',v1=whk_test:'.hash_hmac('sha512', $stamp.'.'.$body, 'whsec_test_fixture');
        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_PAYSTACK_SIGNATURE' => $signature];
        $this->call('POST', route('paystack.webhook'), server: $headers, content: $body)->assertServiceUnavailable();
        $this->assertSame('pending', $payment->fresh()->status);
        $this->call('POST', route('paystack.webhook'), server: $headers, content: $body)->assertOk();
        $this->assertSame('verified', $payment->fresh()->status);
        $this->assertSame(10000, $invoice->fresh()->paid_minor);
    }

    public function test_published_department_images_are_served_via_the_public_media_route(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'administrator']);
        $this->actingAs($admin)->post(route('departments.save'), [
            'name' => 'Imaging', 'description' => 'Imaging department', 'published' => 1,
            'image' => UploadedFile::fake()->image('department.png'),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $department = Department::where('name', 'Imaging')->firstOrFail();
        Storage::disk('public')->assertExists($department->image);
        $url = route('media', basename($department->image));
        $this->get(route('site.departments'))->assertOk()->assertSee($url);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_public_pages_and_contact_are_served(): void
    {
        $this->seed();
        $this->get(route('home'))->assertOk()->assertSee('Explore our departments');
        foreach (['about', 'departments', 'doctors', 'services', 'contact', 'faq', 'privacy', 'terms', 'emergency'] as $page) {
            $this->get(route('site.'.$page))->assertOk();
        }
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();
        $this->post(route('contact.send'), ['name' => 'Example Visitor', 'email' => 'visitor@example.test', 'message' => 'General enquiry.'])->assertRedirect();
        $this->assertDatabaseCount('contact_messages', 1);
    }

    private function demographics(): array
    {
        return ['name' => 'Example Patient', 'email' => 'patient@example.test', 'phone' => '08000000000',
            'birth_date' => '1990-01-02', 'gender' => 'Female', 'address' => 'Example address'];
    }

    private function patient(): Patient
    {
        $user = User::factory()->create(['role' => 'patient']);

        return $user->patient()->create(array_replace($this->demographics(), ['name' => $user->name, 'email' => $user->email,
            'number' => 'PT-TEST-'.$user->id]));
    }

    private function doctor(): Doctor
    {
        $user = User::factory()->create(['role' => 'doctor']);
        $department = Department::firstOrCreate(['name' => 'General'], ['description' => 'Test department']);
        $doctor = $user->doctor()->create(['department_id' => $department->id, 'specialization' => 'Test care',
            'qualifications' => 'Test certificate', 'experience' => 7, 'fee_minor' => 10000, 'published' => true]);
        $doctor->schedules()->create(['weekday' => 1, 'opens_at' => '09:00', 'closes_at' => '13:00']);

        return $doctor;
    }

    private function appointment(Doctor $doctor, Patient $patient): Appointment
    {
        return $doctor->appointments()->create(['patient_id' => $patient->id, 'department_id' => $doctor->department_id,
            'status' => 'confirmed', 'starts_at' => '2026-12-07 07:00:00', 'reserved_at' => '2026-12-07 07:00:00']);
    }
}
