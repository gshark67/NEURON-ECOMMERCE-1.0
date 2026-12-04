<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('customer')->after('password')->index();
            $table->string('phone', 30)->nullable()->after('role');
            $table->text('address')->nullable()->after('phone');
            $table->string('city', 100)->nullable()->after('address');
            $table->string('postal_code', 20)->nullable()->after('city');
            $table->string('bio', 280)->nullable()->after('postal_code');
            $table->string('avatar_path')->nullable()->after('bio');
            $table->string('ink_accent', 20)->default('amber')->after('avatar_path');
            $table->string('comic_frame', 20)->default('ink')->after('ink_accent');
            $table->boolean('is_active')->default(true)->after('comic_frame');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role',
                'phone',
                'address',
                'city',
                'postal_code',
                'bio',
                'avatar_path',
                'ink_accent',
                'comic_frame',
                'is_active',
            ]);
        });
    }
};
