import { ref } from 'vue';

export type Theme = 'light' | 'dark';

const STORAGE_KEY = 'theme';

// Module-level singleton — open state is shared across all callers.
const theme = ref<Theme>('light');
let initialized = false;

function apply(t: Theme) {
    if (typeof document === 'undefined') return;
    document.documentElement.classList.toggle('dark', t === 'dark');
}

function init() {
    if (initialized || typeof window === 'undefined') return;
    initialized = true;

    let stored: Theme | null = null;
    try {
        const raw = localStorage.getItem(STORAGE_KEY);
        if (raw === 'light' || raw === 'dark') stored = raw;
    } catch {
        /* localStorage blocked */
    }

    if (stored) {
        theme.value = stored;
    } else if (window.matchMedia?.('(prefers-color-scheme: dark)').matches) {
        theme.value = 'dark';
    }

    // The Blade root sets the `.dark` class before paint to avoid a flash;
    // sync the ref to the actual DOM state in case they diverge.
    if (document.documentElement.classList.contains('dark')) {
        theme.value = 'dark';
    } else {
        theme.value = theme.value === 'dark' ? 'dark' : 'light';
    }
    apply(theme.value);
}

export function useTheme() {
    init();

    const setTheme = (t: Theme) => {
        theme.value = t;
        apply(t);
        try {
            localStorage.setItem(STORAGE_KEY, t);
        } catch {
            /* ignore */
        }
    };

    const toggle = () => setTheme(theme.value === 'dark' ? 'light' : 'dark');

    return { theme, setTheme, toggle };
}
