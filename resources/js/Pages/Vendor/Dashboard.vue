<script setup>
import { ref, computed } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Components/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useI18n } from '@/composables/useI18n';
import { QrCode, Download, RefreshCw, Plus, Trash2, Calendar, DollarSign, Users, Scissors } from 'lucide-vue-next';

const props = defineProps({
    salon: { type: Object, required: true },
    qrCode: { type: Object, required: true },
    qrSvg: { type: String, required: true },
    bookings: { type: Array, default: () => [] },
    services: { type: Array, default: () => [] },
    workers: { type: Array, default: () => [] },
    blockedSlots: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    serviceTypes: { type: Array, default: () => [] },
    earnings: { type: Array, default: () => [] },
    stats: { type: Object, required: true },
});

const { t, localized } = useI18n();
const activeTab = ref('bookings');
const calendarDate = ref(new Date().toISOString().slice(0, 10));

const dayBookings = computed(() =>
    props.bookings.filter((b) => b.booking_date === calendarDate.value)
);

const serviceForm = useForm({
    category_id: props.categories[0]?.id || '',
    name_en: '',
    name_hi: '',
    description_en: '',
    description_hi: '',
    price_inr: 499,
    discounted_price_inr: '',
    duration_minutes: 30,
});

const workerForm = useForm({
    name: '',
    phone: '',
    designation_en: 'Senior Stylist',
    designation_hi: 'सीनियर स्टाइलिस्ट',
    experience_years: 3,
    specialization_en: '',
    specialization_hi: '',
});

const blockForm = useForm({
    worker_id: '',
    blocked_date: new Date().toISOString().slice(0, 10),
    start_time: '13:00',
    end_time: '14:00',
    reason: 'Lunch / Staff Break',
});

const salonForm = useForm({
    name_en: props.salon.name_en,
    name_hi: props.salon.name_hi,
    description_en: props.salon.description_en || '',
    description_hi: props.salon.description_hi || '',
    salon_type: props.salon.salon_type,
    phone: props.salon.phone,
    email: props.salon.email || '',
    address_line: props.salon.address_line,
    area: props.salon.area,
    city: props.salon.city,
    pin_code: props.salon.pin_code,
    latitude: props.salon.latitude || '',
    longitude: props.salon.longitude || '',
    cover_image_url: props.salon.cover_image_url || '',
    logo_url: props.salon.logo_url || '',
    cover_image: null,
    logo: null,
    policies_en: props.salon.policies_en || '',
    policies_hi: props.salon.policies_hi || '',
});

const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
const hoursForm = useForm({
    hours: dayNames.map((_, dow) => {
        const existing = (props.salon.hours || []).find((h) => h.day_of_week === dow);
        return {
            day_of_week: dow,
            open_time: existing ? existing.open_time.slice(0, 5) : '09:30',
            close_time: existing ? existing.close_time.slice(0, 5) : '21:00',
            is_closed: existing ? Boolean(existing.is_closed) : false,
        };
    }),
});

const galleryForm = useForm({
    image: null,
    image_url: '',
    caption_en: '',
    caption_hi: '',
});

const googleSyncForm = useForm({
    google_place_id: props.salon.google_place_id || '',
});

function syncGoogleReviews() {
    googleSyncForm.post('/vendor/google-reviews/sync', { preserveScroll: true });
}

function saveHours() {
    hoursForm.put('/vendor/hours', { preserveScroll: true });
}

function addGalleryImage() {
    galleryForm.post('/vendor/gallery', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => galleryForm.reset('image', 'image_url', 'caption_en', 'caption_hi'),
    });
}

function updateBookingStatus(id, status) {
    router.post(`/vendor/bookings/${id}/status`, { status }, { preserveScroll: true });
}

function addService() {
    serviceForm.post('/vendor/services', { preserveScroll: true, onSuccess: () => serviceForm.reset('name_en', 'name_hi', 'description_en', 'description_hi', 'discounted_price_inr') });
}

function deleteService(id) {
    if (confirm('Delete this service?')) router.delete(`/vendor/services/${id}`, { preserveScroll: true });
}

function addWorker() {
    workerForm.post('/vendor/workers', { preserveScroll: true, onSuccess: () => workerForm.reset('name', 'phone', 'specialization_en', 'specialization_hi') });
}

function addBlockedSlot() {
    blockForm.post('/vendor/blocked-slots', { preserveScroll: true });
}

function saveSalonProfile() {
    salonForm.post('/vendor/salon', { forceFormData: true, preserveScroll: true });
}
</script>

<template>
    <AppLayout>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="font-display text-2xl sm:text-3xl font-bold">{{ localized(salon, 'name') }}</h1>
                        <StatusBadge :status="salon.status" />
                    </div>
                    <p class="text-xs text-light-on-surface-variant mt-1">{{ t('vendor.dashboard_title') }} · {{ salon.area }}, {{ salon.city }}</p>
                </div>
            </div>

            <!-- KPIs -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/60 p-4">
                    <span class="text-xs text-light-outline">{{ t('vendor.todays_bookings') }}</span>
                    <div class="font-mono text-2xl font-bold mt-1">{{ stats.todays_bookings }}</div>
                    <span class="text-[11px] text-light-outline">{{ stats.upcoming_bookings }} upcoming</span>
                </div>
                <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/60 p-4">
                    <span class="text-xs text-light-outline">{{ t('vendor.monthly_revenue') }}</span>
                    <div class="font-mono text-2xl font-bold mt-1 text-success">₹{{ stats.net_earnings }}</div>
                    <span class="text-[11px] text-light-outline">Gross: ₹{{ stats.total_revenue }}</span>
                </div>
                <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/60 p-4">
                    <span class="text-xs text-light-outline">{{ t('vendor.qr_scans') }}</span>
                    <div class="font-mono text-2xl font-bold mt-1 text-gold">{{ stats.qr_scans }}</div>
                    <span class="text-[11px] text-light-outline">{{ stats.qr_bookings }} {{ t('vendor.qr_bookings') }}</span>
                </div>
                <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/60 p-4">
                    <span class="text-xs text-light-outline">{{ t('vendor.qr_conversion') }}</span>
                    <div class="font-mono text-2xl font-bold mt-1">{{ stats.qr_conversion }}%</div>
                    <span class="text-[11px] text-light-outline">QR Rev: ₹{{ stats.qr_revenue }}</span>
                </div>
            </div>

            <!-- Tabs -->
            <div class="flex gap-2 overflow-x-auto no-scrollbar pb-2 mb-6 border-b border-light-outline-variant/50">
                <button v-for="tab in [
                    { id: 'bookings', label: t('vendor.bookings') },
                    { id: 'qr', label: t('vendor.qr_code') },
                    { id: 'services', label: t('vendor.services') },
                    { id: 'workers', label: t('vendor.workers') },
                    { id: 'calendar', label: t('vendor.calendar') },
                    { id: 'earnings', label: t('vendor.earnings') },
                    { id: 'profile', label: t('vendor.salon_profile') }
                ]" :key="tab.id" @click="activeTab = tab.id" :class="activeTab === tab.id ? 'bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary' : 'text-light-on-surface-variant'" class="px-4 py-2 rounded-full text-xs font-medium shrink-0 cursor-pointer">
                    {{ tab.label }}
                </button>
            </div>

            <!-- Bookings -->
            <div v-if="activeTab === 'bookings'" class="space-y-3">
                <div v-for="b in bookings" :key="b.id" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/70 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-xs font-bold">{{ b.booking_code }}</span>
                            <StatusBadge :status="b.status" />
                            <StatusBadge :status="b.payment_status" />
                            <span v-if="b.booking_source === 'qr'" class="px-2 py-0.5 rounded-full bg-light-secondary-container text-light-on-secondary-container text-[10px]">QR</span>
                        </div>
                        <div class="font-medium text-sm mt-1">{{ b.customer?.name }} ({{ b.customer?.phone }})</div>
                        <div class="text-xs text-light-on-surface-variant">
                            {{ b.booking_date }} · {{ new Date(b.start_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }} · Stylist: {{ b.worker?.name }}
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono font-bold mr-2">₹{{ b.total_amount_inr }}</span>
                        <button v-if="b.status === 'confirmed'" @click="updateBookingStatus(b.id, 'arrived')" class="px-3 py-1.5 rounded-full border border-light-outline-variant text-xs cursor-pointer">Arrived</button>
                        <button v-if="['confirmed', 'arrived', 'in_service'].includes(b.status)" @click="updateBookingStatus(b.id, 'completed')" class="px-3 py-1.5 rounded-full bg-success text-white text-xs cursor-pointer">Complete</button>
                        <button v-if="['pending', 'confirmed'].includes(b.status)" @click="updateBookingStatus(b.id, 'cancelled')" class="px-3 py-1.5 rounded-full bg-light-error-container text-light-on-error-container text-xs cursor-pointer">Cancel</button>
                    </div>
                </div>
            </div>

            <!-- My Salon QR Code & Print Stand -->
            <div v-if="activeTab === 'qr'" class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-gold/60 p-8 text-center">
                    <span class="text-[11px] uppercase tracking-widest text-gold font-medium">Atelier Gold Counter Stand</span>
                    <h2 class="font-display text-2xl font-bold mt-1">{{ localized(salon, 'name') }}</h2>
                    <div class="my-6 inline-block p-5 rounded-2xl bg-white border border-light-outline-variant" v-html="qrSvg"></div>
                    <p class="font-semibold text-base">{{ t('vendor.scan_to_book') }}</p>
                    <p class="text-sm text-light-secondary dark:text-dark-secondary mt-0.5">{{ t('vendor.scan_to_book_hi') }}</p>
                    <p class="mt-3 font-mono text-xs text-light-outline">{{ qrCode.qr_code_code }} · {{ qrCode.is_active ? 'Active' : 'Disabled' }}</p>
                </div>

                <div class="space-y-4">
                    <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-6 space-y-4">
                        <h3 class="font-display text-lg font-semibold">QR Actions &amp; Print Downloads</h3>
                        <p class="text-xs font-mono bg-light-surface-container dark:bg-dark-surface-container p-3 rounded-xl break-all">{{ qrCode.target_url }}</p>
                        <div class="flex flex-wrap gap-2.5">
                            <a href="/vendor/qr/download/a5" class="px-4 py-2.5 rounded-full bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary text-xs font-medium inline-flex items-center gap-1.5">
                                <Download class="w-3.5 h-3.5" /> {{ t('vendor.download_pdf_a5') }}
                            </a>
                            <a href="/vendor/qr/download/a4" class="px-4 py-2.5 rounded-full border border-light-outline-variant text-xs font-medium inline-flex items-center gap-1.5">
                                <Download class="w-3.5 h-3.5" /> {{ t('vendor.download_pdf_a4') }}
                            </a>
                            <a href="/vendor/qr/download/svg" class="px-4 py-2.5 rounded-full border border-light-outline-variant text-xs font-medium inline-flex items-center gap-1.5">
                                <Download class="w-3.5 h-3.5" /> {{ t('vendor.download_png') }}
                            </a>
                        </div>
                        <div class="pt-3 border-t border-light-outline-variant/40 flex gap-3">
                            <button @click="router.post('/vendor/qr/regenerate')" class="px-4 py-2 rounded-full border border-light-outline-variant text-xs inline-flex items-center gap-1.5 cursor-pointer">
                                <RefreshCw class="w-3.5 h-3.5" /> {{ t('vendor.regenerate_qr') }}
                            </button>
                            <button @click="router.post('/vendor/qr/toggle')" class="px-4 py-2 rounded-full border border-light-outline-variant text-xs cursor-pointer">
                                {{ qrCode.is_active ? 'Disable QR' : 'Enable QR' }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Services Management (EN + HI) -->
            <div v-if="activeTab === 'services'" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-3">
                    <div v-for="s in services" :key="s.id" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-4 flex items-center justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-medium text-sm">{{ s.name_en }} / {{ s.name_hi }}</span>
                                <span v-if="s.category" class="px-2 py-0.5 rounded-full bg-light-secondary-container text-light-on-secondary-container text-[10px]">
                                    {{ localized(s.category, 'name') }}
                                </span>
                            </div>
                            <div class="font-mono text-xs text-light-on-surface-variant mt-1">₹{{ s.discounted_price_inr || s.price_inr }} · {{ s.duration_minutes }} min</div>
                        </div>
                        <button @click="deleteService(s.id)" class="p-2 rounded-full text-light-error hover:bg-light-error-container cursor-pointer"><Trash2 class="w-4 h-4" /></button>
                    </div>
                </div>
                <form @submit.prevent="addService" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-5 space-y-3">
                    <h3 class="font-display font-semibold">Add Service (EN &amp; HI)</h3>
                    <div>
                        <label class="block text-[11px] font-medium mb-1">Service Type / Category</label>
                        <select v-model="serviceForm.category_id" class="w-full rounded-xl border-light-outline-variant text-xs" required>
                            <option v-for="c in categories" :key="c.id" :value="c.id">{{ localized(c, 'name') }}</option>
                        </select>
                    </div>
                    <input v-model="serviceForm.name_en" placeholder="Service Name (English)" required class="w-full rounded-xl border-light-outline-variant text-xs" />
                    <input v-model="serviceForm.name_hi" placeholder="सेवा का नाम (हिन्दी)" required class="w-full rounded-xl border-light-outline-variant text-xs" />
                    <div class="grid grid-cols-3 gap-2">
                        <input v-model="serviceForm.price_inr" type="number" placeholder="Price ₹" required class="rounded-xl border-light-outline-variant text-xs" />
                        <input v-model="serviceForm.discounted_price_inr" type="number" placeholder="Offer ₹" class="rounded-xl border-light-outline-variant text-xs" />
                        <input v-model="serviceForm.duration_minutes" type="number" placeholder="Mins" required class="rounded-xl border-light-outline-variant text-xs" />
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-full bg-light-primary text-light-on-primary text-xs font-medium cursor-pointer">Add Service</button>
                </form>
            </div>

            <!-- Workers Management -->
            <div v-if="activeTab === 'workers'" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div v-for="w in workers" :key="w.id" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-4">
                        <div class="font-medium text-sm">{{ w.name }}</div>
                        <div class="text-xs text-light-on-surface-variant">{{ w.designation_en }} / {{ w.designation_hi }}</div>
                        <div class="text-xs font-mono text-gold mt-1">{{ w.experience_years }} yrs · ★ {{ Number(w.avg_rating || 4.8).toFixed(1) }}</div>
                    </div>
                </div>
                <form @submit.prevent="addWorker" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-5 space-y-3">
                    <h3 class="font-display font-semibold">Add Stylist / Worker</h3>
                    <input v-model="workerForm.name" placeholder="Full Name" required class="w-full rounded-xl border-light-outline-variant text-xs" />
                    <input v-model="workerForm.designation_en" placeholder="Designation (EN)" required class="w-full rounded-xl border-light-outline-variant text-xs" />
                    <input v-model="workerForm.designation_hi" placeholder="पद (हिन्दी)" required class="w-full rounded-xl border-light-outline-variant text-xs" />
                    <input v-model="workerForm.experience_years" type="number" placeholder="Years Exp" required class="w-full rounded-xl border-light-outline-variant text-xs" />
                    <button type="submit" class="w-full py-2.5 rounded-full bg-light-primary text-light-on-primary text-xs font-medium cursor-pointer">Add Stylist</button>
                </form>
            </div>

            <!-- Slot Calendar & Blocked Slots -->
            <div v-if="activeTab === 'calendar'" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-5">
                    <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-5">
                        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                            <h3 class="font-display text-lg font-semibold">Worker-Wise Daily Schedule</h3>
                            <input v-model="calendarDate" type="date" class="rounded-xl border-light-outline-variant text-xs" />
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div v-for="w in workers" :key="w.id" class="rounded-xl border border-light-outline-variant/60 p-3.5 space-y-2">
                                <div class="font-medium text-sm border-b border-light-outline-variant/40 pb-2">{{ w.name }}</div>
                                <div v-for="b in dayBookings.filter((bk) => bk.worker_id === w.id)" :key="b.id" class="rounded-lg bg-light-secondary-container/40 dark:bg-dark-surface-container p-2.5 text-xs flex justify-between items-center">
                                    <div>
                                        <span class="font-mono font-bold">{{ new Date(b.start_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }}</span>
                                        <span class="block text-[11px] text-light-on-surface-variant">{{ b.customer?.name }}</span>
                                    </div>
                                    <StatusBadge :status="b.status" />
                                </div>
                                <p v-if="!dayBookings.filter((bk) => bk.worker_id === w.id).length" class="text-[11px] text-light-outline">No appointments on this date.</p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <h3 class="font-display font-semibold">Blocked Slots &amp; Breaks</h3>
                        <div v-for="bs in blockedSlots" :key="bs.id" class="rounded-xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-3.5 text-xs flex justify-between">
                            <span><strong>{{ bs.blocked_date }}</strong> · {{ bs.start_time }} - {{ bs.end_time }}</span>
                            <span class="text-light-outline">{{ bs.reason }}</span>
                        </div>
                    </div>
                </div>
                <form @submit.prevent="addBlockedSlot" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-5 space-y-3">
                    <h3 class="font-display font-semibold">Block Time Slot</h3>
                    <select v-model="blockForm.worker_id" class="w-full rounded-xl border-light-outline-variant text-xs">
                        <option value="">Entire Salon</option>
                        <option v-for="w in workers" :key="w.id" :value="w.id">{{ w.name }}</option>
                    </select>
                    <input v-model="blockForm.blocked_date" type="date" required class="w-full rounded-xl border-light-outline-variant text-xs" />
                    <div class="grid grid-cols-2 gap-2">
                        <input v-model="blockForm.start_time" type="time" required class="rounded-xl border-light-outline-variant text-xs" />
                        <input v-model="blockForm.end_time" type="time" required class="rounded-xl border-light-outline-variant text-xs" />
                    </div>
                    <input v-model="blockForm.reason" placeholder="Reason" class="w-full rounded-xl border-light-outline-variant text-xs" />
                    <button type="submit" class="w-full py-2.5 rounded-full bg-light-primary text-light-on-primary text-xs font-medium cursor-pointer">Block Slot</button>
                </form>
            </div>

            <!-- Earnings -->
            <div v-if="activeTab === 'earnings'" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-light-surface-container dark:bg-dark-surface-container">
                        <tr>
                            <th class="p-3.5">Booking</th>
                            <th class="p-3.5">Gross</th>
                            <th class="p-3.5">Commission</th>
                            <th class="p-3.5">Net Earning</th>
                            <th class="p-3.5">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="e in earnings" :key="e.id" class="border-t border-light-outline-variant/40">
                            <td class="p-3.5 font-mono">{{ e.booking?.booking_code }}</td>
                            <td class="p-3.5 font-mono">₹{{ e.gross_amount_inr }}</td>
                            <td class="p-3.5 font-mono text-light-error">-₹{{ e.commission_amount_inr }} ({{ e.commission_rate_pct }}%)</td>
                            <td class="p-3.5 font-mono font-bold text-success">₹{{ e.net_earning_inr }}</td>
                            <td class="p-3.5"><StatusBadge :status="e.status" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Salon Profile Editor -->
            <div v-if="activeTab === 'profile'" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-6">
                        <h3 class="font-display text-lg font-semibold mb-4">Studio Details, Banner &amp; Logo</h3>
                        <form @submit.prevent="saveSalonProfile" class="space-y-4 text-xs">
                            <!-- Banner & Logo Preview + Upload/URL -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div class="space-y-2">
                                    <label class="block font-medium">Banner / Cover Image</label>
                                    <img v-if="salonForm.cover_image_url" :src="salonForm.cover_image_url" class="w-full h-24 object-cover rounded-xl border border-light-outline-variant" />
                                    <input type="file" accept="image/*" @change="salonForm.cover_image = $event.target.files[0]" class="w-full text-xs" />
                                    <input v-model="salonForm.cover_image_url" placeholder="Or paste Banner Image URL" class="w-full rounded-xl text-xs" />
                                </div>
                                <div class="space-y-2">
                                    <label class="block font-medium">Studio Logo</label>
                                    <img v-if="salonForm.logo_url" :src="salonForm.logo_url" class="w-16 h-16 object-cover rounded-xl border border-light-outline-variant" />
                                    <input type="file" accept="image/*" @change="salonForm.logo = $event.target.files[0]" class="w-full text-xs" />
                                    <input v-model="salonForm.logo_url" placeholder="Or paste Logo URL" class="w-full rounded-xl text-xs" />
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <input v-model="salonForm.name_en" placeholder="Salon Name (EN)" required class="rounded-xl text-sm" />
                                <input v-model="salonForm.name_hi" placeholder="सैलून का नाम (HI)" required class="rounded-xl text-sm" />
                            </div>
                            <textarea v-model="salonForm.description_en" rows="2" placeholder="About Studio (EN)" class="w-full rounded-xl text-sm"></textarea>
                            <textarea v-model="salonForm.description_hi" rows="2" placeholder="स्टूडियो के बारे में (HI)" class="w-full rounded-xl text-sm"></textarea>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <select v-model="salonForm.salon_type" class="rounded-xl text-xs">
                                    <option value="unisex">Unisex</option>
                                    <option value="women">Women</option>
                                    <option value="men">Men</option>
                                    <option value="spa">Spa</option>
                                    <option value="beauty_parlour">Beauty Parlour</option>
                                    <option value="hair_salon">Hair Salon</option>
                                </select>
                                <input v-model="salonForm.phone" placeholder="Phone" required class="rounded-xl text-xs" />
                                <input v-model="salonForm.email" type="email" placeholder="Contact Email" class="rounded-xl text-xs" />
                            </div>
                            <input v-model="salonForm.address_line" placeholder="Street Address" required class="w-full rounded-xl text-xs" />
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                <input v-model="salonForm.area" placeholder="Area" required class="rounded-xl text-xs" />
                                <input v-model="salonForm.city" placeholder="City" required class="rounded-xl text-xs" />
                                <input v-model="salonForm.pin_code" placeholder="PIN" required class="rounded-xl text-xs" />
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <input v-model="salonForm.policies_en" placeholder="Salon Policies (EN)" class="rounded-xl text-xs" />
                                <input v-model="salonForm.policies_hi" placeholder="सैलून नीतियां (HI)" class="rounded-xl text-xs" />
                            </div>
                            <button type="submit" :disabled="salonForm.processing" class="px-6 py-2.5 rounded-full bg-light-primary text-light-on-primary text-xs font-medium cursor-pointer">
                                Save Studio Profile &amp; Banner
                            </button>
                        </form>
                    </div>

                    <!-- Opening Hours -->
                    <form @submit.prevent="saveHours" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-6 space-y-3 text-xs">
                        <div class="flex items-center justify-between">
                            <h3 class="font-display text-lg font-semibold">Opening Hours</h3>
                            <button type="submit" class="px-4 py-1.5 rounded-full bg-light-primary text-light-on-primary text-xs cursor-pointer">Save Hours</button>
                        </div>
                        <div v-for="(h, idx) in hoursForm.hours" :key="h.day_of_week" class="grid grid-cols-4 gap-2 items-center">
                            <span class="font-medium">{{ dayNames[idx] }}</span>
                            <input v-model="h.open_time" type="time" :disabled="h.is_closed" class="rounded-xl text-xs" />
                            <input v-model="h.close_time" type="time" :disabled="h.is_closed" class="rounded-xl text-xs" />
                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="checkbox" v-model="h.is_closed" />
                                <span>Closed</span>
                            </label>
                        </div>
                    </form>

                    <!-- Studio Gallery -->
                    <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-6 space-y-4 text-xs">
                        <h3 class="font-display text-lg font-semibold">Studio Gallery</h3>
                        <form @submit.prevent="addGalleryImage" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <input type="file" accept="image/*" @change="galleryForm.image = $event.target.files[0]" class="text-xs" />
                            <input v-model="galleryForm.image_url" placeholder="Or paste Image URL" class="rounded-xl text-xs" />
                            <input v-model="galleryForm.caption_en" placeholder="Caption (EN)" class="rounded-xl text-xs" />
                            <input v-model="galleryForm.caption_hi" placeholder="कैप्शन (HI)" class="rounded-xl text-xs" />
                            <button type="submit" class="sm:col-span-2 py-2 rounded-full bg-light-primary text-light-on-primary text-xs font-medium cursor-pointer">Add to Gallery</button>
                        </form>
                        <div v-if="salon.images?.length" class="grid grid-cols-2 sm:grid-cols-3 gap-3 pt-2">
                            <div v-for="img in salon.images" :key="img.id" class="relative rounded-xl overflow-hidden border border-light-outline-variant">
                                <img :src="img.image_url" class="w-full h-24 object-cover" />
                                <button type="button" @click="router.delete(`/vendor/gallery/${img.id}`)" class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-black/70 text-white text-xs cursor-pointer">×</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Google Maps Reviews Sync -->
                <form @submit.prevent="syncGoogleReviews" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-gold/60 p-6 space-y-3 text-xs self-start">
                    <h3 class="font-display text-lg font-semibold">Google Maps Reviews Sync</h3>
                    <p class="text-light-on-surface-variant">Import &amp; refresh customer reviews from your Google Business Profile.</p>
                    <div>
                        <label class="block font-medium mb-1">Google Place ID (Optional)</label>
                        <input v-model="googleSyncForm.google_place_id" placeholder="ChIJ... (auto-detected if blank)" class="w-full rounded-xl text-xs" />
                        <p v-if="googleSyncForm.errors.google_place_id" class="text-light-error mt-1">{{ googleSyncForm.errors.google_place_id }}</p>
                    </div>
                    <p v-if="salon.google_reviews_synced_at" class="text-[11px] text-light-outline">
                        Last synced: {{ new Date(salon.google_reviews_synced_at).toLocaleString() }}
                    </p>
                    <button type="submit" :disabled="googleSyncForm.processing" class="w-full py-2.5 rounded-full bg-gold text-white font-medium cursor-pointer">
                        {{ googleSyncForm.processing ? 'Syncing...' : 'Sync Google Maps Reviews' }}
                    </button>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
