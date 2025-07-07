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
        Schema::create('hm_booking_deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('stock_sessions')->onDelete('cascade');
            $table->foreignId('booking_id')->constrained('hm_bookings')->onDelete('cascade');
            $table->string('guest_name');
            $table->decimal('amount', 10, 2);
            $table->decimal('total_amount', 10, 2);
            $table->enum('payment_method', ['cash', 'card', 'mobile']);
            $table->text('description')->nullable();
            $table->enum('status', ['pending', 'allocated'])->default('pending');
            $table->foreignId('received_by')->constrained('users')->onDelete('cascade');
            $table->timestamp('received_date')->useCurrent();
            $table->foreignId('allocated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('allocation_date')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();

            // Indexes for better performance
            $table->index(['booking_id', 'status']);
            $table->index(['session_id', 'status']);
            $table->index(['received_by', 'received_date']);
            $table->index(['allocated_by', 'allocation_date']);
            $table->index(['payment_method', 'status']);
            $table->index(['guest_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hm_booking_deposits');
    }
}; 