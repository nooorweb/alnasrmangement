<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->decimal('agreed_tuition', 12, 2)->nullable();
            $table->decimal('agreed_admission', 12, 2)->nullable();
            $table->decimal('agreed_food', 12, 2)->nullable();
            $table->decimal('agreed_rent', 12, 2)->nullable();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->timestamp('voided_at')->nullable()->index();
            $table->string('void_reason', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['voided_at', 'void_reason']);
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropColumn(['agreed_tuition', 'agreed_admission', 'agreed_food', 'agreed_rent']);
        });
    }
};
