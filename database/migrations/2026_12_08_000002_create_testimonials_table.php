<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $mediaTable = app(config('curator.model'))->getTable();

        Schema::create('testimonials', function (Blueprint $table) use ($mediaTable) {
            $table->id();
            $table->string('author_name');
            $table->foreignId('customer_logo_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->foreignId('project_id')->nullable()->index()->constrained()->nullOnDelete();
            $table->json('position');
            $table->foreignId('avatar_media_id')->nullable()->index()->constrained($mediaTable)->nullOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->json('body');
            $table->unsignedInteger('order_column')->default(0);
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->index(['is_active', 'order_column']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimonials');
    }
};
