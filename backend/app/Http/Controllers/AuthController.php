<?php
namespace App\Http\Controllers;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => 'required_without:email|string|max:255',
            'email' => 'required_without:username|email|max:255',
            'password' => 'required|string',
        ]);
        $username = strtolower($data['username'] ?? $data['email']);
        $email = $username === 'admin' ? 'admin@alnasrenglishacademy.com' : $username;
        $key = 'login:'.$email.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) return response()->json(['message' => 'Too many login attempts. Try again in a minute.'], 429);
        $admin = Admin::where('email', $email)->first();
        if (!$admin || !$admin->is_active || !Hash::check($data['password'], $admin->password)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages([$request->has('username') ? 'username' : 'email' => 'Username or password is incorrect.']);
        }
        RateLimiter::clear($key);
        return ['user' => $admin, 'token' => $admin->createToken('admin', ['admin'], now()->addHours(12))->plainTextToken];
    }
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();
        return ['message' => 'Signed out.'];
    }
    public function profile(Request $request)
    {
        if ($request->isMethod('get')) return $request->user();
        $admin = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required','email','max:255',Rule::unique('admins')->ignore($admin->id)],
            'current_password' => 'required|string',
            'password' => 'nullable|string|min:12|confirmed',
        ]);
        if (!Hash::check($data['current_password'], $admin->password)) throw ValidationException::withMessages(['current_password' => 'Current password is incorrect.']);
        $admin->name = $data['name']; $admin->email = $data['email'];
        if (!empty($data['password'])) {
            $admin->password = $data['password'];
            $admin->tokens()->where('id', '!=', $admin->currentAccessToken()->id)->delete();
        }
        $admin->save();
        return $admin;
    }
}
