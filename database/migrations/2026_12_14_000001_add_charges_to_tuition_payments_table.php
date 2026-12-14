<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tuition_payments', function (Blueprint $table) {
            $table->unsignedInteger('portal_charge')->default(0);
            $table->unsignedInteger('paystack_surcharge')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('tuition_payments', function (Blueprint $table) {
            $table->dropColumn(['portal_charge', 'paystack_surcharge']);
        });
    }
};
