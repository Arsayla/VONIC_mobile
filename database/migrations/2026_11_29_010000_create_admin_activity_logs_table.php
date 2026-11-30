<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_activity_logs', function (Blueprint $table) {
            $table->id('id_log');
            $table->unsignedBigInteger('id_user')->nullable()->index();
            $table->string('admin_code', 20)->index();
            $table->string('log_code', 30)->index();
            $table->string('admin_name', 150);
            $table->string('admin_email', 150)->nullable();
            $table->string('action', 80);
            $table->text('description');
            $table->string('status', 40)->default('Tersimpan');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_activity_logs');
    }
};
