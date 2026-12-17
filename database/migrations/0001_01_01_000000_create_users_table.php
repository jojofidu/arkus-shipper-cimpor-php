<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The role codes. They are fixed for the beta (there is no role-management UI),
     * so the migration both restricts the column to them and inserts them.
     *
     * @var list<string>
     */
    private const ROLE_CODES = ['ADMIN', 'VIEWER', 'SHIPPER_AGENT'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->enum('code', self::ROLE_CODES)->unique();
            $table->timestamps();
        });

        DB::table('roles')->insert(array_map(
            fn (string $code): array => ['code' => $code, 'created_at' => now(), 'updated_at' => now()],
            self::ROLE_CODES,
        ));

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->enum('status', ['PENDING', 'ACTIVE', 'BLOCKED'])->default('PENDING');
            // Null while the user is PENDING: the role is assigned when an administrator verifies them.
            $table->foreignId('role_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('auth_provider');
            $table->string('auth_provider_identity_id');
            $table->string('email')->nullable();
            $table->string('name')->nullable();
            $table->string('phone')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();

            $table->unique(['auth_provider', 'auth_provider_identity_id']);
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
        Schema::dropIfExists('roles');
    }
};
