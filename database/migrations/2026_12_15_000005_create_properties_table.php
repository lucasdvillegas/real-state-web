<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('title')->unique();
            $table->string('slug')->unique();
            $table->text('description');
            $table->string('address');
            $table->decimal('price', 12, 2);
            $table->string('property_type_code');
            $table->string('operation_type_code');
            $table->string('currency_code', 10);
            $table->string('status_code');
            $table->timestamps();

            $table->foreign('property_type_code')->references('code')->on('property_types')->restrictOnDelete();
            $table->foreign('operation_type_code')->references('code')->on('operation_types')->restrictOnDelete();
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
            $table->foreign('status_code')->references('code')->on('property_statuses')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
