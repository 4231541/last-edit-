<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            // Link patient record to a user account (nullable — clinic-created patients have no account)
            $table->foreignId('user_id')->nullable()->after('id')
                ->constrained('users')->nullOnDelete();

            // Medical profile fields for the patient portal
            $table->string('blood_type', 10)->nullable()->after('gender');
            $table->text('chronic_diseases')->nullable()->after('blood_type');
            $table->text('allergies')->nullable()->after('chronic_diseases');
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn(['user_id', 'blood_type', 'chronic_diseases', 'allergies']);
        });
    }
};
