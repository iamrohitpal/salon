import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

export function useI18n() {
    const page = usePage();

    const locale = computed(() => page.props.locale || 'en');
    const translations = computed(() => page.props.translations || {});

    function t(key, replacements = {}) {
        const parts = key.split('.');
        let value = translations.value;
        for (const part of parts) {
            if (value && typeof value === 'object' && part in value) {
                value = value[part];
            } else {
                value = key;
                break;
            }
        }
        if (typeof value !== 'string') return key;
        for (const [k, v] of Object.entries(replacements)) {
            value = value.replace(`:${k}`, String(v));
        }
        return value;
    }

    function localized(obj, field) {
        if (!obj) return '';
        const hiKey = `${field}_hi`;
        const enKey = `${field}_en`;
        if (locale.value === 'hi' && obj[hiKey]) {
            return obj[hiKey];
        }
        return obj[enKey] ?? obj[field] ?? '';
    }

    function switchLocale(nextLocale) {
        if (nextLocale === locale.value) return;
        router.post('/locale', { locale: nextLocale }, {
            preserveScroll: true,
            preserveState: false,
        });
    }

    return {
        locale,
        t,
        localized,
        switchLocale,
    };
}
