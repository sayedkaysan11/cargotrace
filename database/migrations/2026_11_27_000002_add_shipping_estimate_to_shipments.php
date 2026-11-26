<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->string('shipping_mode', 10)->default('air');
            $table->unsignedBigInteger('estimated_shipping_cost_idr')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->dropColumn(['shipping_mode', 'estimated_shipping_cost_idr']);
        });
    }
};
