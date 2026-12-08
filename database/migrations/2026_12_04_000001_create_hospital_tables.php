<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('patient')->index();
            $table->boolean('active')->default(true);
        });
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description');
            $table->string('image')->nullable();
            $table->boolean('published')->default(true);
            $table->timestamps();
        });
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('number', 30)->unique();
            $table->string('name')->index();
            $table->string('email')->nullable()->index();
            $table->string('phone', 35);
            $table->date('birth_date');
            $table->string('gender', 30);
            $table->string('address');
            $table->string('blood_group', 8)->nullable();
            $table->string('emergency_contact')->nullable();
            $table->text('medical_history')->nullable();
            $table->timestamps();
        });
        Schema::create('doctors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->string('specialization');
            $table->string('qualifications');
            $table->unsignedTinyInteger('experience');
            $table->unsignedBigInteger('fee_minor');
            $table->text('bio')->nullable();
            $table->string('image')->nullable();
            $table->boolean('published')->default(false);
            $table->timestamps();
        });
        Schema::create('nurses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->string('qualifications');
            $table->timestamps();
        });
        Schema::create('nurse_patient', function (Blueprint $table) {
            $table->foreignId('nurse_id')->constrained()->restrictOnDelete();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->primary(['nurse_id', 'patient_id']);
        });
        Schema::create('doctor_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->time('opens_at');
            $table->time('closes_at');
            $table->unique(['doctor_id', 'weekday']);
            $table->timestamps();
        });
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->restrictOnDelete();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->dateTime('starts_at')->index();
            $table->dateTime('reserved_at')->nullable();
            $table->string('status', 20)->index();
            $table->text('reason')->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->unique(['doctor_id', 'reserved_at']);
            $table->timestamps();
        });
        Schema::create('medical_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->unique()->constrained()->restrictOnDelete();
            $table->text('symptoms');
            $table->text('diagnosis');
            $table->text('treatment');
            $table->text('notes')->nullable();
            $table->boolean('patient_visible')->default(false);
            $table->string('attachment')->nullable();
            $table->timestamps();
        });
        Schema::create('nursing_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('nurse_id')->constrained()->restrictOnDelete();
            $table->string('vitals');
            $table->text('notes');
            $table->timestamps();
        });
        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->restrictOnDelete();
            $table->text('instructions')->nullable();
            $table->timestamps();
        });
        Schema::create('prescription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prescription_id')->constrained()->restrictOnDelete();
            foreach (['medication', 'dosage', 'frequency', 'duration'] as $field) {
                $table->string($field);
            }
            $table->timestamps();
        });
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->string('number', 30)->unique();
            $table->unsignedBigInteger('total_minor');
            $table->unsignedBigInteger('paid_minor')->default(0);
            $table->string('status', 20)->default('outstanding')->index();
            $table->date('due_date');
            $table->timestamps();
        });
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->string('description');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('unit_minor');
            $table->timestamps();
        });
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->string('reference', 80)->unique();
            $table->string('provider', 20);
            $table->string('provider_id', 80)->nullable()->unique();
            $table->unsignedBigInteger('amount_minor');
            $table->string('status', 20)->index();
            $table->dateTime('verified_at')->nullable();
            $table->timestamps();
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('action');
            $table->nullableMorphs('subject');
            $table->timestamps();
        });
        Schema::create('hospital_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
        Schema::create('content_entries', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30)->index();
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('image')->nullable();
            $table->boolean('published')->default(false);
            $table->timestamps();
        });
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->text('message');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['contact_messages', 'content_entries', 'hospital_settings', 'activity_logs', 'notifications', 'payments',
            'invoice_items', 'invoices', 'prescription_items', 'prescriptions', 'nursing_notes', 'medical_records',
            'appointments', 'doctor_schedules', 'nurse_patient', 'nurses', 'doctors', 'patients', 'departments'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['role', 'active']));
    }
};
