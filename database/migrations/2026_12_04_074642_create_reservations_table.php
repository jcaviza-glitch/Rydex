<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 9)->unique();

            // restrictOnDelete: bikes and customers with history are never hard-deleted.
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('motorcycle_id')->constrained()->restrictOnDelete();

            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->index();
            $table->string('source', 20);

            $table->decimal('daily_rate', 10, 2);
            $table->unsignedSmallInteger('rental_days');
            $table->decimal('base_amount', 10, 2);

            $table->dateTime('checked_out_at')->nullable();
            $table->unsignedInteger('odometer_out')->nullable();
            $table->dateTime('returned_at')->nullable();
            $table->unsignedInteger('odometer_in')->nullable();
            $table->text('return_condition')->nullable();

            $table->unsignedSmallInteger('late_days')->default(0);
            $table->decimal('late_fee', 10, 2)->default(0);
            $table->decimal('damage_fee', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2);

            $table->text('cancelled_reason')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('checked_out_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['motorcycle_id', 'status', 'start_date', 'end_date']);
            $table->index(['status', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
