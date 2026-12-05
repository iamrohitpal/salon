<script setup>
import { useForm, Link } from '@inertiajs/vue3';
import AppLayout from '@/Components/AppLayout.vue';
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();
const params = new URLSearchParams(window.location.search);

const form = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
    role: params.get('role') === 'vendor' ? 'vendor' : 'customer',
    salon_name: '',
    salon_city: 'Mumbai',
    salon_area: '',
    salon_address: '',
    salon_pin: '',
});

function submit() {
    form.post('/register');
}
</script>

<template>
    <AppLayout>
        <div class="max-w-lg mx-auto px-4 py-10">
            <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant p-6 sm:p-8">
                <h1 class="font-display text-2xl font-bold">{{ t('nav.sign_up') }}</h1>

                <div class="mt-4 grid grid-cols-2 gap-2 p-1 rounded-full bg-light-surface-container dark:bg-dark-surface-container text-xs">
                    <button type="button" @click="form.role = 'customer'" :class="form.role === 'customer' ? 'bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary' : ''" class="py-2 rounded-full font-medium cursor-pointer transition-colors">
                        Customer
                    </button>
                    <button type="button" @click="form.role = 'vendor'" :class="form.role === 'vendor' ? 'bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary' : ''" class="py-2 rounded-full font-medium cursor-pointer transition-colors">
                        Salon Partner (Vendor)
                    </button>
                </div>

                <form @submit.prevent="submit" class="mt-6 space-y-4">
                    <div>
                        <label class="block text-xs font-medium mb-1">Full Name</label>
                        <input v-model="form.name" type="text" required class="w-full px-3.5 py-2.5 rounded-xl border border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm" />
                        <p v-if="form.errors.name" class="text-xs text-light-error mt-1">{{ form.errors.name }}</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Email</label>
                            <input v-model="form.email" type="email" required class="w-full px-3.5 py-2.5 rounded-xl border border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm" />
                            <p v-if="form.errors.email" class="text-xs text-light-error mt-1">{{ form.errors.email }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Phone</label>
                            <input v-model="form.phone" type="text" class="w-full px-3.5 py-2.5 rounded-xl border border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm" placeholder="+91 98..." />
                        </div>
                    </div>

                    <template v-if="form.role === 'vendor'">
                        <div class="pt-3 border-t border-light-outline-variant/50 space-y-3">
                            <p class="text-xs font-medium text-light-secondary dark:text-dark-secondary uppercase tracking-wider">Salon Details</p>
                            <input v-model="form.salon_name" type="text" required placeholder="Salon Name" class="w-full px-3.5 py-2.5 rounded-xl border border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm" />
                            <div class="grid grid-cols-2 gap-3">
                                <input v-model="form.salon_city" type="text" required placeholder="City" class="w-full px-3.5 py-2.5 rounded-xl border border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm" />
                                <input v-model="form.salon_area" type="text" required placeholder="Area / Locality" class="w-full px-3.5 py-2.5 rounded-xl border border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm" />
                            </div>
                            <div class="grid grid-cols-3 gap-3">
                                <input v-model="form.salon_address" type="text" required placeholder="Street Address" class="col-span-2 px-3.5 py-2.5 rounded-xl border border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm" />
                                <input v-model="form.salon_pin" type="text" required placeholder="PIN Code" class="px-3.5 py-2.5 rounded-xl border border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm" />
                            </div>
                        </div>
                    </template>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium mb-1">Password</label>
                            <input v-model="form.password" type="password" required class="w-full px-3.5 py-2.5 rounded-xl border border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm" />
                            <p v-if="form.errors.password" class="text-xs text-light-error mt-1">{{ form.errors.password }}</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">Confirm Password</label>
                            <input v-model="form.password_confirmation" type="password" required class="w-full px-3.5 py-2.5 rounded-xl border border-light-outline-variant dark:border-dark-outline-variant bg-light-background dark:bg-dark-surface text-sm" />
                        </div>
                    </div>

                    <button type="submit" :disabled="form.processing" class="w-full py-3 rounded-full bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary text-sm font-medium hover:opacity-90 cursor-pointer">
                        {{ t('nav.sign_up') }}
                    </button>
                </form>

                <p class="mt-5 text-center text-xs">
                    Already registered? <Link href="/login" class="text-light-secondary dark:text-dark-secondary font-medium hover:underline">{{ t('nav.sign_in') }}</Link>
                </p>
            </div>
        </div>
    </AppLayout>
</template>
