<?php
namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourseImageTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->course = Course::create([
            'name' => 'Image course', 'slug' => 'image-course', 'description' => 'Course image test.',
            'billing_basis' => 'package', 'mode' => 'physical',
        ]);
        $this->artisan('alnasr:admin --email=admin@alnasrenglishacademy.com --name=Image-Test-Administrator')
            ->expectsQuestion('Password (at least 12 characters)', 'a-long-test-password')
            ->expectsQuestion('Confirm password', 'a-long-test-password')
            ->assertExitCode(0);
        $admin = Admin::where('email', 'admin@alnasrenglishacademy.com')->firstOrFail();
        $this->withToken($admin->createToken('test', ['admin'])->plainTextToken);
    }

    private function upload(UploadedFile $file)
    {
        return $this->postJson('/api/admin/courses/'.$this->course->id.'/image', ['image' => $file]);
    }

    public function test_one_image_is_served_publicly_and_replacement_removes_the_previous_file(): void
    {
        $first = $this->upload(UploadedFile::fake()->image('first.jpg', 600, 400))->assertOk()->json();
        $oldPath = $this->course->fresh()->image;
        Storage::disk('public')->assertExists($oldPath);
        $this->get('/media/'.basename($oldPath))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->getJson('/api/courses/'.$this->course->slug)->assertOk()->assertJsonPath('image_url', $first['image_url']);

        $second = $this->upload(UploadedFile::fake()->image('second.png', 640, 480))->assertOk()->json();
        $this->assertNotSame($first['image_url'], $second['image_url']);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($this->course->fresh()->image);
        $this->assertCount(1, Storage::disk('public')->allFiles('courses'));
        $this->get('/media/'.basename($oldPath))->assertNotFound();
        $this->getJson('/api/courses')->assertOk()->assertJsonFragment(['image_url' => $second['image_url']]);
        $this->getJson('/api/courses/'.$this->course->slug)->assertOk()->assertJsonPath('image_url', $second['image_url']);

        $this->deleteJson('/api/admin/courses/'.$this->course->id)->assertOk();
        $this->assertCount(0, Storage::disk('public')->allFiles('courses'));
    }

    public function test_invalid_uploads_preserve_the_current_image(): void
    {
        $this->upload(UploadedFile::fake()->image('original.jpg'))->assertOk();
        $original = $this->course->fresh()->image;
        foreach ([
            UploadedFile::fake()->create('not-an-image.png', 1, 'image/png'),
            UploadedFile::fake()->image('oversized.jpg')->size(2049),
            UploadedFile::fake()->image('too-wide.jpg', 6001, 1),
        ] as $file) {
            $this->upload($file)->assertUnprocessable()->assertJsonValidationErrors('image');
            $this->assertSame($original, $this->course->fresh()->image);
            Storage::disk('public')->assertExists($original);
            $this->assertCount(1, Storage::disk('public')->allFiles('courses'));
        }
    }

    public function test_failed_database_update_keeps_the_old_image_and_removes_the_new_upload(): void
    {
        $this->upload(UploadedFile::fake()->image('original.jpg'))->assertOk();
        $original = $this->course->fresh()->image;
        Event::listen('eloquent.updating: '.Course::class, function () {
            throw new \RuntimeException('Simulated database failure.');
        });
        $this->upload(UploadedFile::fake()->image('replacement.png'))->assertStatus(500);
        $this->assertSame($original, $this->course->fresh()->image);
        Storage::disk('public')->assertExists($original);
        $this->assertCount(1, Storage::disk('public')->allFiles('courses'));
    }

    public function test_failed_storage_returns_an_error_without_changing_the_course(): void
    {
        $disk = \Mockery::mock(\Illuminate\Filesystem\FilesystemAdapter::class);
        $disk->shouldReceive('putFileAs')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('public')->andReturn($disk);
        $this->upload(UploadedFile::fake()->image('course.jpg'))->assertStatus(500);
        $this->assertNull($this->course->fresh()->image);
    }

    public function test_upload_requires_admin_authentication(): void
    {
        $this->withHeader('Authorization', '');
        $this->upload(UploadedFile::fake()->image('course.jpg'))->assertUnauthorized();
        $this->assertNull($this->course->fresh()->image);
        $this->assertCount(0, Storage::disk('public')->allFiles('courses'));
    }
}
