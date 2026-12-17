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
        // Append-only log of administrative actions on user accounts: one row per affected user.
        Schema::create('audit_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('performed_by_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->enum('action', ['ACTIVATED', 'BLOCKED', 'UNBLOCKED']);
            $table->text('remark')->nullable();
            $table->timestamp('created_at');

            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_users');
    }
};
