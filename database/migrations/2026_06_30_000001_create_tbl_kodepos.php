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
        Schema::create('tbl_kodepos', function (Blueprint $table) {
            $table->integer('id', true); // Auto-increment PRIMARY KEY
            $table->string('kelurahan', 100);
            $table->string('name', 100)->comment('KECAMATAN');
            $table->string('city', 100)->comment('KOTAKAB');
            $table->string('province', 100);
            $table->string('kodepos', 5);
            $table->string('prov_id', 3)->nullable();
            $table->string('city_id', 3)->nullable();
            $table->timestamps(); // Otomatis membuat created_at dan updated_at (timestamp)

            // Definisi Index (KEY)
            $table->index('kodepos', 'ixkodepos');
            $table->index('province', 'ixprovinsi');
            $table->index('city', 'ixkabupaten');
            $table->index('name', 'ixkecamatan');
            $table->index('kelurahan', 'ixkelurahan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tbl_kodepos');
    }
};