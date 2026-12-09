<?php
use App\Models\Admin;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('alnasr:admin {--email=} {--name=}', function () {
    $email = $this->option('email') ?: $this->ask('Admin email');
    $name = $this->option('name') ?: $this->ask('Admin full name');
    $password = $this->secret('Password (at least 12 characters)');
    $confirmation = $this->secret('Confirm password');
    $validator = Validator::make(compact('email','name','password'), ['email' => 'required|email|unique:admins,email', 'name' => 'required|string|max:255', 'password' => 'required|string|min:12']);
    if ($validator->fails() || $password !== $confirmation) {
        $this->error($validator->fails() ? $validator->errors()->first() : 'Passwords do not match.');
        return 1;
    }
    Admin::create(compact('email','name','password'));
    $this->info('Al-Nasr administrator created.');
    return 0;
})->purpose('Create an administrator locally. No public signup is available.');
