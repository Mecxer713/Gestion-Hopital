<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Bloc\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\Traits\Validable;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Patients\Models\Patient;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Intervention extends Model
{
    use BelongsToProprietaite, LogsActivity, Validable;

    const TYPES = ['Chirurgie générale', 'Gynécologie et obstétrique', 'Orthopédie', 'Urologie', 'ORL', 'Ophtalmologie', 'Pédiatrie', 'Autre'];

    const ANESTHESIES = ['Générale', 'Rachianesthésie', 'Péridurale', 'Locorégionale', 'Locale', 'Sédation'];

    const FONCTIONS = ['Chirurgien assistant', 'Anesthésiste', 'Infirmier de bloc', 'Instrumentiste', 'Infirmier anesthésiste', 'Autre'];

    const PROGRAMMEE = 'Programmée';

    const EN_COURS = 'En cours';

    const TERMINEE = 'Terminée';

    const ANNULEE = 'Annulée';

    /** Liste de contrôle de la sécurité chirurgicale, d'après l'Organisation mondiale de la santé. */
    const CONTROLES = [
        'anesthesie' => ['Avant l\'anesthésie', [
            'Le patient a confirmé son identité, le site, l\'intervention et son consentement',
            'Le site opératoire est marqué, ou sans objet',
            'Le matériel et les produits d\'anesthésie sont vérifiés',
            'L\'oxymètre de pouls est en place et fonctionne',
            'Les allergies connues sont vérifiées',
            'Le risque de voies aériennes difficiles ou d\'inhalation est évalué, le matériel est prêt',
            'Le risque de perte de sang est évalué, les accès veineux et les liquides sont prévus',
        ]],
        'incision' => ['Avant l\'incision', [
            'Chaque membre de l\'équipe s\'est présenté par son nom et sa fonction',
            'Le patient, le site et l\'intervention sont confirmés à voix haute',
            'Les étapes critiques, la durée et la perte de sang attendue sont annoncées',
            'La stérilité et les problèmes de matériel sont passés en revue',
            'L\'antibioprophylaxie a été donnée dans les 60 dernières minutes, ou sans objet',
            'Les images essentielles sont affichées, ou sans objet',
        ]],
        'sortie' => ['Avant la sortie de salle', [
            'Le nom de l\'intervention réalisée est confirmé',
            'Le compte des instruments, compresses et aiguilles est exact',
            'Les prélèvements portent le nom du patient, ou sans objet',
            'Les problèmes de matériel sont signalés',
            'Les points importants du réveil et de la suite des soins sont transmis',
        ]],
    ];

    protected $guarded = [];

    protected $casts = ['debut' => 'datetime:Y-m-d H:i', 'fin' => 'datetime:Y-m-d H:i', 'commencee_le' => 'datetime:Y-m-d H:i', 'urgente' => 'boolean', 'preparation' => 'array', 'controles' => 'array'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    /** Interventions qui prennent une salle et une équipe pendant ce créneau. */
    public function scopeOccupante(Builder $query, mixed $debut, mixed $fin): Builder
    {
        return $query->whereIn('statut', [self::PROGRAMMEE, self::EN_COURS])->where('debut', '<', $fin)->where('fin', '>', $debut);
    }

    public function scopeAvec(Builder $query, int $user): Builder
    {
        return $query->where(fn ($q) => $q->where('chirurgien_id', $user)->orWhereHas('equipe', fn ($q) => $q->whereKey($user)));
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function salle()
    {
        return $this->belongsTo(SalleBloc::class);
    }

    public function chirurgien()
    {
        return $this->belongsTo(User::class, 'chirurgien_id');
    }

    public function equipe()
    {
        return $this->belongsToMany(User::class, 'intervention_user')->withPivot('fonction');
    }
}
