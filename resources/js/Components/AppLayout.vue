<script setup>
import { ref, onMounted, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useI18n } from '@/composables/useI18n';
import { useTheme } from '@/composables/useTheme';
import { Sun, Moon, Globe, Sparkles, Compass, Calendar, User, LayoutDashboard, LogOut, Download, Bell } from 'lucide-vue-next';

const { locale, t, switchLocale } = useI18n();
const { isDark, toggleTheme } = useTheme();
const page = usePage();
const user = computed(() => page.props.auth?.user);
const isImpersonating = computed(() => Boolean(page.props.isImpersonating));
const notifications = computed(() => page.props.notifications || []);
const unreadCount = computed(() => page.props.unreadNotificationsCount || 0);
const showNotifDropdown = ref(false);
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);

const deferredPrompt = ref(null);
const showPwaBanner = ref(false);

onMounted(() => {
    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt.value = e;
        showPwaBanner.value = true;
    });
});

async function installPwa() {
    if (!deferredPrompt.value) return;
    deferredPrompt.value.prompt();
    await deferredPrompt.value.userChoice;
    deferredPrompt.value = null;
    showPwaBanner.value = false;
}

function markAllRead() {
    router.post('/notifications/read', {}, { preserveScroll: true });
}

const dashboardHref = computed(() => {
    if (!user.value) return '/login';
    if (user.value.role === 'super_admin') return '/admin/dashboard';
    if (user.value.role === 'vendor') return '/vendor/dashboard';
    return '/customer/dashboard';
});
</script>

<template>
    <div class="min-h-screen flex flex-col bg-light-background text-light-on-background dark:bg-dark-background dark:text-dark-on-background transition-colors duration-200 pb-20 md:pb-0">
        <!-- Super Admin Impersonation Bar -->
        <div v-if="isImpersonating" class="bg-light-primary-container text-gold px-4 py-2 text-xs flex items-center justify-center gap-4 border-b border-gold/40">
            <span>Logged in as Vendor: <strong>{{ user?.name }}</strong></span>
            <button type="button" @click="router.post('/impersonate/leave')" class="px-3 py-1 rounded-full bg-gold text-white font-medium cursor-pointer">
                Return to Super Admin
            </button>
        </div>

        <!-- Header -->
        <header class="sticky top-0 z-40 border-b border-light-outline-variant/60 dark:border-dark-outline-variant/60 bg-light-background/90 dark:bg-dark-background/90 backdrop-blur-md">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                <Link href="/" class="flex items-center gap-2.5 group">
                    <span class="w-9 h-9 rounded-xl bg-light-primary-container text-gold flex items-center justify-center font-display font-bold text-lg border border-gold/40">
                        S
                    </span>
                    <div>
                        <span class="font-display font-bold text-xl tracking-tight text-light-on-surface dark:text-dark-on-surface">
                            {{ t('brand') }}
                        </span>
                        <span class="hidden sm:block text-[10px] tracking-widest uppercase text-light-secondary dark:text-dark-secondary">
                            {{ t('tagline') }}
                        </span>
                    </div>
                </Link>

                <nav class="hidden md:flex items-center gap-6 text-sm">
                    <Link href="/salons" class="text-light-on-surface-variant dark:text-dark-on-surface-variant hover:text-light-primary dark:hover:text-dark-primary transition-colors">
                        {{ t('nav.discover') }}
                    </Link>
                    <Link href="/pages/about-us" class="text-light-on-surface-variant dark:text-dark-on-surface-variant hover:text-light-primary dark:hover:text-dark-primary transition-colors">
                        {{ t('nav.how_it_works') }}
                    </Link>
                    <Link v-if="!user" href="/register?role=vendor" class="text-light-secondary dark:text-dark-secondary font-medium hover:underline">
                        {{ t('nav.for_salons') }}
                    </Link>
                </nav>

                <div class="flex items-center gap-2">
                    <!-- Language Switcher -->
                    <div class="inline-flex items-center rounded-full border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface-container-lowest dark:bg-dark-surface-container-low p-0.5 text-xs">
                        <button
                            type="button"
                            @click="switchLocale('en')"
                            :class="locale === 'en' ? 'bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary' : 'text-light-on-surface-variant dark:text-dark-on-surface-variant'"
                            class="px-2.5 py-1 rounded-full transition-colors cursor-pointer font-medium"
                        >
                            EN
                        </button>
                        <button
                            type="button"
                            @click="switchLocale('hi')"
                            :class="locale === 'hi' ? 'bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary' : 'text-light-on-surface-variant dark:text-dark-on-surface-variant'"
                            class="px-2.5 py-1 rounded-full transition-colors cursor-pointer font-medium"
                        >
                            हिन्दी
                        </button>
                    </div>

                    <!-- Theme Toggle -->
                    <button
                        type="button"
                        @click="toggleTheme"
                        :aria-label="isDark ? t('nav.theme_light') : t('nav.theme_dark')"
                        class="w-9 h-9 rounded-full border border-light-outline-variant dark:border-dark-outline-variant flex items-center justify-center hover:bg-light-surface-container dark:hover:bg-dark-surface-container transition-colors cursor-pointer"
                    >
                        <Sun v-if="isDark" class="w-4 h-4 text-dark-secondary" />
                        <Moon v-else class="w-4 h-4 text-light-on-surface-variant" />
                    </button>

                    <!-- Auth / Dashboard -->
                    <template v-if="user">
                        <!-- Notifications Bell -->
                        <div class="relative">
                            <button
                                type="button"
                                @click="showNotifDropdown = !showNotifDropdown"
                                class="relative w-9 h-9 rounded-full border border-light-outline-variant dark:border-dark-outline-variant flex items-center justify-center hover:bg-light-surface-container dark:hover:bg-dark-surface-container transition-colors cursor-pointer"
                                aria-label="Notifications"
                            >
                                <Bell class="w-4 h-4 text-light-on-surface-variant dark:text-dark-on-surface-variant" />
                                <span v-if="unreadCount > 0" class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-gold text-white text-[10px] font-mono flex items-center justify-center">
                                    {{ unreadCount }}
                                </span>
                            </button>

                            <div v-if="showNotifDropdown" class="absolute right-0 mt-2 w-80 rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant shadow-lg p-3 z-50">
                                <div class="flex items-center justify-between pb-2 mb-2 border-b border-light-outline-variant/50">
                                    <span class="text-xs font-semibold">Notifications</span>
                                    <button v-if="unreadCount > 0" @click="markAllRead" class="text-[11px] text-light-secondary hover:underline cursor-pointer">
                                        Mark all read
                                    </button>
                                </div>
                                <div v-if="notifications.length" class="space-y-2 max-h-72 overflow-y-auto">
                                    <Link
                                        v-for="n in notifications"
                                        :key="n.id"
                                        :href="n.data?.action_url || dashboardHref"
                                        @click="showNotifDropdown = false"
                                        :class="!n.read_at ? 'bg-light-secondary-container/40 dark:bg-dark-secondary-container/25' : ''"
                                        class="block rounded-xl p-2.5 text-xs hover:bg-light-surface-container dark:hover:bg-dark-surface-container"
                                    >
                                        <div class="font-medium">{{ locale === 'hi' ? (n.data?.title_hi || n.data?.title_en) : n.data?.title_en }}</div>
                                        <div class="text-[10px] text-light-outline mt-0.5">{{ n.created_at }}</div>
                                    </Link>
                                </div>
                                <p v-else class="text-xs text-light-outline py-4 text-center">No notifications yet.</p>
                            </div>
                        </div>

                        <Link
                            :href="dashboardHref"
                            class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary text-xs font-medium hover:opacity-90 transition-opacity"
                        >
                            <LayoutDashboard class="w-3.5 h-3.5" />
                            <span>{{ user.role === 'super_admin' ? t('nav.admin_panel') : user.role === 'vendor' ? t('nav.vendor_panel') : t('nav.my_bookings') }}</span>
                        </Link>
                        <Link
                            href="/logout"
                            method="post"
                            as="button"
                            class="w-9 h-9 rounded-full border border-light-outline-variant dark:border-dark-outline-variant flex items-center justify-center hover:bg-light-error-container hover:text-light-error transition-colors cursor-pointer"
                            :title="t('nav.sign_out')"
                        >
                            <LogOut class="w-4 h-4" />
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            href="/login"
                            class="px-4 py-2 rounded-full bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary text-xs font-medium hover:opacity-90 transition-opacity"
                        >
                            {{ t('nav.sign_in') }}
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <!-- Flash Banners -->
        <div v-if="flashSuccess || flashError" class="max-w-7xl w-full mx-auto px-4 sm:px-6 pt-3">
            <div v-if="flashSuccess" class="rounded-xl bg-success/10 border border-success/30 text-success px-4 py-2.5 text-sm">
                {{ flashSuccess }}
            </div>
            <div v-if="flashError" class="rounded-xl bg-light-error-container text-light-on-error-container px-4 py-2.5 text-sm mt-2">
                {{ flashError }}
            </div>
        </div>

        <!-- PWA Install Prompt -->
        <div v-if="showPwaBanner" class="max-w-7xl w-full mx-auto px-4 sm:px-6 pt-3">
            <div class="rounded-2xl bg-light-primary-container text-light-on-primary-container px-4 py-3 flex items-center justify-between gap-4 border border-gold/30">
                <div class="flex items-center gap-3">
                    <Sparkles class="w-5 h-5 text-gold shrink-0" />
                    <p class="text-xs sm:text-sm">Install <strong>SalonHub</strong> app for instant one-tap booking &amp; offline passes.</p>
                </div>
                <button @click="installPwa" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-gold text-white text-xs font-medium shrink-0 cursor-pointer">
                    <Download class="w-3.5 h-3.5" /> Install
                </button>
            </div>
        </div>

        <!-- Main Content -->
        <main class="flex-1">
            <slot />
        </main>

        <!-- Footer -->
        <footer class="border-t border-light-outline-variant/60 dark:border-dark-outline-variant/60 bg-light-surface-container-low dark:bg-dark-surface-container-low mt-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 grid grid-cols-1 sm:grid-cols-3 gap-8 text-sm">
                <div>
                    <div class="font-display font-bold text-lg text-light-on-surface dark:text-dark-on-surface">{{ t('brand') }}</div>
                    <p class="text-light-on-surface-variant dark:text-dark-on-surface-variant mt-2 text-xs leading-relaxed">
                        {{ t('hero.subtitle') }}
                    </p>
                </div>
                <div>
                    <div class="font-medium mb-3 text-xs uppercase tracking-wider text-light-secondary dark:text-dark-secondary">Explore</div>
                    <ul class="space-y-2 text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant">
                        <li><Link href="/salons" class="hover:underline">{{ t('nav.discover') }}</Link></li>
                        <li><Link href="/pages/about-us" class="hover:underline">About Us</Link></li>
                        <li><Link href="/pages/privacy-policy" class="hover:underline">Privacy Policy</Link></li>
                    </ul>
                </div>
                <div>
                    <div class="font-medium mb-3 text-xs uppercase tracking-wider text-light-secondary dark:text-dark-secondary">Partners</div>
                    <ul class="space-y-2 text-xs text-light-on-surface-variant dark:text-dark-on-surface-variant">
                        <li><Link href="/register?role=vendor" class="hover:underline">{{ t('nav.for_salons') }}</Link></li>
                        <li><Link href="/login" class="hover:underline">{{ t('nav.sign_in') }}</Link></li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-light-outline-variant/40 dark:border-dark-outline-variant/40 py-4 text-center text-xs text-light-outline dark:text-dark-outline">
                © {{ new Date().getFullYear() }} SalonHub · Atelier Editorial Platform
            </div>
        </footer>

        <!-- Mobile Bottom Navigation -->
        <nav class="md:hidden fixed bottom-0 inset-x-0 z-40 border-t border-light-outline-variant dark:border-dark-outline-variant bg-light-surface-container-lowest/95 dark:bg-dark-surface-container-low/95 backdrop-blur-md px-4 py-2 flex items-center justify-around">
            <Link href="/" class="flex flex-col items-center gap-0.5 text-[11px] text-light-on-surface dark:text-dark-on-surface">
                <Compass class="w-5 h-5" />
                <span>{{ t('nav.discover') }}</span>
            </Link>
            <Link href="/salons?sort=rating" class="flex flex-col items-center gap-0.5 text-[11px] text-light-on-surface-variant dark:text-dark-on-surface-variant">
                <Sparkles class="w-5 h-5" />
                <span>{{ t('discovery.top_rated') }}</span>
            </Link>
            <Link :href="dashboardHref" class="flex flex-col items-center gap-0.5 text-[11px] text-light-on-surface-variant dark:text-dark-on-surface-variant">
                <Calendar class="w-5 h-5" />
                <span>{{ t('nav.my_bookings') }}</span>
            </Link>
            <Link :href="user ? dashboardHref : '/login'" class="flex flex-col items-center gap-0.5 text-[11px] text-light-on-surface-variant dark:text-dark-on-surface-variant">
                <User class="w-5 h-5" />
                <span>{{ user ? t('nav.dashboard') : t('nav.sign_in') }}</span>
            </Link>
        </nav>
    </div>
</template>
