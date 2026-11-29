<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            if (! Schema::hasColumn('devices', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('server_url');
            }
            if (! Schema::hasColumn('devices', 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }
            if (! Schema::hasColumn('devices', 'location_label')) {
                $table->string('location_label', 255)->nullable()->after('longitude');
            }
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $cols = array_filter(['latitude', 'longitude', 'location_label'], fn ($c) => Schema::hasColumn('devices', $c));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
