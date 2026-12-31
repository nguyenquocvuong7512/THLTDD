<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('book_reviews')) {
            Schema::create('book_reviews', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('book_id');
                $table->unsignedBigInteger('user_id');
                $table->unsignedTinyInteger('rating');
                $table->text('comment')->nullable();
                $table->string('image_url', 500)->nullable();
                $table->string('approval_status', 20)->default('PENDING');
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamps();

                $table->index(['book_id', 'approval_status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('book_reviews');
    }
};
