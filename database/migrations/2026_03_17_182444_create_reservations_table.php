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
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('customer_email')->index();
            $table->integer('people_count');
            $table->date('reservation_date'); // Removed redundant index, covered by compound index below
            $table->time('start_time');
            $table->time('end_time');
            // Adding location for direct query optimizations and grouping
            $table->foreignId('location_id')->constrained('locations');

            $table->timestamps();

            // Index for Phase 1 Optimization Query: filtering by date and optimizing joins
            $table->index(['reservation_date', 'location_id']);
        });

        Schema::table('reservation_table', function (Blueprint $table) {
            $table->foreign('reservation_id')->references('id')->on('reservations')->cascadeOnDelete();
            $table->foreign('table_id')->references('id')->on('tables')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reservation_table', function (Blueprint $table) {
            $table->dropForeign(['reservation_id']);
            $table->dropForeign(['table_id']);
        });

        Schema::dropIfExists('reservations');
    }
};
