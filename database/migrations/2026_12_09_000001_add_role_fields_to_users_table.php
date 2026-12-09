<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('customer')->after('password')->index();
            $table->string('phone', 20)->nullable()->after('email');
            $table->string('designation')->nullable()->after('role');
            $table->json('permissions')->nullable()->after('designation');
            $table->string('avatar')->nullable()->after('permissions');
            $table->boolean('is_active')->default(true)->after('avatar');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'phone', 'designation', 'permissions', 'avatar', 'is_active', 'last_login_at']);
        });
    }
};
