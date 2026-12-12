<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $courses = json_decode(file_get_contents(database_path('seeders/courses.json')), true, 512, JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($courses) {
            foreach ($courses as $course) {
                $exists = DB::table('courses')->where('slug', $course['slug'])
                    ->orWhereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($course['name']))])->exists();
                if (!$exists) {
                    DB::table('courses')->insert($course + ['created_at' => now(), 'updated_at' => now()]);
                }
            }
            $hostel = DB::table('courses')->where('is_hostel', true)->first();
            if ($hostel && !DB::table('hostel_settings')->where('course_id', $hostel->id)->exists()) {
                DB::table('hostel_settings')->insert([
                    'course_id' => $hostel->id, 'food_fee' => '15000', 'rent_fee' => '3000',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        // Catalog records may have been edited or enrolled since import; preserve them on rollback.
    }
};
