import { ref, onMounted } from 'vue';

const isDark = ref(false);

export function useTheme() {
    onMounted(() => {
        isDark.value = document.documentElement.classList.contains('dark');
    });

    function toggleTheme() {
        isDark.value = !isDark.value;
        if (isDark.value) {
            document.documentElement.classList.add('dark');
            localStorage.setItem('salonhub_theme', 'dark');
        } else {
            document.documentElement.classList.remove('dark');
            localStorage.setItem('salonhub_theme', 'light');
        }
    }

    return { isDark, toggleTheme };
}
