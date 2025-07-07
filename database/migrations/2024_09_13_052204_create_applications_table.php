<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->enum('category', ['PURCHASE']);
            $table->foreignId('store_id')->constrained('service_centers')->onDelete('cascade');
            $table->float('amount');
            $table->text('description');
            $table->enum('status', ['APPLIED', 'APPROVED', 'REJECTED', 'CANCELLED'])->default('APPLIED');
            $table->foreignId('applicant_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->integer('updated_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
