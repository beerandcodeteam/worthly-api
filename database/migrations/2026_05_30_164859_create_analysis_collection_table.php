<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analysis_collection', function (Blueprint $table) {
            $table->id();
            $table->foreignId('collection_id')->constrained('collections')->cascadeOnDelete();
            $table->foreignId('analysis_id')->constrained('analyses')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['collection_id', 'analysis_id'], 'analysis_collection_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analysis_collection');
    }
};
