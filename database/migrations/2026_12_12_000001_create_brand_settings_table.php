<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brand_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('tagline', 200)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->string('theme_preset', 30)->default('matcha');
            $table->string('currency_symbol', 10)->default('Rp');
            $table->decimal('tax_rate', 5, 2)->default(10.00);
            $table->decimal('service_charge_rate', 5, 2)->default(5.00);
            $table->string('footer_note', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_settings');
    }
};
