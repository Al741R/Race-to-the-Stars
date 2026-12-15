<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mission_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nasa_id');
            $table->string('title');
            $table->string('thumb_url', 1024)->nullable();
            $table->string('image_url', 1024)->nullable();
            $table->string('date_created', 10)->nullable();
            $table->string('chapter')->nullable();
            $table->text('note')->nullable();
            $table->unsignedTinyInteger('rating')->default(3);
            $table->timestamp('missing_since')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'nasa_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mission_logs');
    }
};
