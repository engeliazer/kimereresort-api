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
        Schema::create('lease_space_daily_statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lease_space_id')->constrained('lease_spaces'); // Space being booked
            $table->date('status_date'); // Booking start date
            $table->enum('status', ['AVAILABLE','BOOKED','CHECKED IN','CLEANING','UNDER MAINTENANCE'])->default('AVAILABLE'); // Total price for the booking
            $table->enum('is_current', [0,1])->default(1); // Total price for the booking
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lease_space_daily_statuses');
    }
};
