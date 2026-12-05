<script setup>
import { computed } from 'vue';
import { useI18n } from '@/composables/useI18n';

const props = defineProps({
    status: { type: String, required: true },
});

const { t } = useI18n();

const badgeClass = computed(() => {
    switch (props.status) {
        case 'confirmed':
        case 'completed':
        case 'active':
        case 'paid':
            return 'bg-success/15 text-success border-success/30';
        case 'arrived':
        case 'in_service':
        case 'pending':
        case 'partially_paid':
            return 'bg-warning/15 text-warning border-warning/30';
        case 'cancelled':
        case 'rejected':
        case 'suspended':
            return 'bg-light-error-container text-light-on-error-container border-light-error/30';
        default:
            return 'bg-light-surface-container text-light-on-surface-variant border-light-outline-variant';
    }
});
</script>

<template>
    <span :class="badgeClass" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium border">
        {{ t(`status.${status}`) !== `status.${status}` ? t(`status.${status}`) : status }}
    </span>
</template>
