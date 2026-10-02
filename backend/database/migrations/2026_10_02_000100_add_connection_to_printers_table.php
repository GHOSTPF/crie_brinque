<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('printers', function (Blueprint $table) {
            // App\Enums\PrinterConnectionType
            $table->string('connection_type', 30)->default('manual')->after('notes');
            $table->string('host', 255)->nullable()->after('connection_type');
            $table->unsignedInteger('port')->nullable()->after('host');
            $table->string('serial_number', 60)->nullable()->after('port');
            // Access code / check code / API key — criptografado (cast "encrypted").
            $table->text('access_code')->nullable()->after('serial_number');

            // Última leitura da impressora (PrinterSnapshot::toArray).
            $table->json('last_status')->nullable()->after('access_code');
            $table->timestamp('last_seen_at')->nullable()->after('last_status');
            $table->string('last_error', 255)->nullable()->after('last_seen_at');
        });
    }

    public function down(): void
    {
        Schema::table('printers', function (Blueprint $table) {
            $table->dropColumn([
                'connection_type', 'host', 'port', 'serial_number', 'access_code',
                'last_status', 'last_seen_at', 'last_error',
            ]);
        });
    }
};
