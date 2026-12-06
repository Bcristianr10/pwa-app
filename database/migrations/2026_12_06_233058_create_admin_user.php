<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Create the admin user with a known password, for testing only.
     */
    public function up(): void
    {
        if (app()->isProduction()) {
            return;
        }

        User::firstOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Admin', 'password' => 'bb123'],
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (app()->isProduction()) {
            return;
        }

        User::where('email', 'admin@example.com')->delete();
    }
};
