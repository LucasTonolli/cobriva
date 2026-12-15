<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // A specific Pix key for the charge (RN20). Null means the default key of the settings.
        Schema::table('charges', function (Blueprint $table) {
            $table->string('pix_key_type')->nullable();
            $table->string('pix_key', 77)->nullable();
        });

        // The type and the key are set together or not at all.
        DB::statement('ALTER TABLE charges ADD CONSTRAINT charges_pix_key_complete CHECK ((pix_key_type IS NULL) = (pix_key IS NULL))');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE charges DROP CONSTRAINT charges_pix_key_complete');

        Schema::table('charges', function (Blueprint $table) {
            $table->dropColumn(['pix_key_type', 'pix_key']);
        });
    }
};
