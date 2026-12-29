<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('enrollments', 'notes')) {
            Schema::table('enrollments', function (Blueprint $table) {
                $table->dropColumn('notes');
            });
        }
        if (Schema::hasColumn('fees', 'discount_note')) {
            Schema::table('fees', function (Blueprint $table) {
                $table->dropColumn('discount_note');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('enrollments', 'notes')) {
            Schema::table('enrollments', function (Blueprint $table) {
                $table->text('notes')->nullable();
            });
        }
        if (!Schema::hasColumn('fees', 'discount_note')) {
            Schema::table('fees', function (Blueprint $table) {
                $table->string('discount_note', 255)->nullable()->after('discount');
            });
        }
    }
};
