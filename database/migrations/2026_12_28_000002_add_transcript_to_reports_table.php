<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A copy of a reported conversation, kept when the donation or an account is deleted while the report is open.
        Schema::table('reports', function (Blueprint $table) {
            $table->json('transcript')->nullable()->after('details');
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn('transcript');
        });
    }
};
