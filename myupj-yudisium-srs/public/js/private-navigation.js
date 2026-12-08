/**
 * When a protected page is restored through browser Back/Forward navigation,
 * force a real request. If the session has ended, Laravel's auth middleware
 * redirects the visitor to the login page instead of showing stale content.
 */
(() => {
    window.addEventListener('pageshow', (event) => {
        const navigation = performance.getEntriesByType('navigation')[0];
        const restoredFromHistory = event.persisted || navigation?.type === 'back_forward';

        if (restoredFromHistory) {
            window.location.reload();
        }
    });
})();
