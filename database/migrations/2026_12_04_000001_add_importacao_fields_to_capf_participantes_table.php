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
        Schema::table('capf_participantes', function (Blueprint $table) {
            $table->boolean('importado')->default(false)->after('aceite_termos_em');
            $table->timestamp('importado_em')->nullable()->after('importado');
            $table->foreignId('importado_por_user_id')
                ->nullable()
                ->after('importado_em')
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('importado_evento_id')
                ->nullable()
                ->after('importado_por_user_id')
                ->constrained('eventos')
                ->nullOnDelete();
            $table->foreignId('participante_id')
                ->nullable()
                ->after('importado_evento_id')
                ->constrained('participantes')
                ->nullOnDelete();

            $table->index('importado');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('capf_participantes', function (Blueprint $table) {
            $table->dropIndex(['importado']);
            $table->dropConstrainedForeignId('participante_id');
            $table->dropConstrainedForeignId('importado_evento_id');
            $table->dropConstrainedForeignId('importado_por_user_id');
            $table->dropColumn(['importado', 'importado_em']);
        });
    }
};
