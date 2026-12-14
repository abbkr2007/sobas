<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tuition_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('programme');
            $table->string('email');
            $table->unsignedBigInteger('tuition_amount');
            $table->unsignedTinyInteger('instalment');
            $table->unsignedBigInteger('amount');
            $table->string('currency', 3);
            $table->string('reference')->unique();
            $table->string('transaction_id')->nullable()->unique();
            $table->string('status')->default('pending');
            $table->string('authorization_url', 512);
            $table->timestamps();
            $table->index(['application_id', 'instalment', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tuition_payments');
    }
};
