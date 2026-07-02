<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('suggestion_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained()->cascadeOnDelete();
            $table->string('trigger_type'); // e.g., 'diagnosis', 'symptom'
            $table->string('trigger_value'); // e.g., 'Diabetes', 'Headache'
            $table->string('suggestion_type'); // e.g., 'medication', 'investigation'
            $table->json('suggestion_data'); // array of medication IDs or investigation names
            $table->timestamps();

            // A doctor shouldn't have identical trigger rules
            $table->unique(['doctor_id', 'trigger_type', 'trigger_value', 'suggestion_type'], 'doctor_suggestion_rule_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('suggestion_rules');
    }
};
