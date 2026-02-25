<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_resource', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resource_id')->constrained('resources')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('resource_categories')->cascadeOnDelete();
            $table->boolean('is_featured')->default(false);
            $table->timestamps();

            $table->unique(['resource_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_resource');
    }
};
