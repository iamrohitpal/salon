<script setup>
import { ref, computed, watch, onMounted } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import AppLayout from '@/Components/AppLayout.vue';
import { useI18n } from '@/composables/useI18n';
import { Calendar, Clock, Tag, ShieldCheck, CreditCard, QrCode, Phone, User } from 'lucide-vue-next';

const props = defineProps({
    salon: { type: Object, required: true },
    initialServiceIds: { type: Array, default: () => [] },
    initialWorkerId: { type: Number, default: null },
});

const { t, localized } = useI18n();
const page = usePage();
const user = computed(() => page.props.auth?.user);

const customerPhone = ref('');
const customerName = ref('');
const phoneError = ref('');
const bookingError = ref('');

const selectedServiceIds = ref([...props.initialServiceIds]);
const selectedWorkerId = ref(props.initialWorkerId);
const bookingDate = ref(new Date(Date.now() + 86400000).toISOString().slice(0, 10));
const slots = ref([]);
const loadingSlots = ref(false);
const selectedTime = ref('');
const couponCode = ref('');
const couponError = ref('');
const quote = ref(null);
const paymentMethod = ref('pay_at_salon');
const notes = ref('');
const submitting = ref(false);

async function fetchSlots() {
    if (!selectedServiceIds.value.length || !bookingDate.value) {
        slots.value = [];
        return;
    }
    loadingSlots.value = true;
    selectedTime.value = '';
    try {
        const res = await axios.post(`/book/${props.salon.slug}/slots`, {
            date: bookingDate.value,
            service_ids: selectedServiceIds.value,
            worker_id: selectedWorkerId.value,
        });
        slots.value = res.data.slots || [];
    } finally {
        loadingSlots.value = false;
    }
}

async function fetchQuote() {
    if (!selectedServiceIds.value.length) return;
    couponError.value = '';
    try {
        const res = await axios.post(`/book/${props.salon.slug}/quote`, {
            service_ids: selectedServiceIds.value,
            coupon_code: couponCode.value || null,
            payment_method: paymentMethod.value,
        });
        quote.value = res.data;
    } catch (err) {
        if (err.response?.data?.errors?.coupon_code) {
            couponError.value = err.response.data.errors.coupon_code[0];
        }
    }
}

watch([bookingDate, selectedWorkerId, selectedServiceIds], () => {
    fetchSlots();
    fetchQuote();
}, { deep: true });

watch(paymentMethod, fetchQuote);

onMounted(() => {
    fetchSlots();
    fetchQuote();
});

async function confirmBooking() {
    bookingError.value = '';
    phoneError.value = '';

    if (!selectedTime.value) {
        bookingError.value = 'Please select an available time slot.';
        return;
    }
    if (!selectedServiceIds.value.length) {
        bookingError.value = 'Please select at least one service.';
        return;
    }
    if (!user.value && customerPhone.value.replace(/\D/g, '').length < 10) {
        phoneError.value = 'Please enter a valid 10-digit mobile number.';
        return;
    }

    submitting.value = true;
    try {
        let razorpayOrderId = null;
        if (paymentMethod.value !== 'pay_at_salon') {
            const res = await axios.post(`/book/${props.salon.slug}/reserve`, {
                booking_date: bookingDate.value,
                start_time: selectedTime.value,
                service_ids: selectedServiceIds.value,
                worker_id: selectedWorkerId.value,
                coupon_code: couponCode.value || null,
                payment_method: paymentMethod.value,
            });
            razorpayOrderId = res.data.razorpay_order?.order_id || null;
        }

        const payload = {
            booking_date: bookingDate.value,
            start_time: selectedTime.value,
            service_ids: selectedServiceIds.value,
            worker_id: selectedWorkerId.value,
            coupon_code: couponCode.value || null,
            payment_method: paymentMethod.value,
            notes: notes.value,
            customer_phone: !user.value ? customerPhone.value : undefined,
            customer_name: !user.value ? customerName.value : undefined,
            razorpay_order_id: razorpayOrderId,
            razorpay_payment_id: razorpayOrderId ? 'pay_sandbox_' + Date.now() : null,
            razorpay_signature: razorpayOrderId ? 'sandbox_sig' : null,
        };

        router.post(`/book/${props.salon.slug}`, payload, {
            onError: (errors) => {
                bookingError.value = Object.values(errors).flat().join(' ') || 'Unable to confirm booking.';
            },
            onFinish: () => { submitting.value = false; },
        });
    } catch (err) {
        bookingError.value = err.response?.data?.message || 'Unable to reserve slot. Please try again.';
        submitting.value = false;
    }
}

const selectedServices = computed(() =>
    (props.salon.active_services || []).filter((s) => selectedServiceIds.value.includes(s.id))
);
</script>

<template>
    <AppLayout>
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-8">
            <h1 class="font-display text-2xl sm:text-3xl font-bold">{{ t('booking.title') }}</h1>
            <p class="text-sm text-light-on-surface-variant mt-1">{{ localized(salon, 'name') }} · {{ salon.area }}, {{ salon.city }}</p>

            <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-8">
                <div class="lg:col-span-2 space-y-6">
                    <!-- Stylist & Date -->
                    <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/70 p-6 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium mb-1.5">{{ t('salon.stylists') }}</label>
                                <select v-model="selectedWorkerId" class="w-full rounded-xl border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm">
                                    <option :value="null">{{ t('salon.any_stylist') }}</option>
                                    <option v-for="w in salon.active_workers" :key="w.id" :value="w.id">{{ w.name }} ({{ localized(w, 'designation') }})</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1.5">{{ t('booking.select_date') }}</label>
                                <input v-model="bookingDate" type="date" :min="new Date().toISOString().slice(0, 10)" class="w-full rounded-xl border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm" />
                            </div>
                        </div>

                        <!-- Available Slots -->
                        <div>
                            <label class="block text-xs font-medium mb-2">{{ t('booking.select_time') }}</label>
                            <div v-if="loadingSlots" class="text-xs text-light-outline py-4">Loading live slots...</div>
                            <div v-else-if="slots.length" class="grid grid-cols-3 sm:grid-cols-4 gap-2.5">
                                <button
                                    v-for="slot in slots"
                                    :key="slot.time"
                                    type="button"
                                    @click="selectedTime = slot.time"
                                    :class="selectedTime === slot.time ? 'bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary border-transparent' : 'border-light-outline-variant hover:border-gold'"
                                    class="py-2.5 px-3 rounded-xl border font-mono text-xs font-medium cursor-pointer transition-colors"
                                >
                                    {{ slot.label }}
                                </button>
                            </div>
                            <p v-else class="text-xs text-light-error py-3">{{ t('booking.no_slots') }}</p>
                        </div>
                    </div>

                    <!-- Guest Phone Number (No Login Required) -->
                    <div v-if="!user" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-gold/60 p-6 space-y-4">
                        <div>
                            <h2 class="font-display text-lg font-semibold">Your Contact Details</h2>
                            <p class="text-xs text-light-on-surface-variant mt-0.5">Book instantly with just your mobile number — no email or password needed.</p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-medium mb-1">Mobile Number *</label>
                                <div class="relative">
                                    <Phone class="w-4 h-4 absolute left-3.5 top-3 text-light-outline" />
                                    <input v-model="customerPhone" type="tel" required placeholder="9820111223" class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm" />
                                </div>
                                <p v-if="phoneError || page.props.errors?.customer_phone" class="text-xs text-light-error mt-1">
                                    {{ phoneError || page.props.errors?.customer_phone }}
                                </p>
                            </div>
                            <div>
                                <label class="block text-xs font-medium mb-1">Your Name (Optional)</label>
                                <div class="relative">
                                    <User class="w-4 h-4 absolute left-3.5 top-3 text-light-outline" />
                                    <input v-model="customerName" type="text" placeholder="Your name" class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Coupon & Payment Method -->
                    <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/70 p-6 space-y-5">
                        <div>
                            <label class="block text-xs font-medium mb-1.5">{{ t('booking.coupon_label') }}</label>
                            <div class="flex gap-2">
                                <input v-model="couponCode" type="text" :placeholder="t('booking.coupon_placeholder')" class="flex-1 rounded-xl border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm uppercase" />
                                <button type="button" @click="fetchQuote" class="px-5 py-2 rounded-xl bg-light-primary-container text-gold text-xs font-medium cursor-pointer">
                                    {{ t('booking.apply_coupon') }}
                                </button>
                            </div>
                            <p v-if="couponError" class="text-xs text-light-error mt-1">{{ couponError }}</p>
                        </div>

                        <div>
                            <label class="block text-xs font-medium mb-2">{{ t('booking.step_payment') }}</label>
                            <div class="space-y-2.5 text-sm">
                                <label class="flex items-center gap-3 p-3.5 rounded-xl border border-light-outline-variant cursor-pointer">
                                    <input type="radio" v-model="paymentMethod" value="pay_at_salon" class="text-gold" />
                                    <span>{{ t('booking.pay_at_salon') }}</span>
                                </label>
                                <label class="flex items-center gap-3 p-3.5 rounded-xl border border-light-outline-variant cursor-pointer">
                                    <input type="radio" v-model="paymentMethod" value="razorpay_advance" class="text-gold" />
                                    <span>{{ t('booking.pay_advance') }}</span>
                                </label>
                                <label class="flex items-center gap-3 p-3.5 rounded-xl border border-light-outline-variant cursor-pointer">
                                    <input type="radio" v-model="paymentMethod" value="razorpay_full" class="text-gold" />
                                    <span>{{ t('booking.pay_full') }}</span>
                                </label>
                            </div>
                        </div>

                        <div>
                            <textarea v-model="notes" rows="2" :placeholder="t('booking.notes_placeholder')" class="w-full rounded-xl border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Summary Sidebar -->
                <div>
                    <div class="sticky top-20 rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant p-6 space-y-4">
                        <h2 class="font-display text-lg font-semibold">{{ t('booking.step_summary') }}</h2>

                        <div class="space-y-2 text-xs">
                            <div v-for="s in selectedServices" :key="s.id" class="flex justify-between">
                                <span>{{ localized(s, 'name') }} ({{ s.duration_minutes }}m)</span>
                                <span class="font-mono">₹{{ s.discounted_price_inr || s.price_inr }}</span>
                            </div>
                        </div>

                        <div v-if="quote" class="pt-3 border-t border-light-outline-variant/50 space-y-2 text-xs">
                            <div class="flex justify-between">
                                <span class="text-light-on-surface-variant">{{ t('booking.subtotal') }}</span>
                                <span class="font-mono">₹{{ quote.subtotal_inr }}</span>
                            </div>
                            <div v-if="quote.discount_inr > 0" class="flex justify-between text-success">
                                <span>{{ t('booking.discount') }} ({{ quote.coupon_applied }})</span>
                                <span class="font-mono">-₹{{ quote.discount_inr }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-light-on-surface-variant">{{ t('booking.tax') }}</span>
                                <span class="font-mono">₹{{ quote.tax_inr }}</span>
                            </div>
                            <div class="pt-2 border-t border-light-outline-variant/50 flex justify-between font-bold text-base">
                                <span>{{ t('booking.total') }}</span>
                                <span class="font-mono">₹{{ quote.total_amount_inr }}</span>
                            </div>
                            <div v-if="quote.payable_now_inr > 0" class="flex justify-between text-light-secondary font-medium">
                                <span>Payable Now</span>
                                <span class="font-mono">₹{{ quote.payable_now_inr }}</span>
                            </div>
                        </div>

                        <p v-if="bookingError" class="text-xs text-light-error bg-light-error-container px-3 py-2 rounded-xl">{{ bookingError }}</p>

                        <button
                            type="button"
                            :disabled="submitting"
                            @click="confirmBooking"
                            class="w-full py-3 rounded-full bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary text-sm font-medium disabled:opacity-40 cursor-pointer"
                        >
                            {{ submitting ? '...' : t('booking.confirm_btn') }}
                        </button>
                        <p class="text-[11px] text-light-outline text-center">{{ t('booking.slot_reserved_notice') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
