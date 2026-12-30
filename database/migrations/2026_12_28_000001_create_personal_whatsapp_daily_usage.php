<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('personal_whatsapp_daily_usage')) {
            Schema::create('personal_whatsapp_daily_usage', function (Blueprint $table) {
                $table->unsignedBigInteger('branch_id');
                $table->date('usage_date');
                $table->unsignedSmallInteger('used')->default(0);
                $table->primary(['branch_id', 'usage_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_whatsapp_daily_usage');
    }
};
