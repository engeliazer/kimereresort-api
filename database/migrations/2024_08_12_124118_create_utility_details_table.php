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
        Schema::create('utility_details', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('utility_id');
            $table->foreign('utility_id')->references('id')->on('utilities')->onDelete('cascade');
            $table->date('expense_date');
            $table->decimal('amount', 10, 4);
            $table->unsignedBigInteger('created_by');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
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
        Schema::dropIfExists('utility_details');
    }
};
