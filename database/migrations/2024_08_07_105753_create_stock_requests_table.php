<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stock_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_store_id')->constrained('service_centers')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->foreignId('to_store_id')->constrained('service_centers')->onDelete('cascade');
            $table->decimal('quantity');
            $table->unique(['from_store_id', 'to_store_id'], 'unique_from_to_stores');
            $table->enum('status', ['PENDING', 'CANCELLED','REJECTED', 'PROCESSED'])->default('PENDING');
            $table->integer('processed_by')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->text('description');
            $table->text('process_comments')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('cascade');
            $table->timestamps();
        });

        DB::statement('alter table stock_requests add constraint chk_store_ids check (from_store_id <> to_store_id)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('alter table stock_requests drop constrainT chk_store_ids');
        Schema::dropIfExists('stock_requests');
    }
};
