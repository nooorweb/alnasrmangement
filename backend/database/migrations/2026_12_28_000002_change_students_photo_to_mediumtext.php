<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('students', 'photo')) {
            Schema::table('students', function (Blueprint $table) {
                $table->mediumText('photo')->nullable()->after('gender');
            });
            return;
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE students MODIFY photo MEDIUMTEXT NULL');
        } else {
            Schema::table('students', function (Blueprint $table) {
                $table->mediumText('photo')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        // Keep MEDIUMTEXT on rollback to avoid truncating base64 student photos already stored in the database.
    }
};
