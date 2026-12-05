<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { router, Link } from '@inertiajs/vue3';
import AppLayout from '@/Components/AppLayout.vue';
import SalonCard from '@/Components/SalonCard.vue';
import { useI18n } from '@/composables/useI18n';
import {
    Search, MapPin, Navigation, SlidersHorizontal, Map as MapIcon,
    LayoutGrid, Star, Tag, Sparkles, X, CheckCircle2
} from 'lucide-vue-next';

const props = defineProps({
    salons: { type: Object, required: true },
    topRated: { type: Array, default: () => [] },
    recentlyAdded: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    cities: { type: Array, default: () => [] },
    offers: { type: Array, default: () => [] },
    testimonials: { type: Array, default: () => [] },
    faqs: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const { t, localized } = useI18n();
const viewMode = ref('list');
const showFilters = ref(false);
const locating = ref(false);
const locationActive = computed(() => Boolean(form.lat && form.lng));

const form = reactive({
    q: props.filters.q || '',
    city: props.filters.city || '',
    area: props.filters.area || '',
    pin_code: props.filters.pin_code || '',
    lat: props.filters.lat || '',
    lng: props.filters.lng || '',
    distance: props.filters.distance || '',
    salon_type: props.filters.salon_type || '',
    category: props.filters.category || '',
    min_rating: props.filters.min_rating || '',
    min_price: props.filters.min_price || '',
    max_price: props.filters.max_price || '',
    has_offers: Boolean(props.filters.has_offers),
    open_now: Boolean(props.filters.open_now),
    sort: props.filters.sort || 'recommended',
});

function applyFilters(replace = false) {
    const clean = {};
    for (const [k, v] of Object.entries(form)) {
        if (v !== '' && v !== null && v !== false) {
            clean[k] = v === true ? 1 : v;
        }
    }
    router.get('/salons', clean, { preserveState: true, preserveScroll: true, replace });
}

function clearFilters() {
    localStorage.removeItem('salonhub_coords');
    Object.assign(form, {
        q: '', city: '', area: '', pin_code: '', lat: '', lng: '',
        distance: '', salon_type: '', category: '', min_rating: '',
        min_price: '', max_price: '', has_offers: false, open_now: false, sort: 'recommended',
    });
    router.get('/salons', {}, { preserveState: true });
}

function detectLocation(autoMode = false) {
    if (!navigator.geolocation) return;
    locating.value = true;
    navigator.geolocation.getCurrentPosition(
        (pos) => {
            const lat = pos.coords.latitude.toFixed(6);
            const lng = pos.coords.longitude.toFixed(6);
            localStorage.setItem('salonhub_coords', JSON.stringify({ lat, lng, ts: Date.now() }));
            form.lat = lat;
            form.lng = lng;
            if (!autoMode) {
                form.distance = form.distance || '20';
            }
            form.sort = 'nearest';
            locating.value = false;
            applyFilters(autoMode);
        },
        () => {
            locating.value = false;
        },
        { enableHighAccuracy: !autoMode, timeout: 8000, maximumAge: 300000 }
    );
}

onMounted(() => {
    if (form.lat || form.lng || form.city || form.area || form.pin_code) {
        return;
    }

    try {
        const cached = JSON.parse(localStorage.getItem('salonhub_coords') || 'null');
        if (cached && cached.lat && cached.lng && (Date.now() - cached.ts) < 30 * 60 * 1000) {
            form.lat = cached.lat;
            form.lng = cached.lng;
            form.sort = 'nearest';
            applyFilters(true);
            return;
        }
    } catch {}

    if (!sessionStorage.getItem('salonhub_geo_prompted') && navigator.geolocation) {
        sessionStorage.setItem('salonhub_geo_prompted', '1');
        detectLocation(true);
    }
});

const activeFilterCount = computed(() => {
    let count = 0;
    ['city', 'pin_code', 'distance', 'salon_type', 'category', 'min_rating', 'min_price', 'max_price'].forEach((k) => {
        if (form[k]) count++;
    });
    if (form.has_offers) count++;
    if (form.open_now) count++;
    return count;
});
</script>

<template>
    <AppLayout>
        <!-- Hero Section -->
        <section class="relative border-b border-light-outline-variant/50 dark:border-dark-outline-variant/50 bg-light-surface-container-low dark:bg-dark-surface-container-low">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-14">
                <div class="max-w-3xl">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-light-secondary-container dark:bg-dark-secondary-container text-light-on-secondary-container dark:text-dark-on-secondary-container text-xs font-medium">
                        <Sparkles class="w-3.5 h-3.5 text-gold" />
                        {{ t('hero.eyebrow') }}
                    </span>
                    <h1 class="font-display text-3xl sm:text-5xl font-bold tracking-tight mt-4 leading-tight text-light-on-surface dark:text-dark-on-surface">
                        {{ t('hero.title') }}
                    </h1>
                    <p class="mt-3 text-sm sm:text-base text-light-on-surface-variant dark:text-dark-on-surface-variant max-w-2xl">
                        {{ t('hero.subtitle') }}
                    </p>
                </div>

                <!-- Search & Location Bar -->
                <form @submit.prevent="applyFilters" class="mt-7 p-2 rounded-2xl sm:rounded-full bg-light-surface-container-lowest dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shadow-sm">
                    <div class="flex-1 flex items-center gap-2.5 px-3 py-2">
                        <Search class="w-4 h-4 text-light-outline shrink-0" />
                        <input
                            v-model="form.q"
                            type="text"
                            :placeholder="t('hero.search_placeholder')"
                            class="w-full bg-transparent border-none focus:ring-0 text-sm p-0 text-light-on-surface dark:text-dark-on-surface"
                        />
                    </div>
                    <div class="hidden sm:block w-px h-7 bg-light-outline-variant/60"></div>
                    <div class="flex items-center gap-2 px-3 py-2 sm:w-56">
                        <MapPin class="w-4 h-4 text-gold shrink-0" />
                        <select v-model="form.city" @change="applyFilters" class="w-full bg-transparent border-none focus:ring-0 text-sm p-0 text-light-on-surface dark:text-dark-on-surface">
                            <option value="">All Cities</option>
                            <option v-for="c in cities" :key="c.id" :value="c.name_en">
                                {{ localized(c, 'name') }}
                            </option>
                        </select>
                    </div>
                    <button
                        type="button"
                        @click="detectLocation(false)"
                        :disabled="locating"
                        :class="locationActive ? 'border-gold bg-light-secondary-container/50 text-light-on-secondary-container' : 'border-light-outline-variant dark:border-dark-outline-variant'"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-full border text-xs font-medium hover:border-gold cursor-pointer"
                    >
                        <Navigation class="w-3.5 h-3.5 text-gold" />
                        <span>{{ locating ? '...' : t('hero.detect_location') }}</span>
                    </button>
                    <button
                        type="submit"
                        class="px-6 py-2.5 rounded-full bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary text-sm font-medium hover:opacity-90 cursor-pointer"
                    >
                        {{ t('hero.search_btn') }}
                    </button>
                </form>

                <!-- Horizontal Categories -->
                <div class="mt-6 flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
                    <button
                        type="button"
                        @click="form.category = ''; applyFilters()"
                        :class="!form.category ? 'bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary' : 'bg-light-surface-container-lowest dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant'"
                        class="px-4 py-1.5 rounded-full text-xs font-medium shrink-0 cursor-pointer transition-colors"
                    >
                        All
                    </button>
                    <button
                        v-for="cat in categories"
                        :key="cat.id"
                        type="button"
                        @click="form.category = cat.slug; applyFilters()"
                        :class="form.category === cat.slug ? 'bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary' : 'bg-light-surface-container-lowest dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant'"
                        class="px-4 py-1.5 rounded-full text-xs font-medium shrink-0 cursor-pointer transition-colors"
                    >
                        {{ localized(cat, 'name') }}
                    </button>
                </div>
            </div>
        </section>

        <!-- Discovery Toolbar & Results -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
                <div>
                    <h2 class="font-display text-2xl font-bold">{{ t('discovery.nearby_salons') }}</h2>
                    <p class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant mt-0.5">
                        {{ t('discovery.results_count', { count: salons.total }) }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="showFilters = !showFilters"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface-container-lowest dark:bg-dark-surface-container text-xs font-medium cursor-pointer"
                    >
                        <SlidersHorizontal class="w-3.5 h-3.5" />
                        <span>{{ t('discovery.filters') }}</span>
                        <span v-if="activeFilterCount" class="px-1.5 py-0.2 rounded-full bg-gold text-white text-[10px]">{{ activeFilterCount }}</span>
                    </button>

                    <select v-model="form.sort" @change="applyFilters" class="px-3.5 py-2 rounded-full border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface-container-lowest dark:bg-dark-surface-container text-xs">
                        <option value="recommended">{{ t('discovery.sort_recommended') }}</option>
                        <option value="nearest">{{ t('discovery.sort_nearest') }}</option>
                        <option value="rating">{{ t('discovery.sort_rating') }}</option>
                        <option value="reviews">{{ t('discovery.sort_reviews') }}</option>
                        <option value="price_low">{{ t('discovery.sort_price_low') }}</option>
                        <option value="price_high">{{ t('discovery.sort_price_high') }}</option>
                        <option value="popular">{{ t('discovery.sort_popular') }}</option>
                    </select>

                    <div class="inline-flex rounded-full border border-light-outline-variant dark:border-dark-outline-variant p-0.5 bg-light-surface-container-lowest dark:bg-dark-surface-container text-xs">
                        <button type="button" @click="viewMode = 'list'" :class="viewMode === 'list' ? 'bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary' : ''" class="px-3 py-1.5 rounded-full flex items-center gap-1 cursor-pointer">
                            <LayoutGrid class="w-3.5 h-3.5" /> {{ t('discovery.list_view') }}
                        </button>
                        <button type="button" @click="viewMode = 'map'" :class="viewMode === 'map' ? 'bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary' : ''" class="px-3 py-1.5 rounded-full flex items-center gap-1 cursor-pointer">
                            <MapIcon class="w-3.5 h-3.5" /> {{ t('discovery.map_view') }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Combined Filter Panel -->
            <div v-if="showFilters" class="mb-6 rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant p-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                    <div>
                        <label class="block font-medium mb-1">{{ t('discovery.salon_type') }}</label>
                        <select v-model="form.salon_type" class="w-full rounded-xl border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-xs">
                            <option value="">All Types</option>
                            <option value="unisex">Unisex Salon</option>
                            <option value="women">Women's Salon / Parlour</option>
                            <option value="men">Men's Salon</option>
                            <option value="spa">Spa</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium mb-1">{{ t('discovery.rating') }}</label>
                        <select v-model="form.min_rating" class="w-full rounded-xl border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-xs">
                            <option value="">Any Rating</option>
                            <option value="4.5">4.5+ Stars</option>
                            <option value="4">4+ Stars</option>
                            <option value="3">3+ Stars</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium mb-1">{{ t('discovery.distance') }}</label>
                        <select v-model="form.distance" class="w-full rounded-xl border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-xs">
                            <option value="">Any Distance</option>
                            <option value="1">Within 1 km</option>
                            <option value="3">Within 3 km</option>
                            <option value="5">Within 5 km</option>
                            <option value="10">Within 10 km</option>
                            <option value="20">Within 20 km</option>
                            <option value="50">Within 50 km</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-medium mb-1">PIN Code / Area</label>
                        <input v-model="form.pin_code" type="text" placeholder="e.g. 400050" class="w-full rounded-xl border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-xs" />
                    </div>
                    <div>
                        <label class="block font-medium mb-1">Min Price (₹)</label>
                        <input v-model="form.min_price" type="number" placeholder="199" class="w-full rounded-xl border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-xs" />
                    </div>
                    <div>
                        <label class="block font-medium mb-1">Max Price (₹)</label>
                        <input v-model="form.max_price" type="number" placeholder="2500" class="w-full rounded-xl border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-xs" />
                    </div>
                    <div class="flex items-end gap-4 sm:col-span-2">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" v-model="form.open_now" class="rounded text-gold" />
                            <span>{{ t('discovery.open_now') }}</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" v-model="form.has_offers" class="rounded text-gold" />
                            <span>{{ t('discovery.trending_offers') }}</span>
                        </label>
                    </div>
                </div>
                <div class="mt-4 pt-3 border-t border-light-outline-variant/40 flex items-center justify-end gap-3">
                    <button type="button" @click="clearFilters" class="px-4 py-2 rounded-full text-xs text-light-on-surface-variant hover:underline cursor-pointer">
                        {{ t('discovery.clear_filters') }}
                    </button>
                    <button type="button" @click="applyFilters" class="px-5 py-2 rounded-full bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary text-xs font-medium cursor-pointer">
                        {{ t('discovery.apply_filters') }}
                    </button>
                </div>
            </div>

            <!-- Map View -->
            <div v-if="viewMode === 'map'" class="mb-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 rounded-2xl overflow-hidden border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface-container min-h-[420px] relative">
                    <iframe
                        v-if="salons.data.length"
                        class="w-full h-[420px] border-0"
                        loading="lazy"
                        :src="`https://www.openstreetmap.org/export/embed.html?bbox=${Number(salons.data[0].longitude || 72.8) - 0.12}%2C${Number(salons.data[0].latitude || 19.0) - 0.12}%2C${Number(salons.data[0].longitude || 72.8) + 0.12}%2C${Number(salons.data[0].latitude || 19.0) + 0.12}&layer=mapnik&marker=${salons.data[0].latitude}%2C${salons.data[0].longitude}`"
                    ></iframe>
                </div>
                <div class="space-y-3 max-h-[420px] overflow-y-auto pr-1">
                    <Link
                        v-for="s in salons.data"
                        :key="s.id"
                        :href="`/salon/${s.slug}`"
                        class="block p-3.5 rounded-xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant hover:border-gold"
                    >
                        <div class="flex justify-between items-start gap-2">
                            <span class="font-display font-semibold text-sm">{{ localized(s, 'name') }}</span>
                            <span class="font-mono text-xs text-gold">★ {{ Number(s.avg_rating).toFixed(1) }}</span>
                        </div>
                        <p class="text-xs text-light-on-surface-variant mt-1">{{ s.area }}, {{ s.city }}</p>
                        <p class="font-mono text-xs mt-2">{{ t('discovery.starting_from', { price: s.starting_price_inr }) }}</p>
                    </Link>
                </div>
            </div>

            <!-- List View -->
            <div v-else-if="salons.data.length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <SalonCard v-for="salon in salons.data" :key="salon.id" :salon="salon" />
            </div>

            <!-- Empty State -->
            <div v-else class="rounded-2xl border border-dashed border-light-outline-variant p-12 text-center">
                <p class="font-display text-xl font-semibold">{{ t('discovery.no_results') }}</p>
                <p class="text-sm text-light-on-surface-variant mt-1">{{ t('discovery.no_results_hint') }}</p>
                <button @click="clearFilters" class="mt-4 px-5 py-2 rounded-full bg-light-primary text-light-on-primary text-xs font-medium cursor-pointer">
                    {{ t('discovery.clear_filters') }}
                </button>
            </div>

            <!-- Pagination -->
            <div v-if="salons.links && salons.links.length > 3" class="mt-8 flex justify-center gap-1.5">
                <Link
                    v-for="link in salons.links"
                    :key="link.label"
                    :href="link.url || '#'"
                    v-html="link.label"
                    :class="[
                        link.active ? 'bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary' : 'bg-light-surface-container-lowest dark:bg-dark-surface-container border border-light-outline-variant',
                        !link.url ? 'opacity-40 pointer-events-none' : ''
                    ]"
                    class="px-3 py-1.5 rounded-full text-xs"
                />
            </div>
        </section>

        <!-- Trending Offers -->
        <section v-if="offers.length" class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
            <h2 class="font-display text-2xl font-bold mb-4">{{ t('discovery.trending_offers') }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div v-for="offer in offers" :key="offer.id" class="rounded-2xl bg-light-secondary-container/60 dark:bg-dark-surface-container-low border border-gold/40 p-5 flex items-center justify-between gap-3">
                    <div>
                        <span class="inline-flex items-center gap-1 text-[11px] uppercase tracking-wider text-light-secondary dark:text-dark-secondary font-medium">
                            <Tag class="w-3 h-3" /> Promo
                        </span>
                        <p class="font-medium text-sm mt-1">{{ localized(offer, 'title') }}</p>
                    </div>
                    <span class="font-mono text-xs font-bold px-3 py-1.5 rounded-lg bg-light-primary-container text-gold tracking-wider">
                        {{ offer.code }}
                    </span>
                </div>
            </div>
        </section>

        <!-- Customer Testimonials -->
        <section v-if="testimonials.length" class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
            <h2 class="font-display text-2xl font-bold mb-4">Verified Client Stories</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <div v-for="rev in testimonials" :key="rev.id" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/60 p-5">
                    <div class="flex items-center gap-1 text-gold text-xs mb-2">
                        <Star v-for="n in rev.salon_rating" :key="n" class="w-3.5 h-3.5 fill-current" />
                    </div>
                    <p class="text-sm text-light-on-surface dark:text-dark-on-surface leading-relaxed">"{{ rev.comment }}"</p>
                    <div class="mt-4 pt-3 border-t border-light-outline-variant/40 flex items-center justify-between text-xs text-light-on-surface-variant">
                        <span class="font-medium">{{ rev.customer?.name }}</span>
                        <Link v-if="rev.salon" :href="`/salon/${rev.salon.slug}`" class="text-light-secondary hover:underline">
                            {{ localized(rev.salon, 'name') }}
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    </AppLayout>
</template>
