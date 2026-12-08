<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table): void {
            $table->string('serial_number_modem', 50)->nullable()->unique()->after('store_code');
            $table->string('mac_address', 17)->nullable()->unique()->after('imei');
        });
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table): void {
            $table->dropUnique(['serial_number_modem']);
            $table->dropUnique(['mac_address']);
            $table->dropColumn(['serial_number_modem', 'mac_address']);
        });
    }
};
