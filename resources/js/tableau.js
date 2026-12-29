/*! @author Mecxer Inc. | © 2026 Mecxer Inc. */
import { router } from '@inertiajs/vue3';

/** Adresse de la page avec ces paramètres changés ; une valeur vide retire le paramètre. */
export const adresse = (changements) => {
    const url = new URL(window.location.href);
    for (const [cle, valeur] of Object.entries(changements)) {
        if (valeur === '' || valeur === null || valeur === undefined) url.searchParams.delete(cle);
        else url.searchParams.set(cle, valeur);
    }
    return url.pathname + url.search;
};

/** Recharge la liste avec ces paramètres, en gardant les autres. Un nouveau filtre revient à la première page. */
export const visiter = (changements) =>
    router.get(adresse({ page: '', ...changements }), {}, { preserveState: true, preserveScroll: true, replace: true });
