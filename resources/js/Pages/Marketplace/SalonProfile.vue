<script setup>
import { ref, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Components/AppLayout.vue';
import { useI18n } from '@/composables/useI18n';
import {
    Star, MapPin, Phone, Clock, ShieldCheck, QrCode,
    Heart, Plus, Check, Search, Sparkles
} from 'lucide-vue-next';

const props = defineProps({
    salon: { type: Object, required: true },
    isFavourite: { type: Boolean, default: false },
    eligibleReviewBooking: { type: Object, default: null },
    activeCoupons: { type: Array, default: () => [] },
});

const { t, localized } = useI18n();
const page = usePage();
const qrAttribution = computed(() => page.props.qrAttribution);
const serviceSearch = ref('');
const selectedServiceIds = ref([]);
const selectedWorkerId = ref(null);

const filteredServices = computed(() => {
    const q = serviceSearch.value.trim().toLowerCase();
    return (props.salon.active_services || []).filter((s) => {
        if (!q) return true;
        return (s.name_en || '').toLowerCase().includes(q) || (s.name_hi || '').toLowerCase().includes(q);
    });
});

const selectedServices = computed(() =>
    (props.salon.active_services || []).filter((s) => selectedServiceIds.value.includes(s.id))
);

const totalAmount = computed(() =>
    selectedServices.value.reduce((sum, s) => sum + (s.discounted_price_inr || s.price_inr), 0)
);

const totalDuration = computed(() =>
    selectedServices.value.reduce((sum, s) => sum + s.duration_minutes, 0)
);

function toggleService(id) {
    const idx = selectedServiceIds.value.indexOf(id);
    if (idx === -1) {
        selectedServiceIds.value.push(id);
    } else {
        selectedServiceIds.value.splice(idx, 1);
    }
}

function proceedToBooking() {
    if (!selectedServiceIds.value.length) return;
    const params = new URLSearchParams();
    params.set('services', selectedServiceIds.value.join(','));
    if (selectedWorkerId.value) params.set('worker', selectedWorkerId.value);
    router.get(`/book/${props.salon.slug}?${params.toString()}`);
}

function toggleFavourite() {
    router.post('/customer/favourites/toggle', { salon_id: props.salon.id }, { preserveScroll: true });
}

const dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
</script>

<template>
    <AppLayout>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-6 sm:py-10">
            <!-- QR Attribution Banner -->
            <div v-if="qrAttribution && qrAttribution.salon_id === salon.id" class="mb-5 rounded-2xl bg-light-secondary-container dark:bg-dark-secondary-container text-light-on-secondary-container dark:text-dark-on-secondary-container px-4 py-3 flex items-center gap-3 text-xs sm:text-sm border border-gold/40">
                <QrCode class="w-5 h-5 text-gold shrink-0" />
                <span><strong>{{ t('booking.qr_attributed') }}</strong> — {{ qrAttribution.qr_code_code }}</span>
            </div>

            <!-- Hero Cover & Salon Header -->
            <div class="rounded-2xl overflow-hidden bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/70 dark:border-dark-outline-variant/70">
                <div class="relative h-56 sm:h-80 bg-light-surface-container">
                    <img :src="salon.cover_image_url" :alt="localized(salon, 'name')" class="w-full h-full object-cover" />
                    <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/20 to-transparent"></div>
                    <button
                        v-if="page.props.auth?.user"
                        @click="toggleFavourite"
                        class="absolute top-4 right-4 w-10 h-10 rounded-full bg-white/90 text-black flex items-center justify-center shadow cursor-pointer"
                    >
                        <Heart :class="isFavourite ? 'fill-red-500 text-red-500' : ''" class="w-5 h-5" />
                    </button>
                    <div class="absolute bottom-5 left-5 right-5 text-white flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                        <div class="flex items-end gap-3.5">
                            <img v-if="salon.logo_url" :src="salon.logo_url" :alt="localized(salon, 'name')" class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl object-cover border-2 border-gold/70 shadow-md shrink-0 bg-white" />
                            <div>
                                <div class="flex items-center gap-2 text-xs mb-1.5">
                                    <span v-if="salon.is_verified" class="px-2.5 py-0.5 rounded-full bg-gold text-white font-medium inline-flex items-center gap-1">
                                        <ShieldCheck class="w-3.5 h-3.5" /> {{ t('discovery.verified') }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-white/20 backdrop-blur-sm uppercase text-[10px]">{{ salon.salon_type }}</span>
                                </div>
                                <h1 class="font-display text-2xl sm:text-4xl font-bold">{{ localized(salon, 'name') }}</h1>
                                <p class="text-xs sm:text-sm text-white/85 mt-1 flex items-center gap-1.5">
                                    <MapPin class="w-4 h-4 shrink-0" />
                                    {{ salon.address_line }}, {{ salon.area }}, {{ salon.city }} - {{ salon.pin_code }}
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 bg-black/50 backdrop-blur-md px-4 py-2 rounded-2xl border border-white/15 shrink-0">
                            <Star class="w-5 h-5 text-gold fill-current" />
                            <div>
                                <span class="font-mono text-lg font-bold">{{ Number(salon.avg_rating).toFixed(1) }}</span>
                                <span class="block text-[11px] text-white/75">{{ t('discovery.reviews_count', { count: salon.total_reviews }) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Two-Column Grid -->
            <div class="mt-8 grid grid-cols-1 lg:grid-cols-3 gap-8">
                <div class="lg:col-span-2 space-y-8">
                    <!-- About -->
                    <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/60 p-6">
                        <h2 class="font-display text-xl font-semibold">{{ t('salon.about') }}</h2>
                        <p class="mt-2 text-sm text-light-on-surface-variant dark:text-dark-on-surface-variant leading-relaxed">
                            {{ localized(salon, 'description') }}
                        </p>
                        <div class="mt-4 flex flex-wrap gap-4 text-xs text-light-on-surface-variant">
                            <span class="flex items-center gap-1.5"><Phone class="w-3.5 h-3.5 text-gold" /> {{ salon.phone }}</span>
                            <span v-if="localized(salon, 'policies')" class="flex items-center gap-1.5"><Clock class="w-3.5 h-3.5 text-gold" /> {{ localized(salon, 'policies') }}</span>
                        </div>
                    </div>

                    <!-- Studio Gallery -->
                    <div v-if="salon.images?.length" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/60 p-6">
                        <h2 class="font-display text-xl font-semibold mb-4">{{ t('salon.gallery') }}</h2>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            <div v-for="img in salon.images" :key="img.id" class="rounded-xl overflow-hidden border border-light-outline-variant/50 aspect-[4/3]">
                                <img :src="img.image_url" :alt="localized(img, 'caption') || localized(salon, 'name')" class="w-full h-full object-cover" loading="lazy" />
                            </div>
                        </div>
                    </div>

                    <!-- Services Menu -->
                    <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/60 p-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
                            <h2 class="font-display text-xl font-semibold">{{ t('salon.services') }}</h2>
                            <div class="relative sm:w-64">
                                <Search class="w-4 h-4 absolute left-3 top-2.5 text-light-outline" />
                                <input v-model="serviceSearch" type="text" :placeholder="t('salon.search_services')" class="w-full pl-9 pr-3 py-2 rounded-full border border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-xs" />
                            </div>
                        </div>

                        <div class="space-y-3">
                            <div
                                v-for="svc in filteredServices"
                                :key="svc.id"
                                :class="selectedServiceIds.includes(svc.id) ? 'border-gold bg-light-secondary-container/25 dark:bg-dark-secondary-container/20' : 'border-light-outline-variant/60 dark:border-dark-outline-variant/60'"
                                class="rounded-xl border p-4 flex items-center justify-between gap-4 transition-colors"
                            >
                                <div class="flex-1">
                                    <span class="text-[10px] uppercase tracking-wider text-light-secondary dark:text-dark-secondary">
                                        {{ localized(svc.category, 'name') }}
                                    </span>
                                    <h3 class="font-medium text-base">{{ localized(svc, 'name') }}</h3>
                                    <p class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5">
                                        {{ localized(svc, 'description') }}
                                    </p>
                                    <div class="mt-2 flex items-center gap-3 font-mono text-xs tabular-nums">
                                        <span class="font-bold text-sm">₹{{ svc.discounted_price_inr || svc.price_inr }}</span>
                                        <span v-if="svc.discounted_price_inr" class="line-through text-light-outline">₹{{ svc.price_inr }}</span>
                                        <span class="text-light-outline">· {{ svc.duration_minutes }} min</span>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    @click="toggleService(svc.id)"
                                    :class="selectedServiceIds.includes(svc.id) ? 'bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary' : 'border border-light-outline-variant hover:border-gold'"
                                    class="px-4 py-2 rounded-full text-xs font-medium inline-flex items-center gap-1.5 shrink-0 cursor-pointer transition-colors"
                                >
                                    <Check v-if="selectedServiceIds.includes(svc.id)" class="w-3.5 h-3.5" />
                                    <Plus v-else class="w-3.5 h-3.5" />
                                    {{ selectedServiceIds.includes(svc.id) ? t('salon.added_service') : t('salon.add_service') }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Stylists / Workers -->
                    <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/60 p-6">
                        <h2 class="font-display text-xl font-semibold mb-4">{{ t('salon.stylists') }}</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <!-- Any Available Stylist -->
                            <button
                                type="button"
                                @click="selectedWorkerId = null"
                                :class="selectedWorkerId === null ? 'border-gold bg-light-secondary-container/30' : 'border-light-outline-variant/60'"
                                class="text-left rounded-xl border p-4 flex items-center gap-3 cursor-pointer"
                            >
                                <div class="w-12 h-12 rounded-full bg-light-primary-container text-gold flex items-center justify-center shrink-0">
                                    <Sparkles class="w-5 h-5" />
                                </div>
                                <div>
                                    <div class="font-medium text-sm">{{ t('salon.any_stylist') }}</div>
                                    <div class="text-xs text-light-on-surface-variant">{{ t('salon.any_stylist_desc') }}</div>
                                </div>
                            </button>

                            <button
                                v-for="w in salon.active_workers"
                                :key="w.id"
                                type="button"
                                @click="selectedWorkerId = w.id"
                                :class="selectedWorkerId === w.id ? 'border-gold bg-light-secondary-container/30' : 'border-light-outline-variant/60'"
                                class="text-left rounded-xl border p-4 flex items-center gap-3 cursor-pointer"
                            >
                                <img :src="w.photo_url || 'https://ui-avatars.com/api/?name=' + encodeURIComponent(w.name)" :alt="w.name" class="w-12 h-12 rounded-full object-cover shrink-0" />
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-medium text-sm truncate">{{ w.name }}</span>
                                        <span class="font-mono text-xs text-gold">★ {{ Number(w.avg_rating || 4.8).toFixed(1) }}</span>
                                    </div>
                                    <div class="text-xs text-light-on-surface-variant truncate">{{ localized(w, 'designation') }}</div>
                                    <div class="text-[11px] text-light-outline mt-0.5">{{ t('salon.experience', { years: w.experience_years }) }}</div>
                                </div>
                            </button>
                        </div>
                    </div>

                    <!-- Verified Reviews -->
                    <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/60 p-6">
                        <div class="flex items-center justify-between gap-3 mb-4">
                            <h2 class="font-display text-xl font-semibold">{{ t('salon.reviews') }}</h2>
                            <Link
                                v-if="eligibleReviewBooking"
                                :href="`/customer/dashboard?review_booking=${eligibleReviewBooking.id}`"
                                class="px-4 py-1.5 rounded-full bg-gold text-white text-xs font-medium inline-flex items-center gap-1"
                            >
                                <Star class="w-3.5 h-3.5 fill-current" /> {{ t('customer.write_review') }}
                            </Link>
                        </div>
                        <div v-if="salon.reviews?.length" class="space-y-4">
                            <div v-for="rev in salon.reviews" :key="rev.id" class="pb-4 border-b border-light-outline-variant/40 last:border-0">
                                <div class="flex items-center justify-between">
                                    <span class="font-medium text-sm">{{ rev.customer?.name }}</span>
                                    <span class="font-mono text-xs text-gold">★ {{ rev.salon_rating }}.0</span>
                                </div>
                                <p class="text-xs text-light-on-surface-variant mt-1">{{ rev.comment }}</p>
                            </div>
                        </div>
                        <p v-else class="text-xs text-light-outline">No reviews yet.</p>

                        <!-- Google Maps Reviews -->
                        <div v-if="salon.google_reviews?.length" class="mt-6 pt-5 border-t border-light-outline-variant/50">
                            <div class="flex items-center justify-between mb-3">
                                <h3 class="font-display text-lg font-semibold">Google Maps Reviews</h3>
                                <span class="text-[11px] px-2.5 py-0.5 rounded-full bg-light-surface-container dark:bg-dark-surface-container text-light-on-surface-variant">
                                    Synced from Google Maps ({{ salon.google_reviews.length }})
                                </span>
                            </div>
                            <div class="space-y-3">
                                <div v-for="gr in salon.google_reviews" :key="gr.id" class="rounded-xl bg-light-surface-container-low dark:bg-dark-surface-container p-4">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2.5">
                                            <img v-if="gr.author_photo_url" :src="gr.author_photo_url" :alt="gr.author_name" class="w-7 h-7 rounded-full object-cover" />
                                            <div>
                                                <span class="font-medium text-xs block">{{ gr.author_name }}</span>
                                                <span v-if="gr.relative_time_description" class="text-[10px] text-light-outline">{{ gr.relative_time_description }}</span>
                                            </div>
                                        </div>
                                        <span class="font-mono text-xs text-gold">★ {{ gr.rating }}.0</span>
                                    </div>
                                    <p v-if="gr.comment" class="text-xs text-light-on-surface-variant mt-2">{{ gr.comment }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Sidebar: Summary + Hours -->
                <div class="space-y-6">
                    <div class="sticky top-20 rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant p-6">
                        <h3 class="font-display text-lg font-semibold">{{ t('salon.selected_services') }}</h3>

                        <div v-if="selectedServices.length" class="mt-4 space-y-2.5">
                            <div v-for="s in selectedServices" :key="s.id" class="flex justify-between text-xs">
                                <span>{{ localized(s, 'name') }}</span>
                                <span class="font-mono">₹{{ s.discounted_price_inr || s.price_inr }}</span>
                            </div>
                            <div class="pt-3 border-t border-light-outline-variant/50 flex justify-between items-center">
                                <span class="text-xs text-light-on-surface-variant">{{ t('salon.total_duration', { mins: totalDuration }) }}</span>
                                <span class="font-mono text-lg font-bold">₹{{ totalAmount }}</span>
                            </div>
                        </div>
                        <p v-else class="mt-3 text-xs text-light-on-surface-variant">
                            Select one or more services from the menu to view live slots and book.
                        </p>

                        <button
                            type="button"
                            :disabled="!selectedServices.length"
                            @click="proceedToBooking"
                            class="mt-5 w-full py-3 rounded-full bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary text-sm font-medium disabled:opacity-40 cursor-pointer"
                        >
                            {{ t('salon.continue_booking') }}
                        </button>

                        <!-- Opening Hours -->
                        <div class="mt-6 pt-5 border-t border-light-outline-variant/50">
                            <h4 class="text-xs font-medium uppercase tracking-wider text-light-secondary mb-3">{{ t('salon.hours') }}</h4>
                            <div class="space-y-1.5 text-xs">
                                <div v-for="h in salon.hours" :key="h.id" class="flex justify-between">
                                    <span class="text-light-on-surface-variant">{{ dayNames[h.day_of_week] }}</span>
                                    <span class="font-mono">{{ h.is_closed ? t('discovery.closed_now') : `${h.open_time.slice(0, 5)} - ${h.close_time.slice(0, 5)}` }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
