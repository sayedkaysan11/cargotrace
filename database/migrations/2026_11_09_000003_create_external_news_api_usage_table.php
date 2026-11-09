<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('external_news_api_usage', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 40);
            $table->date('usage_date');
            $table->unsignedSmallInteger('requests')->default(0);
            $table->timestamps();

            $table->unique(['provider', 'usage_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('external_news_api_usage');
    }
};
