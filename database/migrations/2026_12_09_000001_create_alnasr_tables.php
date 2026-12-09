<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email')->unique(); $t->string('password');
            $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('personal_access_tokens', function (Blueprint $t) {
            $t->id(); $t->morphs('tokenable'); $t->text('name'); $t->string('token', 64)->unique();
            $t->text('abilities')->nullable(); $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at')->nullable()->index(); $t->timestamps();
        });
        Schema::create('courses', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('slug')->unique(); $t->text('description');
            $t->string('duration')->nullable(); $t->string('schedule')->nullable();
            $t->decimal('fee', 12, 2)->nullable(); $t->string('billing_basis', 20)->default('monthly');
            $t->string('fee_note')->nullable(); $t->decimal('admission_fee', 12, 2)->default(0);
            $t->unsignedInteger('seats')->nullable(); $t->string('mode', 20)->default('physical');
            $t->date('start_date')->nullable(); $t->string('image')->nullable();
            $t->boolean('is_active')->default(true)->index(); $t->boolean('is_hostel')->default(false);
            $t->timestamps();
        });
        Schema::create('hostel_settings', function (Blueprint $t) {
            $t->id(); $t->foreignId('course_id')->unique()->constrained('courses')->restrictOnDelete();
            $t->decimal('food_fee', 12, 2)->default(15000);
            $t->decimal('rent_fee', 12, 2)->default(3000); $t->timestamps();
        });
        Schema::create('students', function (Blueprint $t) {
            $t->id(); $t->string('full_name'); $t->string('father_name')->nullable();
            $t->string('phone', 30)->index(); $t->string('email')->nullable();
            $t->string('city')->nullable(); $t->text('address')->nullable();
            $t->string('status', 20)->default('active'); $t->timestamps();
        });
        Schema::create('enrollments', function (Blueprint $t) {
            $t->id(); $t->string('reference', 32)->unique();
            $t->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $t->foreignId('course_id')->constrained('courses')->restrictOnDelete();
            $t->string('mode', 20); $t->string('preferred_schedule')->nullable();
            $t->date('start_date')->nullable(); $t->string('status', 20)->default('pending')->index();
            $t->string('source', 10)->default('web'); $t->text('notes')->nullable(); $t->timestamps();
        });
        Schema::create('fees', function (Blueprint $t) {
            $t->id(); $t->foreignId('enrollment_id')->constrained('enrollments')->restrictOnDelete();
            $t->string('billing_period', 40); $t->string('course_name');
            $t->decimal('tuition_amount', 12, 2); $t->decimal('admission_amount', 12, 2)->default(0);
            $t->decimal('food_amount', 12, 2)->default(0); $t->decimal('rent_amount', 12, 2)->default(0);
            $t->decimal('discount', 12, 2)->default(0); $t->timestamps();
            $t->unique(['enrollment_id', 'billing_period']);
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id(); $t->foreignId('fee_id')->constrained('fees')->restrictOnDelete();
            $t->foreignId('admin_id')->nullable()->constrained('admins')->restrictOnDelete();
            $t->string('receipt_number', 40)->unique(); $t->string('request_key', 64)->unique();
            $t->decimal('amount', 12, 2); $t->date('payment_date'); $t->string('method', 30)->default('cash');
            $t->json('receipt_snapshot'); $t->timestamps();
        });
    }
    public function down(): void
    {
        foreach (['payments','fees','enrollments','students','hostel_settings','courses','personal_access_tokens','admins'] as $table) Schema::dropIfExists($table);
    }
};
