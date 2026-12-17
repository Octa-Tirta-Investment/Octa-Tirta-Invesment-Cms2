<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('person_placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->restrictOnDelete();
            $table->enum('group', ['management', 'expert', 'certified']);
            $table->json('position_title')->nullable();
            $table->unsignedTinyInteger('level')->default(1);
            $table->integer('sort_order')->default(0);
            $table->string('photo_override_path', 255)->nullable();
            $table->boolean('is_visible')->default(true);
            $table->timestamps();

            $table->unique(['person_id', 'group']);
            $table->index(['group', 'level', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('person_placements');
    }
};
