<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Impression\Services;

use App\Modules\Extensions;
use App\Support\Tenant;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Collection;
use Modules\Impression\Models\ModeleEtiquette;

/** Compose les étiquettes : contenu fourni par chaque module, dessin choisi par chaque hôpital. */
class EtiquetteService
{
    /**
     * Sortes d'étiquettes proposées par les modules actifs. Chacune donne : titre, module, droit, champs,
     * exemple, largeur, hauteur, elements et donnees(int $id), qui renvoie une liste de valeurs par étiquette.
     */
    public function types(): Collection
    {
        return collect(Extensions::appeler('etiquettes'));
    }

    public function type(string $type): array
    {
        return $this->types()->get($type) ?? abort(404);
    }

    /** Modèle de l'hôpital, ou le modèle fourni s'il n'en a pas dessiné. */
    public function modele(string $type, ?int $id = null): ModeleEtiquette
    {
        $modeles = ModeleEtiquette::where('type', $type);

        return ($id ? $modeles->find($id) : $modeles->orderByDesc('defaut')->orderBy('id')->first()) ?? $this->standard($type);
    }

    public function standard(string $type): ModeleEtiquette
    {
        $t = $this->type($type);

        return new ModeleEtiquette(['type' => $type, 'nom' => $t['titre'], 'largeur' => $t['largeur'], 'hauteur' => $t['hauteur'], 'copies' => 1, 'defaut' => true, 'elements' => $t['elements']]);
    }

    /** « Dossier {num_dossier} » devient « Dossier P-2026-0001 ». Un champ inconnu reste vide. */
    public function remplir(string $texte, array $valeurs): string
    {
        return trim(preg_replace_callback('/\{([a-z0-9_]+)\}/', fn ($m) => (string) ($valeurs[$m[1]] ?? ''), $texte));
    }

    /** Éléments prêts à afficher : texte rempli et codes dessinés. */
    public function composer(ModeleEtiquette $modele, array $valeurs): array
    {
        return array_values(array_filter(array_map(function (array $e) use ($valeurs) {
            $texte = $this->remplir($e['texte'] ?? '', $valeurs);
            if ($e['type'] !== 'trait' && $e['type'] !== 'logo' && $texte === '') {
                return null; // rien à montrer pour ce patient
            }

            return [...$e, 'texte' => $texte, 'svg' => match ($e['type']) {
                'code128' => Code128::svg($texte), 'qr' => $this->qr($texte), default => null,
            }];
        }, $modele->elements)));
    }

    private function qr(string $texte): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(200, 0), new SvgImageBackEnd)))->writeString($texte, 'UTF-8');

        return trim(preg_replace(['/<\?xml.*?\?>/', '/width="200" height="200"/'], ['', 'width="100%" height="100%"'], $svg));
    }

    public function logo(): ?string
    {
        return ($h = Tenant::current())?->hasCustomLogo() ? $h->logo_url : null;
    }

    /** Langage des étiqueteuses Zebra et compatibles. Le logo n'y est pas envoyé. */
    public function zpl(ModeleEtiquette $modele, array $valeurs, int $resolution, int $copies): string
    {
        $p = fn (float $mm) => (int) round($mm * $resolution / 25.4);
        // Tout caractère qui commande l'imprimante passe en hexadécimal : un nom ne peut pas injecter d'ordre.
        $texteSur = fn (string $t) => preg_replace_callback('/[\^~_\\\\]|[\x00-\x1F]/', fn ($m) => $m[0] === "\n" ? '\\&' : sprintf('_%02X', ord($m[0])), $t);
        $zpl = "^XA^CI28^PW{$p($modele->largeur)}^LL{$p($modele->hauteur)}^PQ{$copies}";
        foreach ($this->composer($modele, $valeurs) as $e) {
            $zpl .= "^FO{$p($e['x'])},{$p($e['y'])}";
            $l = $p($e['largeur']);
            $h = $p($e['hauteur']);
            $corps = max(10, (int) round($e['taille'] * $resolution / 72));
            $zpl .= match ($e['type']) {
                'texte' => "^A0N,{$corps},{$corps}^FB{$l},".max(1, intdiv($h, $corps)).',0,'.(['centre' => 'C', 'droite' => 'R'][$e['aligne']] ?? 'L').'^FH_^FD'.$texteSur($e['texte']).'^FS',
                'code128' => '^BY'.max(1, intdiv($l, array_sum(Code128::largeurs($e['texte'])) + 20)).",3^BCN,{$h},N,N,N^FH_^FD".$texteSur(Code128::nettoyer($e['texte'])).'^FS',
                'qr' => '^BQN,2,'.max(1, min(10, intdiv(min($l, $h), 29))).'^FH_^FDMA,'.$texteSur($e['texte']).'^FS',
                'trait' => "^GB{$l},{$h},".max(1, $p(0.3)).'^FS',
                default => '^FS',
            };
        }

        return $zpl.'^XZ';
    }
}
