<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Support;

use Carbon\CarbonInterface;
use Closure;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Une liste de l'application : recherche, filtres, pages et export Excel, décrits au même endroit.
 * L'export suit toujours les filtres affichés et demande le droit RESSOURCE:EXPORT.
 */
class Tableau
{
    /** Au-delà, le fichier devient trop lourd : la personne affine avec un filtre. */
    const MAXIMUM = 20000;

    const PAR_PAGE = [10, 20, 30, 50, 100];

    private Request $request;

    private string $aide = '';

    /** @var array<int, string> */
    private array $recherche = [];

    /** @var array<string, array{libelle: string, options: array, colonne: string|Closure, defaut: string}> */
    private array $choix = [];

    private ?string $date = null;

    private string $libelleDate = '';

    private string $fichier = '';

    /** @var array<string, string|Closure> */
    private array $colonnes = [];

    private ?string $import = null;

    private ?array $valeurs = null;

    private function __construct(private Builder $requete, private string $ressource)
    {
        $this->request = request();
    }

    public static function de(Builder $requete, string $ressource): self
    {
        return new self($requete, $ressource);
    }

    /** Colonnes où chercher ; « patient.nom_pat » cherche dans une relation. */
    public function chercher(string $aide, string ...$colonnes): self
    {
        [$this->aide, $this->recherche] = [$aide, $colonnes];

        return $this;
    }

    /**
     * Menu déroulant de filtre. Options : liste de valeurs, ou valeur => libellé.
     *
     * @param  string|Closure|null  $colonne  colonne, ou fonction (requête, valeur)
     * @param  string  $defaut  valeur appliquée quand rien n'est choisi
     */
    public function choix(string $cle, string $libelle, array $options, string|Closure|null $colonne = null, string $defaut = ''): self
    {
        $options = array_is_list($options) && ! is_array($options[0] ?? null) ? array_combine($options, $options) : $options;
        // Forme des listes déroulantes : [{ value, label }].
        $options = is_array(Arr::first($options)) ? array_column($options, 'label', 'value') : $options;
        $this->choix[$cle] = ['libelle' => $libelle, 'options' => $options, 'colonne' => $colonne ?? $cle, 'defaut' => $defaut];

        return $this;
    }

    /** Filtre « du … au … ». */
    public function dates(string $colonne, string $libelle = 'Date'): self
    {
        [$this->date, $this->libelleDate] = [$colonne, $libelle];

        return $this;
    }

    /** @param  array<string, string|Closure>  $colonnes  titre => champ (« patient.nom_pat ») ou fonction */
    public function excel(string $fichier, array $colonnes): self
    {
        [$this->fichier, $this->colonnes] = [$fichier, $colonnes];

        return $this;
    }

    /** Import Excel déclaré dans les routes avec Acces::import(). */
    public function importer(string $nom): self
    {
        $this->import = $nom;

        return $this;
    }

    /**
     * La page demandée, ou le fichier Excel si c'est lui qui est demandé.
     *
     * @param  array|Closure  $props  autres données de la page ; une fonction n'est pas appelée pour un export
     * @param  Closure|null  $ligne  transforme chaque ligne affichée
     */
    public function rendre(string $page, string $prop, array|Closure $props = [], int $par = 10, ?Closure $ligne = null)
    {
        if ($this->request->boolean('excel')) {
            return $this->telecharger();
        }
        $lignes = $this->page($par);

        return Inertia::render($page, [$prop => $ligne ? $lignes->through($ligne) : $lignes, 'outils' => $this->outils($par), ...value($props)]);
    }

    public function page(int $par = 10)
    {
        return $this->filtree()->paginate((int) ($this->valeurs()['par'] ?? $par))->withQueryString();
    }

    /** Ce que la barre au-dessus du tableau doit afficher. */
    public function outils(int $par = 10): array
    {
        $v = $this->valeurs();
        $user = $this->request->user();

        return [
            'recherche' => $this->recherche ? ['aide' => $this->aide, 'valeur' => $v['search'] ?? ''] : null,
            'choix' => collect($this->choix)->map(fn (array $c, string $cle) => [
                'cle' => $cle, 'libelle' => $c['libelle'], 'defaut' => $c['defaut'], 'valeur' => (string) ($v[$cle] ?? $c['defaut']),
                'options' => collect($c['options'])->map(fn ($nom, $valeur) => ['value' => (string) $valeur, 'label' => $nom])->values(),
            ])->values(),
            'dates' => $this->date ? ['libelle' => $this->libelleDate, 'du' => $v['du'] ?? '', 'au' => $v['au'] ?? ''] : null,
            'par' => ['valeur' => (int) ($v['par'] ?? $par), 'defaut' => $par],
            'excel' => $this->colonnes && $user->can("{$this->ressource}:EXPORT"),
            'import' => $this->import && $user->can("{$this->ressource}:IMPORT") && Route::has("{$this->import}.import")
                ? ['envoi' => route("{$this->import}.import"), 'modele' => route("{$this->import}.import.modele")] : null,
        ];
    }

    /** Le fichier Excel, avec les filtres demandés. */
    public function telecharger()
    {
        abort_unless($this->colonnes && $this->request->user()->can("{$this->ressource}:EXPORT"), 403);
        $requete = $this->filtree();
        $total = (clone $requete)->toBase()->getCountForPagination();
        if ($total > self::MAXIMUM) {
            throw ValidationException::withMessages(['excel' => "Cette liste compte {$total} lignes. Choisissez une période ou un filtre pour rester sous " . self::MAXIMUM . '.']);
        }
        // Un gros fichier prend plus de mémoire qu'une page ordinaire.
        ini_set('memory_limit', '1G');
        $lignes = $requete->get()->map(fn ($l) => array_map(fn ($champ) => self::cellule($champ instanceof Closure ? $champ($l) : data_get($l, $champ)), array_values($this->colonnes)));
        activity()->withProperties(['lignes' => $total, 'filtres' => array_diff_key($this->valeurs(), ['par' => 1])])->log("Export Excel : {$this->fichier}");

        return Excel::download(new Feuille(array_keys($this->colonnes), $lignes->all()), "{$this->fichier}-" . now()->format('Y-m-d') . '.xlsx');
    }

    private static function cellule(mixed $valeur): string|int|float|null
    {
        return match (true) {
            is_bool($valeur) => $valeur ? 'Oui' : 'Non',
            $valeur instanceof CarbonInterface => $valeur->format($valeur->format('His') === '000000' ? 'd/m/Y' : 'd/m/Y H:i'),
            is_array($valeur) => implode(', ', $valeur),
            is_string($valeur) && preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $valeur, $m) === 1 => "{$m[3]}/{$m[2]}/{$m[1]}",
            default => $valeur,
        };
    }

    private function filtree(): Builder
    {
        $v = $this->valeurs();
        $requete = clone $this->requete;
        if ($this->recherche && filled($terme = trim((string) ($v['search'] ?? '')))) {
            $requete->where(function ($q) use ($terme) {
                foreach ($this->recherche as $colonne) {
                    $point = strrpos($colonne, '.');
                    $point === false ? $q->orWhereLike($colonne, "%{$terme}%")
                        : $q->orWhereHas(substr($colonne, 0, $point), fn ($r) => $r->whereLike(substr($colonne, $point + 1), "%{$terme}%"));
                }
            });
        }
        foreach ($this->choix as $cle => $c) {
            $valeur = (string) ($v[$cle] ?? $c['defaut']);
            if ($valeur !== '' && $valeur !== 'tous') {
                $c['colonne'] instanceof Closure ? $c['colonne']($requete, $valeur) : $requete->where($c['colonne'], $valeur);
            }
        }
        if ($this->date) {
            $requete->when($v['du'] ?? null, fn ($q, $du) => $q->where($this->date, '>=', $du))
                ->when($v['au'] ?? null, fn ($q, $au) => $q->where($this->date, '<=', "{$au} 23:59:59"));
        }

        return $requete;
    }

    private function valeurs(): array
    {
        return $this->valeurs ??= $this->request->validate([
            'search' => 'nullable|string|max:255',
            'du' => 'nullable|date_format:Y-m-d',
            'au' => 'nullable|date_format:Y-m-d',
            'par' => ['nullable', 'integer', Rule::in(self::PAR_PAGE)],
            ...array_map(fn (array $c) => ['nullable', 'string', Rule::in(['tous', ...array_map(strval(...), array_keys($c['options']))])], $this->choix),
        ]);
    }
}
