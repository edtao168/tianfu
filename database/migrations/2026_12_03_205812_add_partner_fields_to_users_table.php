<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('photo_path')->nullable()->after('email');
            $table->string('phone')->nullable()->after('photo_path');
            $table->json('contacts')->nullable()->after('phone');
            $table->boolean('is_active')->default(true)->after('contacts');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['photo_path', 'phone', 'contacts', 'is_active']);
        });
    }
};