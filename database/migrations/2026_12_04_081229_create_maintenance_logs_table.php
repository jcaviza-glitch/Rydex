<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_logs', function (Blueprint $table) {
            $table->id();
            // A motorcycle can only be deleted when added by mistake; its logs go with it.
            $table->foreignId('motorcycle_id')->constrained()->cascadeOnDelete();
            $table->date('started_on');
            $table->date('completed_on')->nullable();
            $table->text('description');
            $table->decimal('cost', 10, 2)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['motorcycle_id', 'completed_on']);
            $table->index('started_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_logs');
    }
};
