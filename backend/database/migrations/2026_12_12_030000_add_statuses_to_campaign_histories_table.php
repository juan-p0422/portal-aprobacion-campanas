<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaign_histories', function (Blueprint $table) {
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('campaign_histories', function (Blueprint $table) {
            $table->dropColumn(['from_status', 'to_status']);
        });
    }
};
