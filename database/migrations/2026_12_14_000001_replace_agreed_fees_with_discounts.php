<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            foreach (['tuition','admission','food','rent'] as $part) $table->renameColumn('agreed_'.$part, $part.'_rate');
            $table->decimal('course_discount', 12, 2)->default(0);
            $table->decimal('hostel_discount', 12, 2)->default(0);
        });
        Schema::table('fees', function (Blueprint $table) {
            $table->decimal('course_discount', 12, 2)->default(0);
            $table->decimal('hostel_discount', 12, 2)->default(0);
        });
    }
    public function down(): void
    {
        Schema::table('fees', fn (Blueprint $table) => $table->dropColumn(['course_discount','hostel_discount']));
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropColumn(['course_discount','hostel_discount']);
            foreach (['tuition','admission','food','rent'] as $part) $table->renameColumn($part.'_rate', 'agreed_'.$part);
        });
    }
};
