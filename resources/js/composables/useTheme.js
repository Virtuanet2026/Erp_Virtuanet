import { ref, watch, onMounted } from 'vue';

const isDark = ref(false);

export function useTheme() {
    onMounted(() => {
        // Cargar el tema guardado desde localStorage
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'dark') {
            isDark.value = true;
            document.documentElement.classList.add('dark');
        } else {
            isDark.value = false;
            document.documentElement.classList.remove('dark');
        }
    });

    watch(isDark, (newValue) => {
        if (newValue) {
            document.documentElement.classList.add('dark');
            localStorage.setItem('theme', 'dark');
        } else {
            document.documentElement.classList.remove('dark');
            localStorage.setItem('theme', 'light');
        }
    });

    const toggleTheme = () => {
        isDark.value = !isDark.value;
    };

    return {
        isDark,
        toggleTheme,
    };
}
