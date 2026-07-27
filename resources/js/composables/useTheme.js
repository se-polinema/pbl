import { ref, watchEffect } from 'vue';

const theme = ref(
    typeof window !== 'undefined'
        ? (localStorage.getItem('theme') ?? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'))
        : 'light'
);

watchEffect(() => {
    if (typeof document === 'undefined') return;
    if (theme.value === 'dark') {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }
    localStorage.setItem('theme', theme.value);
});

function toggleTheme() {
    theme.value = theme.value === 'dark' ? 'light' : 'dark';
}

export function useTheme() {
    return { theme, toggleTheme };
}
