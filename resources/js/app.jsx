import { createInertiaApp, router } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';

const pages = import.meta.glob('./Pages/**/*.jsx', { eager: true });

const TAB_STORAGE_KEY = 'tiklaal_tab_id';
const TAB_COOKIE_NAME = 'tiklaal_active_tab';

function syncActiveTabCookie(tabId) {
    if (typeof document !== 'undefined' && tabId) {
        document.cookie = `${TAB_COOKIE_NAME}=${tabId}; path=/; SameSite=Lax`;
    }
}

let tabId = null;
let isBrandNewTab = false;

if (typeof window !== 'undefined') {
    tabId = window.sessionStorage.getItem(TAB_STORAGE_KEY);
    if (!tabId) {
        isBrandNewTab = true;
        tabId =
            typeof window.crypto?.randomUUID === 'function'
                ? `tab_${window.crypto.randomUUID().replace(/-/g, '')}`
                : `tab_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;
        window.sessionStorage.setItem(TAB_STORAGE_KEY, tabId);
    }

    syncActiveTabCookie(tabId);

    const keepTabSynced = () => syncActiveTabCookie(tabId);
    window.addEventListener('focus', keepTabSynced);
    window.addEventListener('pointerdown', keepTabSynced, { passive: true });
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            keepTabSynced();
        }
    });

    router.on('before', (event) => {
        keepTabSynced();
        event.detail.visit.headers = {
            ...(event.detail.visit.headers ?? {}),
            'X-Tab-Id': tabId,
        };
    });
}

createInertiaApp({
    progress: false,
    resolve: (name) => {
        const page = pages[`./Pages/${name}.jsx`];

        if (!page) {
            throw new Error(`Unknown Inertia page: ${name}`);
        }

        return page;
    },
    setup({ el, App, props }) {
        // Yeni açılan bir sekmede başka bir sekmenin oturumu geldiyse, bu sekmeyi anında Misafir Moduna geçir
        if (isBrandNewTab && props.initialPage?.props?.auth?.user) {
            syncActiveTabCookie(tabId);
            window.location.replace(window.location.href);
            return;
        }

        createRoot(el).render(<App {...props} />);
    },
});
