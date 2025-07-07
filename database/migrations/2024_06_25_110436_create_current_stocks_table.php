<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('current_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->string('batch_id',25);
            $table->decimal('quantity', 10, 2);
            $table->decimal('purchase_price', 10, 2);
            $table->decimal('max_discount', 10, 2);
            $table->integer('taxable')->default(0);
            $table->decimal('tax_rate', 10, 2)->default(0);
            $table->enum('status', ['ACTIVE', 'INACTIVE'])->default('ACTIVE');
            $table->foreignId('store_id')->constrained('service_centers')->onDelete('cascade');
            $table->foreignId('created_by')->constrained('users'); // Assuming 'users' is the table name for your users
            $table->foreignId('updated_by')->nullable()->constrained('users'); // Assuming 'users' is the table name for your users
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('current_stocks');
    }
};
