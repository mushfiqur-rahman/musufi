<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('title', 150);
            // The question the post answers, in one short paragraph. Shown first, and what assistants quote.
            $table->string('answer', 500)->nullable();
            $table->text('body');
            $table->string('image_path')->nullable();
            $table->string('art', 20)->nullable();
            $table->string('author', 80)->nullable();
            // Products of this category are shown under the post.
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('meta_title', 70)->nullable();
            $table->string('meta_description', 170)->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['is_published', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
