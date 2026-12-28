/*! @author Mecxer Inc. | © 2026 Mecxer Inc. */
export const date = (valeur) => {
    if (!valeur) return '';
    const [a, m, j] = String(valeur).slice(0, 10).split('-');
    return `${j}/${m}/${a}`;
};

export const dateHeure = (valeur) => (valeur ? `${date(valeur)} ${String(valeur).slice(11, 16)}` : '');

export const montant = (valeur, devise = '') =>
    `${Number(valeur || 0).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${devise}`.trim();

/** Couleur d'étiquette selon le statut. */
export const teinte = (statut) => ({
    'Payée': 'bg-emerald-100 text-emerald-800',
    'Payé': 'bg-emerald-100 text-emerald-800',
    'Terminé': 'bg-emerald-100 text-emerald-800',
    'Interprété': 'bg-emerald-100 text-emerald-800',
    'Réalisé': 'bg-primary-100 text-primary-800',
    'Confirmé': 'bg-primary-100 text-primary-800',
    'Suspecté': 'bg-amber-100 text-amber-800',
    'Envoyé': 'bg-amber-100 text-amber-800',
    'Accepté': 'bg-emerald-100 text-emerald-800',
    'Refusé': 'bg-rose-100 text-rose-800',
    'Demandé': 'bg-amber-100 text-amber-800',
    'En attente': 'bg-amber-100 text-amber-800',
    'Partielle': 'bg-primary-100 text-primary-800',
    'Annulée': 'bg-rose-100 text-rose-800',
    'Annulé': 'bg-rose-100 text-rose-800',
    'Créditée': 'bg-rose-100 text-rose-800',
    'À rembourser': 'bg-amber-100 text-amber-800',
    'Remboursée': 'bg-emerald-100 text-emerald-800',
}[statut] || 'bg-secondary-100 text-secondary-700');

/** Date du jour à l'heure locale (toISOString donnerait la veille après minuit). */
export const aujourdhui = () => new Date().toLocaleDateString('sv-SE');
