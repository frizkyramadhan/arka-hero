<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('flight_request_issuances', function (Blueprint $table) {
            $table->string('invoice_number', 100)->nullable()->after('notes');
            $table->date('invoice_date')->nullable()->after('invoice_number');
        });
    }

    public function down(): void
    {
        Schema::table('flight_request_issuances', function (Blueprint $table) {
            $table->dropColumn(['invoice_number', 'invoice_date']);
        });
    }
};
