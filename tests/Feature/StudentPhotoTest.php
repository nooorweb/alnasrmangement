<?php
namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Student;
use App\Services\StudentPhoto;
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

    private function assertCompressedDataUri(string $dataUri): void
    {
        $this->assertStringStartsWith('data:image/jpeg;base64,', $dataUri);
        $binary = base64_decode(substr($dataUri, strlen('data:image/jpeg;base64,')), true);
        $this->assertIsString($binary);
        $this->assertLessThan(80 * 1024, strlen($binary));
        $size = getimagesizefromstring($binary);
        $this->assertIsArray($size);
        $this->assertSame(400, $size[0]);
        $this->assertSame(500, $size[1]);
        $this->assertSame('image/jpeg', $size['mime']);
    }

    public function test_photo_is_compressed_and_saved_in_database_and_replaced(): void
    {
        $first = $this->upload(UploadedFile::fake()->image('first.jpg', 800, 600))->assertOk()->assertJsonMissingPath('photo')->json();
        $firstData = $this->student->fresh()->photo;
        $this->assertSame($firstData, $first['photo_url']);
        $this->assertCompressedDataUri($firstData);
        $this->assertCount(0, Storage::disk('public')->allFiles('students'));

        $secondPath = tempnam(sys_get_temp_dir(), 'student-photo-');
        $canvas = imagecreatetruecolor(640, 900);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 220, 240, 255));
        imagepng($canvas, $secondPath);
        imagedestroy($canvas);
        $secondFile = new UploadedFile($secondPath, 'second.png', 'image/png', null, true);

        $second = $this->upload($secondFile)->assertOk()->json();
        @unlink($secondPath);
        $secondData = $this->student->fresh()->photo;
        $this->assertNotSame($firstData, $secondData);
        $this->assertSame($secondData, $second['photo_url']);
        $this->assertCompressedDataUri($secondData);
        $this->assertCount(0, Storage::disk('public')->allFiles('students'));

        $this->deleteJson('/api/admin/students/'.$this->student->id)->assertOk();
        $this->assertDatabaseMissing('students', ['id' => $this->student->id]);
    }

    public function test_replacing_legacy_disk_photo_deletes_the_old_file(): void
    {
        Storage::disk('public')->put('students/legacy-photo.jpg', 'old-bytes');
        $this->student->update(['photo' => 'students/legacy-photo.jpg']);
        $this->assertStringContainsString('/media/legacy-photo.jpg', StudentPhoto::url($this->student->fresh()->photo));

        $this->upload(UploadedFile::fake()->image('new.jpg', 600, 600))->assertOk();
        Storage::disk('public')->assertMissing('students/legacy-photo.jpg');
        $this->assertCompressedDataUri($this->student->fresh()->photo);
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
    }
}
