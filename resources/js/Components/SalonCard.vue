<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useI18n } from '@/composables/useI18n';
import { Star, MapPin, ShieldCheck, Clock } from 'lucide-vue-next';

const props = defineProps({
    salon: { type: Object, required: true },
});

const { t, localized } = useI18n();

const isOpenNow = computed(() => {
    if (!props.salon.hours || !props.salon.hours.length) return true;
    const now = new Date();
    const dow = now.getDay();
    const today = props.salon.hours.find((h) => h.day_of_week === dow);
    if (!today || today.is_closed) return false;
    const hhmm = now.toTimeString().slice(0, 8);
    return hhmm >= today.open_time && hhmm <= today.close_time;
});

const distanceLabel = computed(() => {
    if (props.salon.distance_km === undefined || props.salon.distance_km === null) return null;
    return t('discovery.away', { km: Number(props.salon.distance_km).toFixed(1) });
});
</script>

<template>
    <div class="group rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/70 dark:border-dark-outline-variant/70 overflow-hidden flex flex-col transition-all duration-200 hover:-translate-y-0.5 hover:border-gold/70">
        <Link :href="`/salon/${salon.slug}`" class="relative aspect-[16/10] bg-light-surface-container overflow-hidden block">
            <img
                :src="salon.cover_image_url || 'https://images.unsplash.com/photo-1560066984-138dadb4c035?auto=format&fit=crop&w=900&q=80'"
                :alt="localized(salon, 'name')"
                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                loading="lazy"
            />
            <div class="absolute top-3 left-3 flex items-center gap-1.5">
                <span
                    :class="isOpenNow ? 'bg-success text-white' : 'bg-light-error text-white'"
                    class="px-2.5 py-0.5 rounded-full text-[11px] font-medium flex items-center gap-1"
                >
                    <Clock class="w-3 h-3" />
                    {{ isOpenNow ? t('discovery.open_now') : t('discovery.closed_now') }}
                </span>
                <span v-if="salon.is_verified" class="px-2.5 py-0.5 rounded-full bg-light-primary-container/85 text-gold text-[11px] font-medium flex items-center gap-1 backdrop-blur-sm">
                    <ShieldCheck class="w-3 h-3" />
                    {{ t('discovery.verified') }}
                </span>
            </div>
            <div v-if="distanceLabel" class="absolute bottom-3 right-3 px-2.5 py-1 rounded-full bg-black/70 text-white font-mono text-[11px] tabular-nums backdrop-blur-sm">
                {{ distanceLabel }}
            </div>
        </Link>

        <div class="p-4 flex-1 flex flex-col justify-between gap-3">
            <div>
                <div class="flex items-start justify-between gap-2">
                    <Link :href="`/salon/${salon.slug}`" class="font-display font-semibold text-lg leading-snug text-light-on-surface dark:text-dark-on-surface hover:text-light-secondary dark:hover:text-dark-secondary transition-colors">
                        {{ localized(salon, 'name') }}
                    </Link>
                    <div class="flex items-center gap-1 shrink-0 bg-light-secondary-container dark:bg-dark-secondary-container text-light-on-secondary-container dark:text-dark-on-secondary-container px-2 py-0.5 rounded-full text-xs font-mono tabular-nums">
                        <Star class="w-3.5 h-3.5 fill-current text-gold" />
                        <span>{{ Number(salon.avg_rating || 0).toFixed(1) }}</span>
                    </div>
                </div>

                <p class="mt-1 text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant flex items-center gap-1">
                    <MapPin class="w-3.5 h-3.5 shrink-0 text-light-outline" />
                    <span class="truncate">{{ salon.area }}, {{ salon.city }} · {{ salon.pin_code }}</span>
                </p>
            </div>

            <div class="pt-3 border-t border-light-outline-variant/40 dark:border-dark-outline-variant/40 flex items-center justify-between gap-2">
                <div>
                    <span class="font-mono text-sm font-medium text-light-on-surface dark:text-dark-on-surface tabular-nums">
                        {{ t('discovery.starting_from', { price: salon.starting_price_inr || 299 }) }}
                    </span>
                    <span class="block text-[11px] text-light-outline dark:text-dark-outline">
                        {{ t('discovery.reviews_count', { count: salon.total_reviews || 0 }) }}
                    </span>
                </div>
                <Link
                    :href="`/salon/${salon.slug}`"
                    class="px-4 py-2 rounded-full bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary text-xs font-medium hover:opacity-90 transition-opacity"
                >
                    {{ t('discovery.book_now') }}
                </Link>
            </div>
        </div>
    </div>
</template>
