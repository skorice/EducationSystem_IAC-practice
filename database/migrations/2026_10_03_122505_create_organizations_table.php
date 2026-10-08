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
        Schema::create('organizations', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');

            $table->string('short_name')->nullable();

            $table->string('inn', 20)->nullable()->unique();
            $table->string('kpp', 20)->nullable()->unique();
            $table->string('ogrn', 20)->nullable()->unique();

            $table->text('legal_address')->nullable();
            $table->text('actual_address')->nullable();

            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();

            $table->string('contact_person')->nullable();
            $table->string('contact_person_position')->nullable();

            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('organizations');
    }
};
