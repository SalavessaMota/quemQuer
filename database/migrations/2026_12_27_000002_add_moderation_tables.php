<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
            $table->timestamp('suspended_at')->nullable()->after('is_admin');
            $table->string('suspension_reason', 500)->nullable()->after('suspended_at');
            // After a removal, the account's new donations are reviewed until this date.
            $table->timestamp('review_until')->nullable()->after('suspension_reason');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->string('review_status', 20)->default('aprovado')->index()->after('status');
            // Internal note for moderators: why the donation is waiting for review.
            $table->string('review_note', 500)->nullable()->after('review_status');
            // Shown to the donor when the donation is removed.
            $table->string('removal_reason', 500)->nullable()->after('review_note');
            $table->timestamp('reviewed_at')->nullable()->after('removal_reason');
        });

        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('reportable');
            $table->string('reason', 30);
            $table->string('details', 500)->nullable();
            $table->string('status', 20)->default('aberta')->index();
            // Times the same person reported the same thing again after it was closed.
            $table->unsignedTinyInteger('reopened')->default(0);
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'reportable_type', 'reportable_id']);
        });

        Schema::table('item_photos', function (Blueprint $table) {
            // Photos of removed donations move to a private disk.
            $table->string('disk', 20)->default('public')->after('path');
        });

        // Emails of suspended accounts that were deleted, kept as hashes so they cannot register again.
        Schema::create('blocked_emails', function (Blueprint $table) {
            $table->id();
            $table->char('email_hash', 64)->unique();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('moderation_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 40);
            $table->nullableMorphs('subject');
            $table->string('notes', 500)->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moderation_actions');
        Schema::dropIfExists('blocked_emails');

        Schema::table('item_photos', function (Blueprint $table) {
            $table->dropColumn('disk');
        });
        Schema::dropIfExists('reports');

        Schema::table('items', function (Blueprint $table) {
            $table->dropIndex(['review_status']);
            $table->dropColumn(['review_status', 'review_note', 'removal_reason', 'reviewed_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_admin', 'suspended_at', 'suspension_reason', 'review_until']);
        });
    }
};
