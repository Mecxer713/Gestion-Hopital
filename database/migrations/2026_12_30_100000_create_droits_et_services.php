<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */


use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const NOUVEAUX = ['Directeur médical', 'Technicien de laboratoire', 'Radiologue', 'Responsable RH'];

    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            // Vide : rôle livré avec le logiciel. Sinon : rôle créé par cet hôpital.
            $table->foreignId('proprietaite_id')->nullable()->constrained('proprietaites')->cascadeOnDelete();
            $table->string('libelle')->nullable();
            $table->string('description')->nullable();
        });

        Schema::create('droits_accordes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->foreignId('role_id')->nullable()->constrained('roles')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('droit', 80);
            $table->boolean('accorde');
            $table->timestamps();
            $table->unique(['proprietaite_id', 'role_id', 'droit']);
            $table->unique(['proprietaite_id', 'user_id', 'droit']);
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->string('nom');
            $table->string('type', 40)->default('Clinique');
            $table->foreignId('responsable_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['proprietaite_id', 'nom']);
        });

        Schema::create('service_user', function (Blueprint $table) {
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->primary(['service_id', 'user_id']);
        });

        Schema::create('avenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaite_id')->constrained('proprietaites')->cascadeOnDelete();
            $table->morphs('sujet');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('auteur');
            $table->string('motif');
            $table->text('texte');
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        if (DB::table('roles')->exists()) {
            DB::table('roles')->insertOrIgnore(array_map(fn (string $nom) => ['name' => $nom, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()], self::NOUVEAUX));
        }
        app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        foreach (['notifications', 'avenants', 'service_user', 'services', 'droits_accordes'] as $table) {
            Schema::dropIfExists($table);
        }
        DB::table('roles')->whereNotNull('proprietaite_id')->orWhereIn('name', self::NOUVEAUX)->delete();
        Schema::table('roles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('proprietaite_id');
            $table->dropColumn(['libelle', 'description']);
        });
    }
};
