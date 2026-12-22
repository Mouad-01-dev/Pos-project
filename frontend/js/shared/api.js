/**
 * Appels HTTP vers le backend Laravel (fetch + async/await + try/catch).
 */

// Récupère le jeton CSRF placé par Laravel dans la balise <meta>
const csrfMeta = document.querySelector('meta[name="csrf-token"]');
const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

// Fonction principale pour envoyer une requête HTTP au serveur
export async function request(url, method = 'GET', body = null) {
    const options = {
        method: method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
    };

    // On ajoute le corps JSON seulement si on envoie des données (POST, PUT, DELETE)
    if (body !== null) {
        options.body = JSON.stringify(body);
    }

    const response = await fetch(url, options);

    // On essaie de lire la réponse en JSON sans faire planter le script
    let data = null;
    try {
        data = await response.json();
    } catch {
        data = { message: response.statusText || 'Réponse invalide du serveur' };
    }

    // Si le serveur renvoie une erreur (400, 422, 403, 500...), on la lance vers le catch
    if (!response.ok) {
        const message = data?.message || 'Erreur inconnue';
        const error = new Error(message);
        error.status = response.status;
        error.errors = data?.errors || null;
        throw error;
    }

    return data;
}

// Raccourcis simples (fonctions fléchées)
export const get = (url) => request(url, 'GET');
export const post = (url, body) => request(url, 'POST', body);
export const put = (url, body) => request(url, 'PUT', body);
export const remove = (url, body) => request(url, 'DELETE', body);
