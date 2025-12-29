<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('moas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('original_filename'); // Nama file asli
            $table->string('file_path'); // Path file yang diupload
            $table->string('signed_file_path')->nullable(); // Path file setelah ditandatangani
            $table->text('keterangan')->nullable();
            $table->foreignId('status_id')
                ->nullable()
                ->constrained('statuses')
                ->onDelete('restrict');
            $table->foreignId('admin_id')->nullable()->constrained('users')->onDelete('set null'); // Admin yang handle
            $table->text('admin_notes')->nullable(); // Catatan dari admin
            $table->timestamp('signed_at')->nullable(); // Waktu ditandatangani
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('moas');
    }
};
