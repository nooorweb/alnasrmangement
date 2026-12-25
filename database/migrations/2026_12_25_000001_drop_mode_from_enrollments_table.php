<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('enrollments', 'mode')) {
            Schema::table('enrollments', function (Blueprint $t) {
                $t->dropColumn('mode');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('enrollments', 'mode')) {
            Schema::table('enrollments', function (Blueprint $t) {
                $t->string('mode', 20)->nullable()->after('course_id');
            });
        }
    }
};
