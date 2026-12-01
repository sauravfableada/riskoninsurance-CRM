<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riskon_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained();
            $table->unsignedBigInteger('policy_id')->index();
            $table->date('incident_date');
            $table->string('reference')->nullable();
            $table->json('vehicle');
            $table->timestamps();
        });

        Schema::create('riskon_claim_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('riskon_claim_id')->constrained()->cascadeOnDelete();
            $table->date('entry_date');
            $table->date('received_date')->nullable();
            $table->date('submitted_date')->nullable();
            $table->string('status');
            $table->decimal('amount', 14, 2)->nullable();
            $table->text('notes')->nullable();
            $table->json('attachments');
            $table->timestamps();
            $table->index(['riskon_claim_id', 'entry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riskon_claim_entries');
        Schema::dropIfExists('riskon_claims');
    }
};
