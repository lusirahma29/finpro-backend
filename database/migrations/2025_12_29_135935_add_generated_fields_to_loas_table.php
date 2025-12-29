<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loas', function (Blueprint $table) {
            $table->string('nomor_surat')->nullable()->after('aktivitas');
            $table->string('generated_file_path')->nullable()->after('nomor_surat');
            $table->foreignId('admin_id')->nullable()->after('status_id')->constrained('users')->onDelete('set null');
            $table->text('admin_notes')->nullable()->after('admin_id');
            $table->timestamp('signed_at')->nullable()->after('admin_notes');
        });
    }

    public function down(): void
    {
        Schema::table('loas', function (Blueprint $table) {
            $table->dropForeign(['admin_id']);
            $table->dropColumn(['nomor_surat', 'generated_file_path', 'admin_id', 'admin_notes', 'signed_at']);
        });
    }
};
