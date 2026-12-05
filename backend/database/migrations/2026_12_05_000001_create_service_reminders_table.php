<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_reminders', function (Blueprint $table) {
            $table->id();

            // Pemilik pengingat. Hilang pemilik, hilang pengingat.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Acuan pengingat: satu catatan servis. Batasan UNIQUE di bawah
            // menjaga agar satu catatan tidak punya dua pengingat, bahkan
            // ketika dua permintaan datang bersamaan.
            $table->foreignId('service_log_id')->constrained()->cascadeOnDelete();
            $table->unique('service_log_id');

            $table->date('due_date');
            $table->enum('status', ['aktif', 'selesai'])->default('aktif');
            $table->string('note', 150)->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();

            // Mempercepat daftar pengingat aktif milik satu pengguna.
            $table->index(['user_id', 'status', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_reminders');
    }
};
