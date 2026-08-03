import { ref, watch } from 'vue';

function getInitialTheme() {
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme === 'dark' || savedTheme === 'light') {
        return savedTheme === 'dark';
    }
    // Sin preferencia guardada: usar la del sistema operativo
    return window.matchMedia('(prefers-color-scheme: dark)').matches;
}

// Estado único compartido por toda la app, aplicado al cargar el módulo
// (antes del montaje de Vue) para evitar el parpadeo de tema incorrecto.
const isDark = ref(getInitialTheme());
document.documentElement.classList.toggle('dark', isDark.value);

watch(isDark, (dark) => {
    document.documentElement.classList.toggle('dark', dark);
    localStorage.setItem('theme', dark ? 'dark' : 'light');
});

export function useTheme() {
    const toggleTheme = () => {
        isDark.value = !isDark.value;
    };

    return {
        isDark,
        toggleTheme,
    };
}
