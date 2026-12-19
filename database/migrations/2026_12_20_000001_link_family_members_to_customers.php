<?php

use App\Models\FamilyGroupMember;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('family_group_members', 'customer_id')) {
            Schema::table('family_group_members', function (Blueprint $table) {
                $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            });
        }

        DB::transaction(function () {
            FamilyGroupMember::whereNull('customer_id')->whereHas('group')
                ->eachById(fn ($member) => $member->save());
        });
    }

    public function down(): void
    {
        Schema::table('family_group_members', fn (Blueprint $table) => $table->dropConstrainedForeignId('customer_id'));
    }
};
