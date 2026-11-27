<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('title')->unique();          // judul tidak boleh duplikat
            $table->string('type', 20);                 // anime | drama | manga | light_novel
            $table->string('genre', 100);
            $table->unsignedSmallInteger('release_year');
            $table->decimal('rating', 3, 1)->default(0);
            $table->string('creator')->nullable();      // studio / penulis
            $table->unsignedSmallInteger('episodes')->nullable();  // untuk anime & drama
            $table->unsignedSmallInteger('chapters')->nullable();  // untuk manga & light novel
            $table->text('synopsis')->nullable();
            $table->boolean('is_available')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
