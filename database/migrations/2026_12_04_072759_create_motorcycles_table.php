<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('motorcycles', function (Blueprint $table) {
            $table->id();
            $table->string('plate_number', 12)->unique();
            $table->string('brand', 50);
            $table->string('model', 80);
            $table->unsignedSmallInteger('year');
            $table->string('type', 20)->index();
            $table->string('color', 30);
            $table->unsignedSmallInteger('engine_cc');
            $table->decimal('daily_rate', 10, 2);
            $table->string('status', 20)->default('available')->index();
            $table->string('photo_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('motorcycles');
    }
};
