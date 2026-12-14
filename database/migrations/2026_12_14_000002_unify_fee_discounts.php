<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('fees', 'discount_note')) {
            Schema::table('fees', function (Blueprint $table) {
                $table->string('discount_note', 255)->nullable()->after('discount');
            });
        }

        if (Schema::hasColumn('fees', 'course_discount') || Schema::hasColumn('fees', 'hostel_discount')) {
            $courseCol = Schema::hasColumn('fees', 'course_discount') ? 'COALESCE(course_discount, 0)' : '0';
            $hostelCol = Schema::hasColumn('fees', 'hostel_discount') ? 'COALESCE(hostel_discount, 0)' : '0';
            DB::statement("UPDATE fees SET discount = COALESCE(discount, 0) + {$courseCol} + {$hostelCol}");

            Schema::table('fees', function (Blueprint $table) {
                $drop = array_values(array_filter(['course_discount', 'hostel_discount'], fn ($col) => Schema::hasColumn('fees', $col)));
                if ($drop) {
                    $table->dropColumn($drop);
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('fees', function (Blueprint $table) {
            if (!Schema::hasColumn('fees', 'course_discount')) {
                $table->decimal('course_discount', 20, 2)->default(0)->after('discount');
            }
            if (!Schema::hasColumn('fees', 'hostel_discount')) {
                $table->decimal('hostel_discount', 20, 2)->default(0)->after('course_discount');
            }
            if (Schema::hasColumn('fees', 'discount_note')) {
                $table->dropColumn('discount_note');
            }
        });
    }
};
