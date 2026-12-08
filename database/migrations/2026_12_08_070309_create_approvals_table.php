<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->cascadeOnDelete();
            // terima_pesanan, konfirmasi_lunas, beri_diskon, batalkan_pesanan
            $table->string('action');
            $table->text('summary');                       // ringkasan yang dikirim ke pemilik
            $table->json('payload')->nullable();           // data detail aksi
            $table->string('status')->default('menunggu'); // menunggu, disetujui, ditolak
            $table->string('decided_via')->nullable();     // whatsapp / dashboard
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approvals');
    }
};