<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * entra_oid: ID fijo de la persona en Microsoft Entra (claim "oid"). Se guarda en el primer inicio de sesión;
     *            después se busca por aquí aunque cambie su correo.
     * rol:       1 = SuperAdmin, 2 = Administrador (ver constantes en App\Models\User). Se toma de los
     *            App roles de Entra en cada inicio de sesión.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->uuid('entra_oid')->nullable()->unique()->after('email');
            $table->unsignedTinyInteger('rol')->default(2)->after('entra_oid');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['entra_oid']);
            $table->dropColumn(['entra_oid', 'rol']);
        });
    }
};
