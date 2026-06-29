<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dentist_speciality', function (Blueprint $table) {
            $table->foreignId('dentist_id')->constrained('dentists')->cascadeOnDelete();
            $table->foreignId('speciality_id')->constrained('specialities')->cascadeOnDelete();
            $table->primary(['dentist_id', 'speciality_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dentist_speciality');
    }
};
