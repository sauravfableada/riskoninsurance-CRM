<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('whatsapp_event_automations', function (Blueprint $table) {
            $table->id();
            $table->string('event_key')->unique();
            $table->boolean('is_enabled')->default(false);
            $table->boolean('personal_enabled')->default(true);
            $table->boolean('meta_enabled')->default(true);
            $table->string('meta_template_name')->nullable();
            $table->string('meta_language', 10)->default('en');
            $table->text('personal_template')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('whatsapp_event_automations'); }
};
