<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * - created_by : pemilik konten (creator yang mengunggah lewat Creator Studio).
     *                nullOnDelete: jika akun creator dihapus, konten tetap ada tanpa pemilik.
     * - cover_path : path file cover di disk "public" (database hanya menyimpan path, bukan file-nya).
     */
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('is_available')
                ->constrained('users')->nullOnDelete();
            $table->string('cover_path')->nullable()->after('created_by');
        });
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropColumn('cover_path');
        });
    }
};
