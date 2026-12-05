<script setup>
import AppLayout from '@/Components/AppLayout.vue';
import { useI18n } from '@/composables/useI18n';

defineProps({
    page: { type: Object, required: true },
});

const { localized } = useI18n();
</script>

<template>
    <AppLayout>
        <div class="max-w-3xl mx-auto px-4 sm:px-6 py-12">
            <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant p-8">
                <h1 class="font-display text-3xl font-bold">{{ localized(page, 'title') }}</h1>
                <div class="mt-6 text-sm leading-relaxed text-light-on-surface-variant dark:text-dark-on-surface-variant whitespace-pre-line">
                    {{ localized(page, 'content') }}
                </div>
            </div>
        </div>
    </AppLayout>
</template>
