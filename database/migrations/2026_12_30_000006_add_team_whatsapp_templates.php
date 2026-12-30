<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('whatsapp_event_automations')) return;

        Schema::table('whatsapp_event_automations', function (Blueprint $table) {
            if (!Schema::hasColumn('whatsapp_event_automations', 'staff_template')) {
                $table->text('staff_template')->nullable()->after('personal_template');
            }
            if (!Schema::hasColumn('whatsapp_event_automations', 'meta_staff_template_name')) {
                $table->string('meta_staff_template_name')->nullable()->after('meta_template_name');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('whatsapp_event_automations')) return;

        Schema::table('whatsapp_event_automations', function (Blueprint $table) {
            if (Schema::hasColumn('whatsapp_event_automations', 'staff_template')) {
                $table->dropColumn('staff_template');
            }
            if (Schema::hasColumn('whatsapp_event_automations', 'meta_staff_template_name')) {
                $table->dropColumn('meta_staff_template_name');
            }
        });
    }
};
