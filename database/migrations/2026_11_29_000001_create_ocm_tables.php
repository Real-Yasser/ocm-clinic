<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// OCM tables, matching the v1 plain-PHP schema column for column.
return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->enum('role', ['admin', 'doctor', 'patient']);
            $t->string('first_name', 60);
            $t->string('last_name', 60);
            $t->string('email', 190)->unique();
            $t->string('password_hash');
            $t->date('dob')->nullable();
            $t->string('gender', 10)->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('address')->nullable();
            $t->dateTime('created_at');
        });
        Schema::create('departments', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100)->unique();
            $t->string('description')->nullable();
        });
        Schema::create('doctor_profiles', function (Blueprint $t) {
            $t->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $t->foreignId('department_id')->nullable()->constrained('departments');
            $t->string('title', 120)->nullable();
            $t->text('bio')->nullable();
            $t->string('photo')->nullable();
        });
        Schema::create('availabilities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('doctor_id')->constrained('users')->cascadeOnDelete();
            $t->date('date');
            $t->string('start_time', 5);
            $t->string('end_time', 5);
            $t->unique(['doctor_id', 'date', 'start_time'], 'uq_slot');
            $t->index(['doctor_id', 'date'], 'idx_avail_doctor');
        });
        Schema::create('appointments', function (Blueprint $t) {
            $t->id();
            $t->string('ref', 20)->unique();
            $t->foreignId('patient_id')->constrained('users');
            $t->foreignId('doctor_id')->constrained('users');
            $t->foreignId('availability_id')->nullable()->unique()->constrained('availabilities');
            $t->date('date');
            $t->string('start_time', 5);
            $t->string('end_time', 5);
            $t->string('reason')->nullable();
            $t->enum('status', ['booked', 'cancelled', 'completed'])->default('booked');
            $t->dateTime('created_at');
            $t->index(['patient_id', 'status'], 'idx_appt_patient');
            $t->index(['doctor_id', 'status'], 'idx_appt_doctor');
        });
        Schema::create('enquiries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users');
            $t->string('name', 120);
            $t->string('email', 190);
            $t->string('subject', 150)->nullable();
            $t->text('message');
            $t->text('reply')->nullable();
            $t->dateTime('replied_at')->nullable();
            $t->enum('status', ['open', 'replied'])->default('open');
            $t->dateTime('created_at');
        });
        Schema::create('topics', function (Blueprint $t) {
            $t->id();
            $t->string('title', 190);
            $t->string('category', 80)->nullable();
            $t->text('body');
            $t->string('image')->nullable();
            $t->dateTime('created_at');
        });
        Schema::create('meta', function (Blueprint $t) {
            $t->string('k', 40)->primary();
            $t->string('v')->nullable();
        });
        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('appointment_id')->unique()->constrained('appointments')->cascadeOnDelete();
            $t->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('doctor_id')->constrained('users')->cascadeOnDelete();
            $t->tinyInteger('rating');
            $t->text('comment')->nullable();
            $t->dateTime('created_at');
            $t->index('doctor_id', 'idx_reviews_doctor');
        });
        Schema::create('visits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('appointment_id')->unique()->constrained('appointments')->cascadeOnDelete();
            $t->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('doctor_id')->constrained('users')->cascadeOnDelete();
            $t->string('diagnosis')->nullable();
            $t->text('notes')->nullable();
            $t->dateTime('created_at');
        });
        Schema::create('prescriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('visit_id')->constrained('visits')->cascadeOnDelete();
            $t->string('medication', 150);
            $t->string('dosage', 150)->nullable();
            $t->string('instructions')->nullable();
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->string('message', 400);
            $t->string('link', 190)->nullable();
            $t->tinyInteger('is_read')->default(0);
            $t->string('ukey', 80)->nullable();
            $t->dateTime('created_at');
            $t->unique(['user_id', 'ukey'], 'uq_notif');
            $t->index(['user_id', 'is_read'], 'idx_notif_user');
        });
        Schema::create('messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $t->text('body');
            $t->tinyInteger('is_read')->default(0);
            $t->dateTime('created_at');
            $t->index(['recipient_id', 'is_read'], 'idx_msg_recipient');
            $t->index('sender_id', 'idx_msg_sender');
        });
        Schema::create('patient_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('doctor_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('appointment_id')->nullable();
            $t->string('title', 200)->nullable();
            $t->text('body');
            $t->dateTime('created_at');
            $t->index('patient_id', 'idx_reports_patient');
        });
    }

    public function down(): void
    {
        foreach (['patient_reports','messages','notifications','prescriptions','visits','reviews','meta','topics','enquiries','appointments','availabilities','doctor_profiles','departments','users'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
