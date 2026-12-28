<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Sauvegarde PostgreSQL chiffrée. Le chiffrement utilise l'outil standard openssl :
 * un fichier se récupère même sans cette application (voir README).
 */
class SauvegardeService
{
    private const DOSSIER = 'sauvegardes';

    private const CHIFFREMENT = ['openssl', 'enc', '-aes-256-cbc', '-pbkdf2', '-iter', '600000', '-pass', 'env:SAUVEGARDE_CLE'];

    /** @return array{fichier: string, taille: int, distant: bool} */
    public function creer(): array
    {
        $this->exigerPostgres();
        $motDePasse = $this->motDePasse();
        $local = Storage::disk('local');
        $local->makeDirectory(self::DOSSIER);

        $fichier = self::DOSSIER . '/base-' . now()->format('Y-m-d_His') . '.dump.enc';
        $clair = $local->path($fichier . '.tmp');

        try {
            touch($clair);
            chmod($clair, 0600);
            $this->executer(['pg_dump', '--format=custom', '--no-owner', '--no-privileges', '--file=' . $clair, $this->base()], $this->acces());
            $this->executer([...self::CHIFFREMENT, '-salt', '-in', $clair, '-out', $local->path($fichier)], ['SAUVEGARDE_CLE' => $motDePasse]);
            chmod($local->path($fichier), 0600);
        } finally {
            @unlink($clair); // la copie en clair ne reste jamais sur le disque
        }

        if ($distant = $this->disqueDistant()) {
            $flux = $local->readStream($fichier);
            $copie = $distant->writeStream($fichier, $flux);
            is_resource($flux) && fclose($flux);
            if (! $copie || $distant->size($fichier) !== $local->size($fichier)) {
                throw new RuntimeException('La copie hors du serveur a échoué. La sauvegarde locale est conservée.');
            }
            $this->nettoyer($distant, config('sauvegarde.jours_distants'));
        }
        $this->nettoyer($local, config('sauvegarde.jours_locaux'));

        return ['fichier' => $fichier, 'taille' => $local->size($fichier), 'distant' => (bool) $distant];
    }

    /**
     * Restaure la dernière sauvegarde dans une base séparée, compte les lignes, puis la vide.
     * La base de travail n'est jamais touchée.
     *
     * @return array{fichier: string, lignes: array<string, int>}
     */
    public function tester(): array
    {
        $this->exigerPostgres();
        $motDePasse = $this->motDePasse();
        // On teste la copie distante quand elle existe : c'est elle qui servira en cas de panne.
        $disque = $this->disqueDistant() ?? Storage::disk('local');
        $fichier = collect($disque->files(self::DOSSIER))->filter(fn ($f) => $this->dateDe($f) !== null)->sort()->last()
            ?? throw new RuntimeException('Aucune sauvegarde à tester.');
        if ($this->dateDe($fichier)->lt(now()->subDays(2))) {
            throw new RuntimeException("La dernière sauvegarde a plus de deux jours : {$fichier}.");
        }

        $test = $this->base() . '_restauration';
        $chiffre = tempnam(sys_get_temp_dir(), 'sauv');
        $clair = tempnam(sys_get_temp_dir(), 'sauv');

        try {
            $sortie = fopen($chiffre, 'wb');
            stream_copy_to_stream($disque->readStream($fichier), $sortie);
            fclose($sortie);
            $this->executer([...self::CHIFFREMENT, '-d', '-in', $chiffre, '-out', $clair], ['SAUVEGARDE_CLE' => $motDePasse]);

            $this->viderBaseDeTest($test);
            $this->executer(['pg_restore', '--no-owner', '--no-privileges', '--exit-on-error', '--dbname=' . $test, $clair], $this->acces());

            $connexion = $this->connexion($test);
            $lignes = [];
            foreach (['proprietaites', 'users', 'patients', 'factures', 'paiements'] as $table) {
                $lignes[$table] = $connexion->table($table)->count();
            }
            if ($lignes['users'] === 0) {
                throw new RuntimeException('La sauvegarde restaurée ne contient aucun utilisateur.');
            }

            return ['fichier' => $fichier, 'lignes' => $lignes];
        } finally {
            @unlink($chiffre);
            @unlink($clair);
            rescue(fn () => $this->viderBaseDeTest($test), report: false); // pas de copie des dossiers laissée là
            DB::purge('restauration');
        }
    }

    private function viderBaseDeTest(string $test): void
    {
        if (! DB::selectOne('select 1 from pg_database where datname = ?', [$test])) {
            try {
                DB::statement('create database "' . str_replace('"', '""', $test) . '"');
            } catch (QueryException) {
                throw new RuntimeException("La base de test {$test} n'existe pas. Créez-la une fois, avec le compte de l'application comme propriétaire : createdb -O " . DB::connection()->getConfig('username') . " {$test}");
            }
        }
        $connexion = $this->connexion($test);
        // Dernière vérification avant d'effacer : ce n'est jamais la base de travail.
        if ($connexion->scalar('select current_database()') !== $test) {
            throw new RuntimeException('Connexion inattendue : test de restauration abandonné.');
        }
        $connexion->unprepared('drop schema if exists public cascade; create schema public');
    }

    private function connexion(string $base): Connection
    {
        config(['database.connections.restauration' => [...DB::connection()->getConfig(), 'name' => 'restauration', 'database' => $base]]);
        DB::purge('restauration');

        return DB::connection('restauration');
    }

    private function nettoyer(Filesystem $disque, int $jours): void
    {
        foreach ($disque->files(self::DOSSIER) as $fichier) {
            $date = $this->dateDe($fichier);
            if ($date && $date->lt(now()->subDays(max(1, $jours)))) {
                $disque->delete($fichier);
            }
        }
    }

    /** Seuls les fichiers écrits par ce service ont une date ; les autres sont ignorés. */
    private function dateDe(string $fichier): ?Carbon
    {
        return preg_match('/\/base-(\d{4}-\d{2}-\d{2}_\d{6})\.dump\.enc$/', $fichier, $m)
            ? Carbon::createFromFormat('Y-m-d_His', $m[1])
            : null;
    }

    private function disqueDistant(): ?Filesystem
    {
        $nom = config('sauvegarde.disque_distant');

        return $nom ? Storage::disk($nom) : null;
    }

    private function motDePasse(): string
    {
        $motDePasse = (string) config('sauvegarde.mot_de_passe');
        if (strlen($motDePasse) < 16) {
            throw new RuntimeException('SAUVEGARDE_MOT_DE_PASSE doit contenir au moins 16 caractères.');
        }

        return $motDePasse;
    }

    private function exigerPostgres(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('La sauvegarde automatique concerne PostgreSQL seulement.');
        }
    }

    private function base(): string
    {
        return DB::connection()->getDatabaseName();
    }

    /** Accès transmis par l'environnement : le mot de passe n'apparaît pas dans la liste des processus. */
    private function acces(): array
    {
        $c = DB::connection()->getConfig();

        return array_filter([
            'PGHOST' => $c['host'] ?? null, 'PGPORT' => (string) ($c['port'] ?? ''), 'PGUSER' => $c['username'] ?? null,
            'PGPASSWORD' => $c['password'] ?? null, 'PGSSLMODE' => $c['sslmode'] ?? null,
        ]);
    }

    private function executer(array $commande, array $environnement): void
    {
        $resultat = Process::env($environnement)->timeout(3600)->run($commande);
        if ($resultat->failed()) {
            throw new RuntimeException("{$commande[0]} a échoué : " . Str::limit(trim($resultat->errorOutput()), 500));
        }
    }
}
