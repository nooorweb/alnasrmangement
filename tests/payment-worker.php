<?php
if (PHP_SAPI !== 'cli') exit(1);
require __DIR__.'/../backend/vendor/autoload.php';
$app=require __DIR__.'/../backend/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$fixture=json_decode(file_get_contents(__DIR__.'/../verification/browser-fixture.json'),true,512,JSON_THROW_ON_ERROR);
if (!preg_match('/^QA Integration [0-9]{13}$/D',$fixture['name'])) throw new RuntimeException('Unexpected fixture.');
$enrollment=\App\Models\Enrollment::where('course_id',$fixture['course_id'])->whereHas('course',fn($q)=>$q->where('name',$fixture['name']))->firstOrFail();
$fee=$enrollment->fees()->firstOrFail();
try {
    app(\App\Services\BillingService::class)->pay($fee,['amount'=>'5000','payment_date'=>now()->format('Y-m-d'),'method'=>'cash','request_key'=>(string)\Illuminate\Support\Str::uuid()],\App\Models\Admin::firstOrFail());
    echo json_encode(['status'=>'paid']).PHP_EOL;
} catch (\Illuminate\Validation\ValidationException $exception) {
    echo json_encode(['status'=>'rejected','reason'=>$exception->errors()]).PHP_EOL;
}
