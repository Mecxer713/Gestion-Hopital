<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Laboratoire\Portail;

use App\Support\DocumentPatient;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Model;
use Modules\Laboratoire\Models\ExamenLabo;
use Symfony\Component\HttpFoundation\Response;

class ExamenPortail extends DocumentPatient
{
    /** Un médecin décide si un résultat peut être lu sans lui. */
    public function droit(): string
    {
        return 'LABO:PRINT';
    }

    public function lister(int $patient): array
    {
        return $this->visibles($patient)->latest('id')->limit(50)->get()
            ->map(fn (ExamenLabo $e) => ['id' => $e->id, 'titre' => "Résultat {$e->num_examen}, {$e->type_examen}"])->all();
    }

    public function trouver(int $id, int $patient): ?ExamenLabo
    {
        return $this->visibles($patient)->find($id);
    }

    /** @param  ExamenLabo  $document */
    public function resume(Model $document): array
    {
        return [
            'titre' => 'Résultat de laboratoire',
            'lignes' => ['Examen' => $document->type_examen, 'Numéro' => $document->num_examen, 'Conseil' => 'Parlez de ce résultat avec votre médecin.'],
            'payer' => null,
        ];
    }

    public function pdf(Model $document): Response
    {
        return Pdf::loadView('laboratoire::examen', ['examen' => $document->load('resultats', 'patient'), 'hopital' => $document->proprietaite])->download("examen-{$document->num_examen}.pdf");
    }

    private function visibles(int $patient)
    {
        return ExamenLabo::where('patient_id', $patient)->whereNotNull('valide_le');
    }
}
