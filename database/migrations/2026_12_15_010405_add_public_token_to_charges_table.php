<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            $table->string('public_token', 64)->nullable();
        });

        // Charges created before the public page get their token now (RN19).
        DB::table('charges')->whereNull('public_token')->orderBy('id')->each(function (object $charge): void {
            DB::table('charges')->where('id', $charge->id)->update(['public_token' => Str::random(48)]);
        });

        Schema::table('charges', function (Blueprint $table) {
            $table->string('public_token', 64)->nullable(false)->change();
            $table->unique('public_token');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('charges', function (Blueprint $table) {
            $table->dropUnique(['public_token']);
            $table->dropColumn('public_token');
        });
    }
};
