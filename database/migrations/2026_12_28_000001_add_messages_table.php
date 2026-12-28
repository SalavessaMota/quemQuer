<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The conversation between the two sides of an accepted request.
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('interest_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10)->default('text');
            $table->text('body')->nullable();
            $table->boolean('flagged')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['interest_id', 'id']);
            $table->index(['interest_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
