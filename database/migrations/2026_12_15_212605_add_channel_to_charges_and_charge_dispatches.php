<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations. Existing charges and attempts were all WhatsApp.
     */
    public function up(): void
    {
        // The channel chosen for the charge (RN16).
        Schema::table('charges', function (Blueprint $table) {
            $table->string('channel', 20)->default('whatsapp')->after('contact_id');
        });

        // The channel used in each attempt, kept even if the charge changes.
        Schema::table('charge_dispatches', function (Blueprint $table) {
            $table->string('channel', 20)->default('whatsapp')->after('charge_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('charge_dispatches', function (Blueprint $table) {
            $table->dropColumn('channel');
        });

        Schema::table('charges', function (Blueprint $table) {
            $table->dropColumn('channel');
        });
    }
};
