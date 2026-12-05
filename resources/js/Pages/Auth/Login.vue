<script setup>
import { ref } from 'vue';
import { useForm, Link } from '@inertiajs/vue3';
import axios from 'axios';
import AppLayout from '@/Components/AppLayout.vue';
import { useI18n } from '@/composables/useI18n';
import { Lock, Mail, Phone, KeyRound } from 'lucide-vue-next';

const { t } = useI18n();
const authMode = ref('otp'); // 'otp' (default for customers) or 'email' (vendor/admin)

// Phone + OTP State
const otpSent = ref(false);
const sendingOtp = ref(false);
const otpError = ref('');
const demoOtpHint = ref('');

const otpForm = useForm({
    phone: '',
    otp: '',
});

async function sendOtp() {
    otpError.value = '';
    demoOtpHint.value = '';
    sendingOtp.value = true;
    try {
        const res = await axios.post('/auth/otp/send', { phone: otpForm.phone });
        otpSent.value = true;
        if (res.data.demo_otp) {
            demoOtpHint.value = res.data.demo_otp;
        }
    } catch (err) {
        otpError.value = err.response?.data?.errors?.phone?.[0] || err.response?.data?.message || 'Unable to send OTP.';
    } finally {
        sendingOtp.value = false;
    }
}

function verifyOtp() {
    otpForm.post('/auth/otp/verify');
}

// Email + Password State (Vendor / Admin)
const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submitEmail() {
    form.post('/login');
}

function fillDemo(email) {
    authMode.value = 'email';
    form.email = email;
    form.password = 'password';
}
</script>

<template>
    <AppLayout>
        <div class="max-w-md mx-auto px-4 py-12">
            <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant p-6 sm:p-8">
                <span class="text-[11px] uppercase tracking-widest text-light-secondary dark:text-dark-secondary font-medium">
                    {{ t('brand') }}
                </span>
                <h1 class="font-display text-2xl font-bold mt-1">{{ t('nav.sign_in') }}</h1>

                <!-- Mode Switcher -->
                <div class="mt-4 grid grid-cols-2 gap-2 p-1 rounded-full bg-light-surface-container dark:bg-dark-surface-container text-xs">
                    <button type="button" @click="authMode = 'otp'" :class="authMode === 'otp' ? 'bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary' : ''" class="py-2 rounded-full font-medium cursor-pointer transition-colors">
                        Customer (Phone OTP)
                    </button>
                    <button type="button" @click="authMode = 'email'" :class="authMode === 'email' ? 'bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary' : ''" class="py-2 rounded-full font-medium cursor-pointer transition-colors">
                        Vendor / Admin
                    </button>
                </div>

                <!-- Phone + OTP Login -->
                <div v-if="authMode === 'otp'" class="mt-6 space-y-4">
                    <div>
                        <label class="block text-xs font-medium mb-1">Mobile Number</label>
                        <div class="flex gap-2">
                            <div class="relative flex-1">
                                <Phone class="w-4 h-4 absolute left-3.5 top-3 text-light-outline" />
                                <input v-model="otpForm.phone" type="tel" required placeholder="9820111223" class="w-full pl-10 pr-3 py-2.5 rounded-xl border border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm" />
                            </div>
                            <button type="button" @click="sendOtp" :disabled="sendingOtp" class="px-4 py-2.5 rounded-xl bg-light-primary-container text-gold text-xs font-medium shrink-0 cursor-pointer">
                                {{ sendingOtp ? '...' : (otpSent ? 'Resend' : 'Send OTP') }}
                            </button>
                        </div>
                        <p v-if="otpError || otpForm.errors.phone" class="text-xs text-light-error mt-1">{{ otpError || otpForm.errors.phone }}</p>
                    </div>

                    <div v-if="demoOtpHint" class="rounded-xl bg-light-secondary-container/70 text-light-on-secondary-container px-3.5 py-2 text-xs">
                        Demo OTP: <strong class="font-mono tracking-widest">{{ demoOtpHint }}</strong>
                    </div>

                    <form v-if="otpSent" @submit.prevent="verifyOtp" class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium mb-1">Enter 6-Digit OTP</label>
                            <div class="relative">
                                <KeyRound class="w-4 h-4 absolute left-3.5 top-3 text-light-outline" />
                                <input v-model="otpForm.otp" type="text" maxlength="6" required placeholder="123456" class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm font-mono tracking-widest" />
                            </div>
                            <p v-if="otpForm.errors.otp" class="text-xs text-light-error mt-1">{{ otpForm.errors.otp }}</p>
                        </div>
                        <button type="submit" :disabled="otpForm.processing" class="w-full py-3 rounded-full bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary text-sm font-medium hover:opacity-90 cursor-pointer">
                            Verify OTP &amp; Sign In
                        </button>
                    </form>
                </div>

                <!-- Email + Password Login -->
                <form v-else @submit.prevent="submitEmail" class="mt-6 space-y-4">
                    <div>
                        <label class="block text-xs font-medium mb-1">Email</label>
                        <div class="relative">
                            <Mail class="w-4 h-4 absolute left-3.5 top-3 text-light-outline" />
                            <input v-model="form.email" type="email" required class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm" placeholder="you@example.com" />
                        </div>
                        <p v-if="form.errors.email" class="text-xs text-light-error mt-1">{{ form.errors.email }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-medium mb-1">Password</label>
                        <div class="relative">
                            <Lock class="w-4 h-4 absolute left-3.5 top-3 text-light-outline" />
                            <input v-model="form.password" type="password" required class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm" />
                        </div>
                    </div>

                    <button type="submit" :disabled="form.processing" class="w-full py-3 rounded-full bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary text-sm font-medium hover:opacity-90 transition-opacity cursor-pointer">
                        {{ t('nav.sign_in') }}
                    </button>
                </form>

                <!-- Quick Demo Accounts -->
                <div class="mt-6 pt-5 border-t border-light-outline-variant/50 dark:border-dark-outline-variant/50">
                    <p class="text-[11px] uppercase tracking-wider text-light-outline mb-2.5">Quick Demo Access (password: password)</p>
                    <div class="grid grid-cols-3 gap-2 text-xs">
                        <button type="button" @click="fillDemo('customer@salonhub.in')" class="px-2.5 py-2 rounded-xl border border-light-outline-variant dark:border-dark-outline-variant hover:border-gold cursor-pointer">
                            Customer
                        </button>
                        <button type="button" @click="fillDemo('vendor@salonhub.in')" class="px-2.5 py-2 rounded-xl border border-light-outline-variant dark:border-dark-outline-variant hover:border-gold cursor-pointer">
                            Vendor
                        </button>
                        <button type="button" @click="fillDemo('admin@salonhub.in')" class="px-2.5 py-2 rounded-xl border border-light-outline-variant dark:border-dark-outline-variant hover:border-gold cursor-pointer">
                            Super Admin
                        </button>
                    </div>
                </div>

                <p class="mt-6 text-center text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant">
                    Salon Partner?
                    <Link href="/register?role=vendor" class="text-light-secondary dark:text-dark-secondary font-medium hover:underline">
                        {{ t('nav.sign_up') }}
                    </Link>
                </p>
            </div>
        </div>
    </AppLayout>
</template>
