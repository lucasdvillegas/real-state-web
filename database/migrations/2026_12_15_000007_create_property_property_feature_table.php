<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('property_property_feature', function (Blueprint $table) {
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('property_feature_code');
            $table->string('value');

            $table->primary(['property_id', 'property_feature_code']);
            $table->foreign('property_feature_code')->references('code')->on('property_features')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_property_feature');
    }
};
