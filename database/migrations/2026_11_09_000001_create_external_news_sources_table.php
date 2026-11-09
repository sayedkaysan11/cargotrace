<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_news_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('type', 10);
            $table->text('endpoint');
            $table->boolean('is_active')->default(true);
            $table->string('status', 20)->default('pending');
            $table->dateTime('last_synced_at')->nullable();
            $table->unsignedInteger('articles_imported')->default(0);
            $table->string('last_error')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_news_sources');
    }
};
