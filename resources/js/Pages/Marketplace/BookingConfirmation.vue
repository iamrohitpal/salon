<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Components/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useI18n } from '@/composables/useI18n';
import { CheckCircle2, QrCode, Download, Calendar } from 'lucide-vue-next';

defineProps({
    booking: { type: Object, required: true },
});

const { t, localized } = useI18n();
</script>

<template>
    <AppLayout>
        <div class="max-w-2xl mx-auto px-4 sm:px-6 py-10">
            <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant p-6 sm:p-8 text-center">
                <div class="w-14 h-14 rounded-full bg-success/15 text-success flex items-center justify-center mx-auto">
                    <CheckCircle2 class="w-8 h-8" />
                </div>

                <h1 class="font-display text-2xl sm:text-3xl font-bold mt-4">{{ t('booking.confirmed_title') }}</h1>
                <p class="mt-2 font-mono text-sm text-light-secondary dark:text-dark-secondary">
                    {{ t('booking.booking_code') }}: <strong>{{ booking.booking_code }}</strong>
                </p>

                <div v-if="booking.booking_source === 'qr'" class="mt-3 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-light-secondary-container text-light-on-secondary-container text-xs font-medium">
                    <QrCode class="w-3.5 h-3.5" /> {{ t('booking.qr_attributed') }}
                </div>

                <div class="mt-6 text-left rounded-xl bg-light-surface-container-low dark:bg-dark-surface-container p-5 space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-light-on-surface-variant dark:text-dark-on-surface-variant">Salon</span>
                        <span class="font-medium">{{ localized(booking.salon, 'name') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-light-on-surface-variant dark:text-dark-on-surface-variant">Stylist</span>
                        <span class="font-medium">{{ booking.worker?.name || t('salon.any_stylist') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-light-on-surface-variant dark:text-dark-on-surface-variant">Date &amp; Time</span>
                        <span class="font-mono">{{ booking.booking_date }} · {{ new Date(booking.start_at).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-light-on-surface-variant dark:text-dark-on-surface-variant">Status</span>
                        <StatusBadge :status="booking.status" />
                    </div>
                    <div class="pt-3 border-t border-light-outline-variant/50 flex justify-between font-bold text-base">
                        <span>{{ t('booking.total') }}</span>
                        <span class="font-mono tabular-nums">₹{{ booking.total_amount_inr }}</span>
                    </div>
                </div>

                <div class="mt-6 flex flex-col sm:flex-row gap-3 justify-center">
                    <a :href="`/customer/bookings/${booking.id}/invoice`" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-full border border-light-outline-variant dark:border-dark-outline-variant text-sm font-medium hover:border-gold">
                        <Download class="w-4 h-4" /> {{ t('customer.download_invoice') }}
                    </a>
                    <Link href="/customer/dashboard" class="inline-flex items-center justify-center gap-2 px-6 py-2.5 rounded-full bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary text-sm font-medium">
                        <Calendar class="w-4 h-4" /> {{ t('nav.my_bookings') }}
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
