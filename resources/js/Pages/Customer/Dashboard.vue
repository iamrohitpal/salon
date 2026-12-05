<script setup>
import { ref, computed, onMounted } from 'vue';
import { router, useForm, Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Components/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useI18n } from '@/composables/useI18n';
import { Calendar, Download, Star, Heart, MapPin, User, XCircle } from 'lucide-vue-next';

const props = defineProps({
    bookings: { type: Array, default: () => [] },
    favourites: { type: Array, default: () => [] },
    addresses: { type: Array, default: () => [] },
    pendingReviewBooking: { type: Object, default: null },
    reviewBookingId: { type: Number, default: null },
    stats: { type: Object, required: true },
});

const { t, localized } = useI18n();
const user = computed(() => usePage().props.auth.user);
const activeTab = ref('upcoming');

const upcomingBookings = computed(() => props.bookings.filter((b) => ['pending', 'confirmed', 'arrived', 'in_service'].includes(b.status)));
const completedBookings = computed(() => props.bookings.filter((b) => b.status === 'completed'));
const cancelledBookings = computed(() => props.bookings.filter((b) => ['cancelled', 'rejected'].includes(b.status)));

const reviewModalBooking = ref(null);
const reviewForm = useForm({ salon_rating: 5, worker_rating: 5, comment: '' });

onMounted(() => {
    if (props.reviewBookingId) {
        const target = props.bookings.find(
            (b) => b.id === props.reviewBookingId && b.status === 'completed' && !b.review
        );
        if (target) {
            reviewModalBooking.value = target;
        }
    }
});

const rescheduleModalBooking = ref(null);
const rescheduleForm = useForm({ booking_date: '', start_time: '11:00' });

const addressForm = useForm({ label: 'Home', address_line: '', area: '', city: 'Mumbai', pin_code: '' });
const profileForm = useForm({ name: user.value?.name || '', phone: user.value?.phone || '' });

function cancelBooking(id) {
    if (!confirm('Cancel this appointment?')) return;
    router.post(`/customer/bookings/${id}/cancel`, { reason: 'Cancelled by customer' }, { preserveScroll: true });
}

function submitReview() {
    reviewForm.post(`/customer/bookings/${reviewModalBooking.value.id}/review`, {
        preserveScroll: true,
        onSuccess: () => { reviewModalBooking.value = null; reviewForm.reset(); },
    });
}

function submitReschedule() {
    rescheduleForm.post(`/customer/bookings/${rescheduleModalBooking.value.id}/reschedule`, {
        preserveScroll: true,
        onSuccess: () => { rescheduleModalBooking.value = null; },
    });
}

function saveAddress() {
    addressForm.post('/customer/addresses', { preserveScroll: true, onSuccess: () => addressForm.reset('address_line', 'area', 'pin_code') });
}

function saveProfile() {
    profileForm.put('/customer/profile', { preserveScroll: true });
}
</script>

<template>
    <AppLayout>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="font-display text-2xl sm:text-3xl font-bold">{{ t('customer.dashboard_title') }}</h1>
                    <p class="text-xs text-light-on-surface-variant mt-1">{{ user.name }} · {{ user.email }}</p>
                </div>
                <Link href="/salons" class="px-5 py-2.5 rounded-full bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary text-xs font-medium self-start">
                    + {{ t('discovery.book_now') }}
                </Link>
            </div>

            <!-- Pending Review Prompt After Booking Completion -->
            <div v-if="pendingReviewBooking" class="mb-6 rounded-2xl bg-light-secondary-container/70 dark:bg-dark-secondary-container/40 border border-gold/60 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-gold text-white flex items-center justify-center shrink-0">
                        <Star class="w-5 h-5 fill-current" />
                    </div>
                    <div>
                        <span class="text-[11px] uppercase tracking-wider font-medium text-light-secondary dark:text-dark-secondary">
                            {{ t('status.completed') }} · {{ pendingReviewBooking.booking_code }}
                        </span>
                        <h2 class="font-display text-lg font-bold">
                            {{ localized(pendingReviewBooking.salon, 'name') }}
                        </h2>
                        <p class="text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant">
                            How was your experience with {{ pendingReviewBooking.worker?.name || t('salon.any_stylist') }}? Share your verified review.
                        </p>
                    </div>
                </div>
                <button
                    type="button"
                    @click="reviewModalBooking = pendingReviewBooking"
                    class="px-5 py-2.5 rounded-full bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary text-xs font-medium shrink-0 cursor-pointer inline-flex items-center gap-1.5"
                >
                    <Star class="w-3.5 h-3.5 fill-current text-gold dark:text-dark-on-secondary" />
                    {{ t('customer.write_review') }}
                </button>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
                <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/60 p-4">
                    <span class="text-xs text-light-outline">Total Bookings</span>
                    <div class="font-mono text-2xl font-bold mt-1">{{ stats.total }}</div>
                </div>
                <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/60 p-4">
                    <span class="text-xs text-light-outline">{{ t('customer.upcoming') }}</span>
                    <div class="font-mono text-2xl font-bold mt-1 text-gold">{{ stats.upcoming }}</div>
                </div>
                <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/60 p-4">
                    <span class="text-xs text-light-outline">{{ t('customer.completed') }}</span>
                    <div class="font-mono text-2xl font-bold mt-1 text-success">{{ stats.completed }}</div>
                </div>
                <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/60 p-4">
                    <span class="text-xs text-light-outline">Total Spent</span>
                    <div class="font-mono text-2xl font-bold mt-1">₹{{ stats.total_spent }}</div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="flex gap-2 overflow-x-auto no-scrollbar pb-2 mb-6 border-b border-light-outline-variant/50">
                <button v-for="tab in ['upcoming', 'completed', 'cancelled', 'favourites', 'addresses', 'profile']" :key="tab" @click="activeTab = tab" :class="activeTab === tab ? 'bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary' : 'text-light-on-surface-variant'" class="px-4 py-2 rounded-full text-xs font-medium capitalize shrink-0 cursor-pointer">
                    {{ t(`customer.${tab}`) !== `customer.${tab}` ? t(`customer.${tab}`) : tab }}
                </button>
            </div>

            <!-- Bookings List -->
            <div v-if="['upcoming', 'completed', 'cancelled'].includes(activeTab)" class="space-y-4">
                <div v-for="b in (activeTab === 'upcoming' ? upcomingBookings : activeTab === 'completed' ? completedBookings : cancelledBookings)" :key="b.id" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/70 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <span class="font-mono text-xs font-bold text-light-secondary">{{ b.booking_code }}</span>
                            <StatusBadge :status="b.status" />
                            <span v-if="b.booking_source === 'qr'" class="px-2 py-0.5 rounded-full bg-light-secondary-container text-light-on-secondary-container text-[10px]">QR</span>
                        </div>
                        <Link :href="`/salon/${b.salon.slug}`" class="font-display text-lg font-semibold mt-1 block hover:underline">
                            {{ localized(b.salon, 'name') }}
                        </Link>
                        <p class="text-xs text-light-on-surface-variant mt-0.5">
                            {{ b.booking_date }} · {{ new Date(b.start_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }} · Stylist: {{ b.worker?.name || t('salon.any_stylist') }}
                        </p>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            <span v-for="s in b.services" :key="s.id" class="px-2.5 py-0.5 rounded-full bg-light-surface-container dark:bg-dark-surface-container text-[11px]">
                                {{ localized(s, 'service_name') }}
                            </span>
                        </div>
                    </div>

                    <div class="flex flex-col sm:items-end gap-2 shrink-0">
                        <span class="font-mono text-lg font-bold">₹{{ b.total_amount_inr }}</span>
                        <div class="flex flex-wrap gap-2">
                            <a :href="`/customer/bookings/${b.id}/invoice`" class="px-3 py-1.5 rounded-full border border-light-outline-variant text-xs inline-flex items-center gap-1 hover:border-gold">
                                <Download class="w-3.5 h-3.5" /> PDF
                            </a>
                            <button v-if="activeTab === 'upcoming'" @click="rescheduleModalBooking = b; rescheduleForm.booking_date = b.booking_date" class="px-3 py-1.5 rounded-full border border-light-outline-variant text-xs hover:border-gold cursor-pointer">
                                {{ t('customer.reschedule') }}
                            </button>
                            <button v-if="activeTab === 'upcoming'" @click="cancelBooking(b.id)" class="px-3 py-1.5 rounded-full bg-light-error-container text-light-on-error-container text-xs cursor-pointer">
                                {{ t('customer.cancel_booking') }}
                            </button>
                            <button v-if="b.status === 'completed' && !b.review" @click="reviewModalBooking = b" class="px-3 py-1.5 rounded-full bg-gold text-white text-xs cursor-pointer inline-flex items-center gap-1">
                                <Star class="w-3.5 h-3.5" /> {{ t('customer.write_review') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Favourites -->
            <div v-if="activeTab === 'favourites'" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <Link v-for="f in favourites" :key="f.id" :href="`/salon/${f.salon.slug}`" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-4 hover:border-gold">
                    <div class="font-display font-semibold">{{ localized(f.salon, 'name') }}</div>
                    <div class="text-xs text-light-on-surface-variant mt-1">{{ f.salon.area }}, {{ f.salon.city }}</div>
                    <div class="mt-2 font-mono text-xs text-gold">★ {{ Number(f.salon.avg_rating).toFixed(1) }} · From ₹{{ f.salon.starting_price_inr }}</div>
                </Link>
            </div>

            <!-- Addresses -->
            <div v-if="activeTab === 'addresses'" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-3">
                    <div v-for="addr in addresses" :key="addr.id" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-4">
                        <span class="text-xs font-bold uppercase text-gold">{{ addr.label }}</span>
                        <p class="text-sm mt-1">{{ addr.address_line }}, {{ addr.area }}, {{ addr.city }} - {{ addr.pin_code }}</p>
                    </div>
                </div>
                <form @submit.prevent="saveAddress" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-5 space-y-3">
                    <h3 class="font-display font-semibold">Add Address</h3>
                    <input v-model="addressForm.label" placeholder="Label (Home / Work)" required class="w-full rounded-xl border-light-outline-variant text-sm" />
                    <input v-model="addressForm.address_line" placeholder="Street Address" required class="w-full rounded-xl border-light-outline-variant text-sm" />
                    <div class="grid grid-cols-3 gap-2">
                        <input v-model="addressForm.area" placeholder="Area" class="rounded-xl border-light-outline-variant text-sm" />
                        <input v-model="addressForm.city" placeholder="City" required class="rounded-xl border-light-outline-variant text-sm" />
                        <input v-model="addressForm.pin_code" placeholder="PIN" class="rounded-xl border-light-outline-variant text-sm" />
                    </div>
                    <button type="submit" class="px-5 py-2 rounded-full bg-light-primary text-light-on-primary text-xs font-medium cursor-pointer">Save Address</button>
                </form>
            </div>

            <!-- Profile -->
            <div v-if="activeTab === 'profile'" class="max-w-md rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-6">
                <form @submit.prevent="saveProfile" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium mb-1">Full Name</label>
                        <input v-model="profileForm.name" type="text" required class="w-full rounded-xl border-light-outline-variant text-sm" />
                    </div>
                    <div>
                        <label class="block text-xs font-medium mb-1">Phone</label>
                        <input v-model="profileForm.phone" type="text" class="w-full rounded-xl border-light-outline-variant text-sm" />
                    </div>
                    <button type="submit" class="px-6 py-2.5 rounded-full bg-light-primary text-light-on-primary text-xs font-medium cursor-pointer">Update Profile</button>
                </form>
            </div>

            <!-- Review Modal -->
            <div v-if="reviewModalBooking" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div class="max-w-md w-full rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low p-6 space-y-4">
                    <div>
                        <h3 class="font-display text-xl font-bold">{{ t('customer.write_review') }}</h3>
                        <p class="text-xs text-light-on-surface-variant mt-0.5">
                            {{ localized(reviewModalBooking.salon, 'name') }} · {{ reviewModalBooking.booking_code }}
                        </p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="block font-medium mb-1.5">Salon Rating</label>
                            <div class="flex items-center gap-1">
                                <button v-for="n in [1,2,3,4,5]" :key="n" type="button" @click="reviewForm.salon_rating = n" class="p-1 cursor-pointer">
                                    <Star :class="n <= reviewForm.salon_rating ? 'fill-current text-gold' : 'text-light-outline-variant'" class="w-5 h-5" />
                                </button>
                            </div>
                        </div>
                        <div>
                            <label class="block font-medium mb-1.5">Stylist Rating</label>
                            <div class="flex items-center gap-1">
                                <button v-for="n in [1,2,3,4,5]" :key="n" type="button" @click="reviewForm.worker_rating = n" class="p-1 cursor-pointer">
                                    <Star :class="n <= reviewForm.worker_rating ? 'fill-current text-gold' : 'text-light-outline-variant'" class="w-5 h-5" />
                                </button>
                            </div>
                        </div>
                    </div>
                    <textarea v-model="reviewForm.comment" rows="3" placeholder="Share your experience with the salon and stylist..." class="w-full rounded-xl border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm"></textarea>
                    <p v-if="reviewForm.errors.review" class="text-xs text-light-error">{{ reviewForm.errors.review }}</p>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="reviewModalBooking = null" class="px-4 py-2 rounded-full text-xs cursor-pointer">Cancel</button>
                        <button type="button" @click="submitReview" :disabled="reviewForm.processing" class="px-5 py-2 rounded-full bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary text-xs font-medium cursor-pointer">
                            Submit Review
                        </button>
                    </div>
                </div>
            </div>

            <!-- Reschedule Modal -->
            <div v-if="rescheduleModalBooking" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <div class="max-w-sm w-full rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low p-6 space-y-4">
                    <h3 class="font-display text-lg font-bold">{{ t('customer.reschedule') }}</h3>
                    <input v-model="rescheduleForm.booking_date" type="date" class="w-full rounded-xl border-light-outline-variant text-sm" />
                    <input v-model="rescheduleForm.start_time" type="time" class="w-full rounded-xl border-light-outline-variant text-sm" />
                    <div class="flex justify-end gap-2">
                        <button @click="rescheduleModalBooking = null" class="px-4 py-2 rounded-full text-xs cursor-pointer">Close</button>
                        <button @click="submitReschedule" class="px-5 py-2 rounded-full bg-light-primary text-light-on-primary text-xs font-medium cursor-pointer">Confirm</button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
