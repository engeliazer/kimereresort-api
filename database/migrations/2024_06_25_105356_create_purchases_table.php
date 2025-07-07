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
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->string('batch_id',25); // Unique identifier for each batch
            $table->foreignId('vendor_id')->constrained('vendors')->onDelete('cascade');
            $table->foreignId('store_id')->constrained('service_centers')->onDelete('cascade');
            $table->string('purchase_reference')->nullable(); // Additional reference for the purchase
            $table->string('receipt_number')->nullable(); // Receipt number for the purchase
            $table->decimal('purchase_price', 10, 2);
//            $table->decimal('sell_price', 10, 2); // Sell price for the batch
            $table->integer('quantity');
            $table->timestamp('purchase_date');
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
        Schema::dropIfExists('purchases');
    }
};
