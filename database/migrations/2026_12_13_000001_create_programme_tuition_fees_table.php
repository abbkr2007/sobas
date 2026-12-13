<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programme_tuition_fees', function (Blueprint $table) {
            $table->id();
            $table->string('programme')->unique();
            $table->unsignedInteger('amount')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programme_tuition_fees');
    }
};
