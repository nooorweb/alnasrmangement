<?php
namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentPhotoTest extends TestCase
{
    use RefreshDatabase;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $admin = Admin::create(['name' => 'Photo Admin', 'email' => 'photo@example.test', 'password' => 'long-test-password']);
        $this->withToken($admin->createToken('test', ['admin'])->plainTextToken);
        $this->student = Student::create(['full_name' => 'Photo Student', 'gender' => 'female', 'phone' => '03001234567', 'status' => 'active']);
    }

    private function upload(UploadedFile $file)
    {
        return $this->post('/api/admin/students/'.$this->student->id.'/photo', ['photo' => $file], ['Accept' => 'application/json']);
    }

    public function test_photo_is_resized_served_and_replaced(): void
    {
        $first = $this->upload(UploadedFile::fake()->image('first.jpg', 800, 600))->assertOk()->json();
        $oldPath = $this->student->fresh()->photo;
        $this->assertNotNull($first['photo_url']);
        $this->assertStringContainsString('/media/', $first['photo_url']);
        Storage::disk('public')->assertExists($oldPath);
        $stored = Storage::disk('public')->path($oldPath);
        $size = getimagesize($stored);
        $this->assertSame(400, $size[0]);
        $this->assertSame(500, $size[1]);
        $this->assertSame('image/jpeg', $size['mime']);
        $this->assertLessThan(80 * 1024, filesize($stored));
        $this->get('/media/'.basename($oldPath))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        $second = $this->upload(UploadedFile::fake()->image('second.png', 640, 900))->assertOk()->json();
        $this->assertNotSame($first['photo_url'], $second['photo_url']);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($this->student->fresh()->photo);
        $this->assertCount(1, Storage::disk('public')->allFiles('students'));
        $this->get('/media/'.basename($oldPath))->assertNotFound();

        $this->deleteJson('/api/admin/students/'.$this->student->id)->assertOk();
        $this->assertCount(0, Storage::disk('public')->allFiles('students'));
    }

    public function test_invalid_uploads_preserve_the_current_photo(): void
    {
        $this->upload(UploadedFile::fake()->image('original.jpg', 500, 700))->assertOk();
        $original = $this->student->fresh()->photo;
        foreach ([
            UploadedFile::fake()->create('not-an-image.png', 1, 'image/png'),
            UploadedFile::fake()->image('oversized.jpg')->size(2049),
            UploadedFile::fake()->image('too-wide.jpg', 4001, 10),
        ] as $file) {
            $this->upload($file)->assertUnprocessable()->assertJsonValidationErrors('photo');
            $this->assertSame($original, $this->student->fresh()->photo);
            Storage::disk('public')->assertExists($original);
        }
    }

    public function test_upload_requires_admin_authentication(): void
    {
        $this->withHeader('Authorization', '');
        $this->upload(UploadedFile::fake()->image('student.jpg', 400, 500))->assertUnauthorized();
        $this->assertNull($this->student->fresh()->photo);
    }

    public function test_photo_is_optional_when_saving_a_student(): void
    {
        $this->putJson('/api/admin/students/'.$this->student->id, [
            'full_name' => 'Photo Student', 'gender' => 'female', 'phone' => '03001234567',
        ])->assertOk()->assertJsonPath('photo_url', null);
        $this->post('/api/admin/students/'.$this->student->id.'/photo', [], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('id', $this->student->id)->assertJsonPath('photo_url', null);
        $this->assertNull($this->student->fresh()->photo);
        $this->get('/media/missing-student-photo.jpg')->assertNotFound();
    }
}
