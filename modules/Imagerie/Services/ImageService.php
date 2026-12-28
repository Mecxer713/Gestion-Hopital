<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Imagerie\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Imagerie\Models\DemandeImagerie;
use Modules\Imagerie\Models\ImageImagerie;

/** Les fichiers restent sur le disque privé : ils ne sortent que par une page qui vérifie les droits. */
class ImageService
{
    private const MIMES = ['image/jpeg' => ['image', 'jpg'], 'image/png' => ['image', 'png'], 'application/pdf' => ['pdf', 'pdf']];

    /** @param  array<int, UploadedFile>  $fichiers */
    public function ajouter(DemandeImagerie $demande, array $fichiers, User $user): void
    {
        $types = array_map($this->reconnaitre(...), $fichiers); // tout est vérifié avant d'écrire quoi que ce soit
        $ecrits = [];

        try {
            DB::transaction(function () use ($demande, $fichiers, $types, $user, &$ecrits) {
                foreach ($fichiers as $i => $fichier) {
                    [$type, $extension] = $types[$i];
                    $chemin = $fichier->storeAs("imagerie/{$demande->proprietaite_id}/{$demande->id}", Str::uuid() . ".{$extension}", 'local');
                    if (! $chemin) {
                        throw ValidationException::withMessages(['fichiers' => 'Le fichier n\'a pas pu être enregistré sur le serveur.']);
                    }
                    $ecrits[] = $chemin;
                    $demande->images()->create([
                        'nom' => Str::limit(basename($fichier->getClientOriginalName()), 200, ''), 'chemin' => $chemin, 'type' => $type,
                        'taille' => $fichier->getSize(), 'empreinte' => hash_file('sha256', $fichier->getRealPath()), 'user_id' => $user->id,
                    ]);
                }
                if ($demande->statut === DemandeImagerie::DEMANDE) {
                    $demande->update(['statut' => DemandeImagerie::REALISE, 'realise_le' => now()]);
                }
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($ecrits);
            throw $e;
        }
    }

    public function retirer(ImageImagerie $image): void
    {
        $image->delete();
        Storage::disk('local')->delete($image->chemin);
    }

    /** Type lu dans le contenu : l'extension du fichier ne prouve rien. @return array{0: string, 1: string} */
    private function reconnaitre(UploadedFile $fichier): array
    {
        // Un fichier DICOM porte « DICM » après un préambule de 128 octets.
        if (file_get_contents($fichier->getRealPath(), false, null, 128, 4) === 'DICM') {
            return ['dicom', 'dcm'];
        }

        return self::MIMES[$fichier->getMimeType()]
            ?? throw ValidationException::withMessages(['fichiers' => "« {$fichier->getClientOriginalName()} » n'est ni une image JPEG ou PNG, ni un PDF, ni un fichier DICOM."]);
    }
}
