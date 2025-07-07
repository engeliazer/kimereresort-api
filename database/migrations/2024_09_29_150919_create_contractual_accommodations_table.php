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
        Schema::create('contractual_accommodations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('service_centers')->onDelete('cascade');
            $table->foreignId('company_id')->nullable()->constrained('companies')->onDelete('cascade');
            $table->string('contract_name');
            $table->text('description');
            $table->text('contract_attachment');
            $table->date('contract_rate');
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status',['ACTIVE','EXPIRED','TERMINATED','SUSPENDED','CANCELLED','PENDING','VERIFIED']);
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
        Schema::dropIfExists('contractual_accommodations');
    }
};
