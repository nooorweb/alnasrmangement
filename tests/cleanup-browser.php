<?php
if (PHP_SAPI !== 'cli') exit(1);
require __DIR__.'/../backend/vendor/autoload.php';
$app = require __DIR__.'/../backend/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$file = __DIR__.'/../verification/browser-fixture.json';
if (!is_file($file)) { echo "No browser fixture to clean.\n"; exit(0); }
$fixture = json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
if (!preg_match('/^QA Integration [0-9]{13}$/D',$fixture['name'] ?? '')) throw new RuntimeException('Unexpected fixture name.');
\Illuminate\Support\Facades\DB::transaction(function () use ($fixture) {
    $course = \App\Models\Course::where('id',$fixture['course_id'])->where('name',$fixture['name'])->first();
    if (!$course) return;
    $enrollments = $course->enrollments()->get();
    foreach ($enrollments as $enrollment) {
        if ($enrollment->student->full_name !== $fixture['name']) throw new RuntimeException('Unexpected student on QA course.');
        foreach ($enrollment->fees as $fee) { $fee->payments()->delete(); $fee->delete(); }
        $student = $enrollment->student;
        $enrollment->delete();
        if (!$student->enrollments()->exists()) $student->delete();
    }
    if ($course->image) \Illuminate\Support\Facades\Storage::disk('public')->delete($course->image);
    $course->delete();
});
echo "QA browser records cleaned. The ten seeded courses and admin account were retained.\n";
