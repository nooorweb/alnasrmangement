<?php
namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Enrollment;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CertificateController
{
    public function enrollments(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:120',
            'course_id' => 'nullable|integer|exists:courses,id',
            'student_id' => 'nullable|integer|exists:students,id',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        $query = Enrollment::with(['student', 'course'])->withExists('certificates as has_certificate')->where('status', 'completed');
        if (!empty($filters['course_id'])) $query->where('course_id', $filters['course_id']);
        if (!empty($filters['student_id'])) $query->where('student_id', $filters['student_id']);
        if (!empty($filters['search'])) {
            $term = '%'.$filters['search'].'%';
            $query->where(function ($query) use ($term) {
                $query->where('reference', 'like', $term)
                    ->orWhereHas('student', fn ($student) => $student->where('full_name', 'like', $term)->orWhere('father_name', 'like', $term)->orWhere('phone', 'like', $term))
                    ->orWhereHas('course', fn ($course) => $course->where('name', 'like', $term));
            });
        }

        return $query->orderByDesc('id')->paginate($filters['per_page'] ?? 10);
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:120',
            'course_id' => 'nullable|integer|exists:courses,id',
            'student_id' => 'nullable|integer|exists:students,id',
            'per_page' => 'nullable|integer|min:1|max:50',
        ]);

        $query = Certificate::with('enrollment.student', 'enrollment.course');
        if (!empty($filters['course_id'])) $query->whereHas('enrollment', fn ($enrollment) => $enrollment->where('course_id', $filters['course_id']));
        if (!empty($filters['student_id'])) $query->whereHas('enrollment', fn ($enrollment) => $enrollment->where('student_id', $filters['student_id']));
        if (!empty($filters['search'])) {
            $term = '%'.$filters['search'].'%';
            $query->where(function ($query) use ($term) {
                $query->where('certificate_number', 'like', $term)
                    ->orWhereHas('enrollment', fn ($enrollment) => $enrollment->where('reference', 'like', $term)
                        ->orWhereHas('student', fn ($student) => $student->where('full_name', 'like', $term)->orWhere('father_name', 'like', $term)->orWhere('phone', 'like', $term))
                        ->orWhereHas('course', fn ($course) => $course->where('name', 'like', $term)));
            });
        }

        return $query->orderByDesc('id')->paginate($filters['per_page'] ?? 10)
            ->through(fn (Certificate $certificate) => $this->present($certificate));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['enrollment_id' => 'required|integer|exists:enrollments,id']);
        [$certificate, $created] = DB::transaction(function () use ($data) {
            $enrollment = Enrollment::with(['student', 'course'])->lockForUpdate()->findOrFail($data['enrollment_id']);
            abort_unless($enrollment->status === 'completed', 422, 'Certificates can only be issued for completed enrollments.');
            abort_unless(in_array($enrollment->student->gender, ['male', 'female'], true), 422, 'Set the student gender before issuing a certificate.');

            $existing = Certificate::where('enrollment_id', $enrollment->id)->first();
            if ($existing) return [$existing, false];

            $issuedDate = now('Asia/Karachi')->toDateString();
            $certificate = Certificate::create([
                'enrollment_id' => $enrollment->id,
                'certificate_number' => 'AN-CERT-'.now('Asia/Karachi')->format('Ymd').'-'.Str::upper(Str::random(8)),
                'issued_at' => $issuedDate,
                'snapshot' => [
                    'enrollment_id' => $enrollment->id,
                    'enrollment_reference' => $enrollment->reference,
                    'student_id' => $enrollment->student_id,
                    'student_name' => $enrollment->student->full_name,
                    'father_name' => $enrollment->student->father_name,
                    'gender' => $enrollment->student->gender,
                    'photo_url' => $enrollment->student->photo_url,
                    'student_phone' => $enrollment->student->phone,
                    'student_email' => $enrollment->student->email,
                    'student_city' => $enrollment->student->city,
                    'course_id' => $enrollment->course_id,
                    'course_title' => $enrollment->course->name,
                    'course_duration' => $enrollment->course->duration,
                    'mode' => $enrollment->course->mode,
                    'start_date' => $enrollment->start_date?->format('Y-m-d'),
                ],
            ]);

            return [$certificate, true];
        });

        return response()->json($this->present($certificate), $created ? 201 : 200);
    }

    public function verify(string $certificateNumber)
    {
        $normalized = strtoupper(trim($certificateNumber));
        $certificate = Certificate::where('certificate_number', $normalized)->first();
        if (!$certificate) {
            return response()->json([
                'valid' => false,
                'status' => 'not_found',
                'message' => 'No issued certificate matches this number.',
            ], 404);
        }

        $snapshot = $certificate->snapshot ?? [];
        return [
            'valid' => true,
            'status' => 'verified',
            'message' => 'This certificate is valid.',
            'certificate' => [
                'certificate_number' => $certificate->certificate_number,
                'enrollment_reference' => $snapshot['enrollment_reference'] ?? null,
                'student_name' => $snapshot['student_name'] ?? null,
                'father_name' => $snapshot['father_name'] ?? null,
                'course_title' => $snapshot['course_title'] ?? null,
                'course_duration' => $snapshot['course_duration'] ?? null,
                'issued_date' => $certificate->issued_at->format('Y-m-d'),
            ],
        ];
    }

    private function present(Certificate $certificate): array
    {
        $certificate->loadMissing('enrollment.student');
        $snapshot = $certificate->snapshot ?? [];
        $student = $certificate->enrollment?->student;
        if (empty($snapshot['gender']) && $student?->gender) $snapshot['gender'] = $student->gender;
        if (empty($snapshot['photo_url']) && $student?->photo_url) $snapshot['photo_url'] = $student->photo_url;
        $baseUrl = rtrim(config('app.website_url') ?: 'https://alnasrenglishacademy.com', '/');
        $url = $baseUrl.'/verify/'.rawurlencode($certificate->certificate_number);
        return array_merge($snapshot, [
            'id' => $certificate->id,
            'certificate_number' => $certificate->certificate_number,
            'issued_date' => $certificate->issued_at->format('Y-m-d'),
            'verification_url' => $url,
            'qr_image' => 'data:image/svg+xml;base64,'.base64_encode($this->qrSvg($url)),
            'status' => 'generated',
        ]);
    }

    private function qrSvg(string $content): string
    {
        $matrix = Encoder::encode($content, ErrorCorrectionLevel::L())->getMatrix();
        $size = $matrix->getWidth();
        $margin = 2;
        $viewSize = $size + ($margin * 2);
        $path = '';
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($matrix->get($x, $y) === 1) {
                    $px = $x + $margin;
                    $py = $y + $margin;
                    $path .= "M{$px},{$py}h1v1h-1z";
                }
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="320" height="320" viewBox="0 0 '.$viewSize.' '.$viewSize.'" shape-rendering="crispEdges"><rect width="'.$viewSize.'" height="'.$viewSize.'" fill="#fff"/><path d="'.$path.'" fill="#000"/></svg>';
    }
}
