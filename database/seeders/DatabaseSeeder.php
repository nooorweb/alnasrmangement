<?php
namespace Database\Seeders;
use App\Models\Course;
use App\Models\HostelSetting;
use Illuminate\Database\Seeder;
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $courses = json_decode(file_get_contents(database_path('seeders/courses.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($courses as $course) {
            $exists = Course::where('slug', $course['slug'])
                ->orWhereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($course['name']))])->exists();
            if (!$exists) Course::create($course);
        }
        HostelSetting::firstOrCreate(['course_id' => Course::where('is_hostel', true)->firstOrFail()->id], ['food_fee' => '15000', 'rent_fee' => '3000']);
    }
}
