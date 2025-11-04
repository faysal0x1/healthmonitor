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
        Schema::create('health_metrics', function (Blueprint $table) {
            $table->id();
            $table->string('metric_name')->index();
            $table->string('metric_type'); // gauge, counter, histogram
            $table->decimal('value', 15, 4);
            $table->json('labels')->nullable();
            $table->timestamp('recorded_at');
            $table->timestamps();

            $table->index(['metric_name', 'recorded_at']);
            $table->index(['metric_type', 'recorded_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('health_metrics');
    }
};
