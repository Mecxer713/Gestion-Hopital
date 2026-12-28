/*! @author Mecxer Inc. | © 2026 Mecxer Inc. */
import { usePage } from '@inertiajs/vue3';

/**
 * Droits de la personne connectée. Le serveur refuse de toute façon une action interdite :
 * ceci évite seulement d'afficher un bouton qui ne marcherait pas.
 */
const droits = () => usePage().props.auth?.user?.droits || [];

/** peut('FACTURES:CREATE') */
export const peut = (code) => droits().includes(code);

// @routes déclare « const Ziggy » : visible partout, mais absent de window.
const routes = () => (typeof Ziggy === 'undefined' ? {} : Ziggy.routes);

const permis = (r) => (r.middleware || []).every((m) => !m.startsWith('can:') || peut(m.slice(4)));

/** peutRoute('factures.create') : le droit exigé est lu sur la route. Une route absente appartient à un module arrêté. */
export const peutRoute = (nom) => {
    const r = routes()[nom];
    return !!r && permis(r);
};

let motifs;
/** Même question pour une adresse déjà construite avec route(). */
export const peutUrl = (url) => {
    if (!url || url === '#') return true;
    const cible = new URL(url, window.location.origin);
    if (cible.origin !== window.location.origin) return true;
    motifs ??= Object.values(routes()).filter((r) => r.methods.includes('GET')).map((r) => ({
        r, motif: new RegExp(`^/${r.uri.replace(/^\//, '').replace(/[.*+?^$()|[\]\\]/g, '\\$&').replace(/\{(\w+)\??\}/g, (_, p) => `(?:${r.wheres?.[p] || '[^/]+'})`)}$`),
    }));
    const trouve = motifs.find(({ motif }) => motif.test(cible.pathname));
    return !trouve || permis(trouve.r);
};

/** v-peut="'factures.create'" ou v-peut="'FACTURES:CREATE'" : retire l'élément si la personne n'a pas ce droit. */
export const directivePeut = {
    mounted(el, { value }) {
        if (!(value.includes(':') ? peut(value) : peutRoute(value))) el.remove();
    },
};
