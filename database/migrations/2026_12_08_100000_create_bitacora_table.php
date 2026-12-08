<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bitácora de movimientos: quién hizo qué y cuándo (solo la ve el SuperAdmin).
     * Los registros se guardan para siempre; no se editan ni se borran desde el sistema.
     */
    public function up(): void
    {
        Schema::create('bitacora', function (Blueprint $table) {
            $table->id('idbitacora');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // null = Sistema (Cajas/SUGA)
            $table->string('usuario', 255);              // Nombre al momento del movimiento (por si cambia después)
            $table->string('modulo', 60);                // Alumnos, Talleres, Inscripciones...
            $table->string('accion', 60);                // Registró, Editó, Dio de baja, Descargó...
            $table->unsignedBigInteger('registro_id')->nullable(); // ID del registro afectado
            $table->string('descripcion', 500);          // Ej. "JUAN PÉREZ LÓPEZ en PINTURA"
            $table->json('cambios')->nullable();         // [{campo, antes, despues}, ...]
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at');
            $table->index(['modulo', 'registro_id']);
            $table->index('accion');
            $table->index('usuario'); // Filtro "Usuario" de la vista (busca por nombre)
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bitacora');
    }
};
