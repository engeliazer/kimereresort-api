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
        Schema::create('subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('name',100);
            $table->string('email',100)->nullable();
            $table->string('phone',15);
            $table->string('contact_person_name',100);
            $table->string('contact_person_phone',15);
            $table->string('contact_person_email',100)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users'); // Add the created_by field
            $table->foreignId('updated_by')->nullable()->constrained('users'); // Add the updated_by field
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscribers');
    }
};
