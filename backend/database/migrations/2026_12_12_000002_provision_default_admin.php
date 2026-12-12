<?php
use App\Models\Admin;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        $admin = Admin::updateOrCreate(
            ['email' => 'admin@alnasrenglishacademy.com'],
            ['name' => 'Al-Nasr Administrator', 'password' => 'admin', 'is_active' => true]
        );
        $admin->tokens()->delete();
    }

    public function down(): void
    {
        // Preserve the administrator and any linked payment history.
    }
};
