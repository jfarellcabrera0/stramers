// Pide al servidor el estado visible actual de la partida (`GET /partidas/{match}`, CAP18-F02-AC02): una recarga parcial de la
// misma página de Inertia con lo mínimo para retomar (`seq`, `view`, `legalActions` y lo que trae el fin de partida).
// Contrato de Inertia: con un error de red o una respuesta HTTP de error NO rechaza ni llama a `onSuccess`: solo llama a
// `onNetworkError`/`onHttpException` y a `onFinish`. Por eso se resuelve con `null` en `onFinish`: la cola del rival no se queda colgada.

const ONLY = ['seq', 'view', 'legalActions', 'reward', 'xp', 'levelUp', 'achievements', 'turnEndsIn'];

/** @returns {Promise<object|null>} las props nuevas, o `null` si no se pudo (red, error HTTP o visita cancelada) */
export function reloadView(router) {
    return new Promise((resolve) => {
        router.reload({
            only: ONLY,
            preserveScroll: true,
            preserveState: true,
            onSuccess: (page) => resolve(page.props),
            onFinish: () => resolve(null), // tras `onSuccess` no cambia nada: la promesa ya se resolvió
        });
    });
}
