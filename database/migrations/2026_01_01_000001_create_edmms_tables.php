<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('divisions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 100)->unique('uq_divisions_name');
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('division_id')->nullable()->index('idx_employees_division');
            $table->string('employee_code', 30)->nullable()->unique('uq_employees_code');
            $table->string('full_name', 100)->index('idx_employees_name');
            $table->string('position', 100)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('photo', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('division_id', 'fk_employees_division')
                ->references('id')
                ->on('divisions')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('devices', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('employee_id')->nullable()->index('idx_devices_employee');
            $table->char('agent_uuid', 36)->unique('uq_devices_uuid');
            $table->string('api_token', 64)->unique('uq_devices_token');
            $table->string('hostname', 150)->index('idx_devices_hostname');
            $table->string('computer_name', 150)->nullable();
            $table->string('mac_address', 17)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('public_ip', 45)->nullable();
            $table->string('os_name', 100)->nullable();
            $table->string('os_version', 100)->nullable();
            $table->string('os_build', 50)->nullable();
            $table->string('serial_number', 100)->nullable();
            $table->string('agent_version', 20)->nullable();
            $table->enum('status', ['online', 'offline'])->default('offline')->index('idx_devices_status');
            $table->dateTime('last_seen_at')->nullable();
            $table->dateTime('registered_at')->useCurrent();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('employee_id', 'fk_devices_employee')
                ->references('id')
                ->on('employees')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('device_hardware', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('device_id')->unique('uq_hardware_device');
            $table->string('cpu_model', 150)->nullable();
            $table->unsignedSmallInteger('cpu_cores')->nullable();
            $table->unsignedSmallInteger('cpu_threads')->nullable();
            $table->unsignedInteger('ram_total_mb')->nullable();
            $table->decimal('disk_total_gb', 10, 2)->nullable();
            $table->string('gpu_model', 150)->nullable();
            $table->string('motherboard', 150)->nullable();
            $table->string('bios_version', 100)->nullable();
            $table->string('monitor_info', 255)->nullable();
            $table->string('printer_info', 255)->nullable();
            $table->dateTime('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('device_id', 'fk_hardware_device')
                ->references('id')
                ->on('devices')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('device_monitoring', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('device_id');
            $table->decimal('cpu_usage', 5, 2)->nullable();
            $table->decimal('ram_usage', 5, 2)->nullable();
            $table->decimal('disk_usage', 5, 2)->nullable();
            $table->decimal('network_upload_kbps', 10, 2)->nullable();
            $table->decimal('network_download_kbps', 10, 2)->nullable();
            $table->decimal('internet_speed_mbps', 10, 2)->nullable();
            $table->unsignedTinyInteger('battery_percent')->nullable();
            $table->decimal('temperature_c', 5, 2)->nullable();
            $table->string('user_login', 100)->nullable();
            $table->unsignedBigInteger('uptime_seconds')->nullable();
            $table->dateTime('recorded_at')->useCurrent();

            $table->index(['device_id', 'recorded_at'], 'idx_monitoring_device_time');
            $table->foreign('device_id', 'fk_monitoring_device')
                ->references('id')
                ->on('devices')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('device_processes', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('device_id');
            $table->unsignedInteger('pid')->nullable();
            $table->string('name', 200)->nullable();
            $table->decimal('cpu_percent', 5, 2)->nullable();
            $table->decimal('ram_mb', 10, 2)->nullable();
            $table->dateTime('recorded_at')->useCurrent();

            $table->index(['device_id', 'recorded_at'], 'idx_processes_device_time');
            $table->foreign('device_id', 'fk_processes_device')
                ->references('id')
                ->on('devices')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('device_screenshots', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('device_id');
            $table->string('file_path', 255);
            $table->dateTime('captured_at')->useCurrent();

            $table->index(['device_id', 'captured_at'], 'idx_screenshots_device_time');
            $table->foreign('device_id', 'fk_screenshots_device')
                ->references('id')
                ->on('devices')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('device_software', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('device_id')->index('idx_software_device');
            $table->string('name', 200)->index('idx_software_name');
            $table->string('version', 100)->nullable();
            $table->string('publisher', 150)->nullable();
            $table->date('install_date')->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('device_id', 'fk_software_device')
                ->references('id')
                ->on('devices')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('device_id')->index('idx_alerts_device');
            $table->string('alert_type', 50);
            $table->string('message', 500);
            $table->enum('severity', ['info', 'warning', 'critical'])->default('warning');
            $table->boolean('is_resolved')->default(false)->index('idx_alerts_resolved');
            $table->dateTime('resolved_at')->nullable();
            $table->dateTime('created_at')->useCurrent();

            $table->foreign('device_id', 'fk_alerts_device')
                ->references('id')
                ->on('devices')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('commands', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('device_id');
            $table->unsignedInteger('user_id')->nullable()->index('idx_commands_user');
            $table->enum('command_type', ['restart', 'shutdown', 'sleep', 'lock', 'logoff', 'message']);
            $table->string('payload', 500)->nullable();
            $table->enum('status', ['pending', 'sent', 'executed', 'failed'])->default('pending');
            $table->string('result_message', 500)->nullable();
            $table->dateTime('created_at')->useCurrent();
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('executed_at')->nullable();

            $table->index(['device_id', 'status'], 'idx_commands_device_status');
            $table->foreign('device_id', 'fk_commands_device')
                ->references('id')
                ->on('devices')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('user_id', 'fk_commands_user')
                ->references('id')
                ->on('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('user_id')->nullable()->index('idx_activity_user');
            $table->unsignedInteger('device_id')->nullable()->index('idx_activity_device');
            $table->string('action', 150);
            $table->string('description', 500)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->dateTime('created_at')->useCurrent()->index('idx_activity_created');

            $table->foreign('device_id', 'fk_activity_device')
                ->references('id')
                ->on('devices')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('user_id', 'fk_activity_user')
                ->references('id')
                ->on('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('commands');
        Schema::dropIfExists('alerts');
        Schema::dropIfExists('device_software');
        Schema::dropIfExists('device_screenshots');
        Schema::dropIfExists('device_processes');
        Schema::dropIfExists('device_monitoring');
        Schema::dropIfExists('device_hardware');
        Schema::dropIfExists('devices');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('divisions');
    }
};
