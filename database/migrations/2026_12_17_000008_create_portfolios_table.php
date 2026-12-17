<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portfolios', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 160)->unique();
            $table->json('title');
            $table->json('category');
            $table->json('summary');
            $table->json('blocks')->nullable();
            $table->string('client', 150)->nullable();
            $table->string('location', 150)->nullable();
            $table->string('capacity', 150)->nullable();
            $table->smallInteger('year')->nullable();
            $table->string('cover_path', 255)->nullable();
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->boolean('is_featured')->default(false);
            $table->integer('sort_order')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portfolios');
    }
};
