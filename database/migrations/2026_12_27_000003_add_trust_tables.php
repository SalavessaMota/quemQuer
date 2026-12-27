<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('email_notifications')->default(true)->after('phone');
        });

        // One person no longer wants any contact with another.
        Schema::create('blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('blocked_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->unique(['user_id', 'blocked_id']);
            $table->index('blocked_id');
        });

        // How a handover went, given by each side of an accepted request.
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            // Kept when the donation or the request is deleted, so a rating cannot be erased that way.
            $table->foreignId('interest_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rated_id')->constrained('users')->cascadeOnDelete();
            $table->string('outcome', 20);
            $table->timestamps();

            $table->unique(['interest_id', 'user_id']);
            $table->index(['rated_id', 'outcome']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ratings');
        Schema::dropIfExists('blocks');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('email_notifications');
        });
    }
};
