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
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();

            $table->enum('bookable_type', ['doctor', 'center']);
            $table->unsignedBigInteger('bookable_id');

            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('doctor_time_slot_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('center_time_slot_id')->nullable()->constrained()->nullOnDelete();

            $table->date('booking_date');
            $table->time('booking_time');
            $table->string('visit_type')->nullable();
            $table->enum('status', ['pending', 'confirmed', 'cancelled', 'completed', 'rejected'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['bookable_type', 'bookable_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
