<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const EVENTS = ['lead', 'followup', 'meeting', 'task'];

    public function up(): void
    {
        Schema::table('personal_whatsapp_settings', function (Blueprint $table) {
            $table->boolean('document_enabled')->default(true);
            foreach (self::EVENTS as $event) {
                $table->boolean("{$event}_enabled")->default(false);
                $table->text("{$event}_template")->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('personal_whatsapp_settings', function (Blueprint $table) {
            $columns = ['document_enabled'];
            foreach (self::EVENTS as $event) {
                $columns[] = "{$event}_enabled";
                $columns[] = "{$event}_template";
            }
            $table->dropColumn($columns);
        });
    }
};
