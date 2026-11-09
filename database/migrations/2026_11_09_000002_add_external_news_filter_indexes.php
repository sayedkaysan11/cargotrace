<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('external_news_articles', function (Blueprint $table) {
            $table->index(['category', 'published_at'], 'external_news_category_published_index');
            $table->index(['source', 'published_at'], 'external_news_source_published_index');
        });
    }

    public function down(): void
    {
        Schema::table('external_news_articles', function (Blueprint $table) {
            $table->dropIndex('external_news_category_published_index');
            $table->dropIndex('external_news_source_published_index');
        });
    }
};
