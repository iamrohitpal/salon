<script setup>
import { ref, computed } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Components/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import { useI18n } from '@/composables/useI18n';
import { Download, Plus, Pencil, Trash2, RefreshCw } from 'lucide-vue-next';

const props = defineProps({
    salons: { type: Array, default: () => [] },
    vendors: { type: Array, default: () => [] },
    customers: { type: Array, default: () => [] },
    bookings: { type: Array, default: () => [] },
    services: { type: Array, default: () => [] },
    workers: { type: Array, default: () => [] },
    qrCodes: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    serviceTypes: { type: Array, default: () => [] },
    cities: { type: Array, default: () => [] },
    coupons: { type: Array, default: () => [] },
    cmsPages: { type: Array, default: () => [] },
    faqs: { type: Array, default: () => [] },
    reviews: { type: Array, default: () => [] },
    payouts: { type: Array, default: () => [] },
    settings: { type: Object, default: () => ({}) },
    stats: { type: Object, required: true },
});

const { t, localized } = useI18n();
const activeTab = ref('salons');
const selectedSalonFilter = ref('');

const filteredServices = computed(() =>
    selectedSalonFilter.value ? props.services.filter((s) => s.salon_id == selectedSalonFilter.value) : props.services
);
const filteredWorkers = computed(() =>
    selectedSalonFilter.value ? props.workers.filter((w) => w.salon_id == selectedSalonFilter.value) : props.workers
);

// Salon Create / Edit Modal
const showSalonModal = ref(false);
const editingSalon = ref(null);
const salonForm = useForm({
    owner_id: props.vendors[0]?.id || '',
    name_en: '',
    name_hi: '',
    salon_type: 'unisex',
    phone: '+91 98200 00000',
    address_line: '',
    area: '',
    city: 'Mumbai',
    pin_code: '400001',
    commission_rate_pct: 10,
    status: 'active',
    is_verified: true,
    is_featured: false,
});

function openCreateSalon() {
    editingSalon.value = null;
    salonForm.reset();
    salonForm.owner_id = props.vendors[0]?.id || '';
    showSalonModal.value = true;
}

function openEditSalon(s) {
    editingSalon.value = s;
    salonForm.owner_id = s.owner_id;
    salonForm.name_en = s.name_en;
    salonForm.name_hi = s.name_hi;
    salonForm.salon_type = s.salon_type;
    salonForm.phone = s.phone;
    salonForm.address_line = s.address_line;
    salonForm.area = s.area;
    salonForm.city = s.city;
    salonForm.pin_code = s.pin_code;
    salonForm.commission_rate_pct = s.commission_rate_pct;
    salonForm.status = s.status;
    salonForm.is_verified = Boolean(s.is_verified);
    salonForm.is_featured = Boolean(s.is_featured);
    showSalonModal.value = true;
}

function submitSalon() {
    if (editingSalon.value) {
        salonForm.put(`/admin/salons/${editingSalon.value.id}`, {
            preserveScroll: true,
            onSuccess: () => { showSalonModal.value = false; },
        });
    } else {
        salonForm.post('/admin/salons', {
            preserveScroll: true,
            onSuccess: () => { showSalonModal.value = false; },
        });
    }
}

// Service & Worker Forms
const serviceForm = useForm({
    salon_id: props.salons[0]?.id || '',
    category_id: props.categories[0]?.id || '',
    name_en: '',
    name_hi: '',
    price_inr: 499,
    discounted_price_inr: '',
    duration_minutes: 30,
});

const workerForm = useForm({
    salon_id: props.salons[0]?.id || '',
    name: '',
    phone: '',
    designation_en: 'Senior Stylist',
    designation_hi: 'सीनियर स्टाइलिस्ट',
    experience_years: 3,
});

// User Create Form
const userForm = useForm({
    name: '',
    email: '',
    phone: '',
    role: 'vendor',
    password: 'password',
});

// Master Data Forms
const settingsForm = useForm({
    global_commission_pct: props.settings.global_commission_pct || 10,
    gst_tax_pct: props.settings.gst_tax_pct || 18,
    reservation_hold_minutes: props.settings.reservation_hold_minutes || 10,
});

const cityForm = useForm({ name_en: '', name_hi: '', state_en: '' });
const categoryForm = useForm({ slug: '', name_en: '', name_hi: '' });
const serviceTypeForm = useForm({ name_en: '', name_hi: '', slug: '' });
const couponForm = useForm({ code: '', title_en: '', title_hi: '', discount_type: 'percentage', discount_value: 15, min_order_inr: 500 });
const faqForm = useForm({ question_en: '', question_hi: '', answer_en: '', answer_hi: '' });

function setSalonStatus(id, status, verify = null) {
    router.post(`/admin/salons/${id}/status`, { status, is_verified: verify }, { preserveScroll: true });
}
</script>

<template>
    <AppLayout>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                <div>
                    <h1 class="font-display text-2xl sm:text-3xl font-bold">{{ t('admin.dashboard_title') }}</h1>
                    <p class="text-xs text-light-on-surface-variant mt-1">Complete Platform Governance — Manage All Salons, Services, Staff, Bookings, Users, QR, Finance &amp; CMS</p>
                </div>
                <a href="/admin/export/bookings" class="px-4 py-2 rounded-full border border-light-outline-variant text-xs font-medium inline-flex items-center gap-1.5 self-start">
                    <Download class="w-3.5 h-3.5" /> {{ t('admin.export_csv') }}
                </a>
            </div>

            <!-- KPIs -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
                <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/60 p-4">
                    <span class="text-xs text-light-outline">Active / Total Salons</span>
                    <div class="font-mono text-2xl font-bold mt-1">{{ stats.active_salons }} / {{ stats.total_salons }}</div>
                    <span class="text-[11px] text-warning">{{ stats.pending_salons }} pending approval</span>
                </div>
                <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/60 p-4">
                    <span class="text-xs text-light-outline">Platform GMV</span>
                    <div class="font-mono text-2xl font-bold mt-1 text-success">₹{{ stats.total_gmv }}</div>
                    <span class="text-[11px] text-light-outline">Commission: ₹{{ stats.platform_commission }}</span>
                </div>
                <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/60 p-4">
                    <span class="text-xs text-light-outline">Total QR Scans</span>
                    <div class="font-mono text-2xl font-bold mt-1 text-gold">{{ stats.total_qr_scans }}</div>
                    <span class="text-[11px] text-light-outline">{{ stats.total_qr_bookings }} QR bookings</span>
                </div>
                <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant/60 p-4">
                    <span class="text-xs text-light-outline">QR Conversion</span>
                    <div class="font-mono text-2xl font-bold mt-1">{{ stats.qr_conversion_rate }}%</div>
                    <span class="text-[11px] text-light-outline">{{ stats.total_bookings }} total bookings</span>
                </div>
            </div>

            <!-- Tabs -->
            <div class="flex gap-2 overflow-x-auto no-scrollbar pb-2 mb-6 border-b border-light-outline-variant/50">
                <button v-for="tab in [
                    { id: 'salons', label: t('admin.salons') },
                    { id: 'catalog', label: 'Services & Staff' },
                    { id: 'bookings', label: t('admin.bookings') },
                    { id: 'qr', label: t('admin.qr_analytics') },
                    { id: 'users', label: 'Vendors & Customers' },
                    { id: 'reviews', label: 'Reviews & Payouts' },
                    { id: 'settings', label: t('admin.master_data') }
                ]" :key="tab.id" @click="activeTab = tab.id" :class="activeTab === tab.id ? 'bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary' : 'text-light-on-surface-variant'" class="px-4 py-2 rounded-full text-xs font-medium shrink-0 cursor-pointer">
                    {{ tab.label }}
                </button>
            </div>

            <!-- 1. Salons CRUD & Approvals -->
            <div v-if="activeTab === 'salons'" class="space-y-4">
                <div class="flex justify-end">
                    <button @click="openCreateSalon" class="px-4 py-2 rounded-full bg-light-primary text-light-on-primary dark:bg-dark-secondary dark:text-dark-on-secondary text-xs font-medium inline-flex items-center gap-1.5 cursor-pointer">
                        <Plus class="w-3.5 h-3.5" /> Add New Salon
                    </button>
                </div>

                <div v-for="s in salons" :key="s.id" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-display font-semibold text-base">{{ localized(s, 'name') }}</span>
                            <StatusBadge :status="s.status" />
                            <span v-if="s.is_verified" class="text-[10px] px-2 py-0.5 rounded-full bg-gold/20 text-light-secondary">Verified</span>
                            <span class="text-[10px] font-mono text-light-outline">Comm: {{ s.commission_rate_pct }}%</span>
                        </div>
                        <p class="text-xs text-light-on-surface-variant mt-0.5">{{ s.area }}, {{ s.city }} · Owner: {{ s.owner?.name }} ({{ s.owner?.email }})</p>
                        <p class="text-[11px] font-mono text-light-outline mt-1">Bookings: {{ s.bookings_count }} · Services: {{ s.services_count }} · Workers: {{ s.workers_count }} · QR Scans: {{ s.qr_scans_count }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button @click="openEditSalon(s)" class="px-3 py-1.5 rounded-full border border-light-outline-variant text-xs inline-flex items-center gap-1 cursor-pointer">
                            <Pencil class="w-3 h-3" /> Edit
                        </button>
                        <button v-if="s.owner_id" @click="router.post(`/admin/users/${s.owner_id}/impersonate`)" class="px-3 py-1.5 rounded-full bg-light-primary-container text-gold text-xs cursor-pointer">
                            Login as Vendor
                        </button>
                        <button v-if="s.status !== 'active'" @click="setSalonStatus(s.id, 'active', true)" class="px-3.5 py-1.5 rounded-full bg-success text-white text-xs cursor-pointer">{{ t('admin.approve') }}</button>
                        <button v-if="s.status === 'pending'" @click="setSalonStatus(s.id, 'rejected')" class="px-3.5 py-1.5 rounded-full bg-light-error-container text-light-on-error-container text-xs cursor-pointer">{{ t('admin.reject') }}</button>
                        <button v-if="s.status === 'active'" @click="router.post(`/admin/salons/${s.id}/payout`)" class="px-3.5 py-1.5 rounded-full bg-gold text-white text-xs cursor-pointer">Settle Payout</button>
                        <button v-if="s.status === 'active'" @click="router.post(`/admin/salons/${s.id}/sync-google-reviews`)" class="px-3.5 py-1.5 rounded-full border border-gold text-light-secondary text-xs cursor-pointer">Sync Google Reviews</button>
                        <button v-if="s.status === 'active'" @click="setSalonStatus(s.id, 'suspended')" class="px-3.5 py-1.5 rounded-full border border-light-error text-light-error text-xs cursor-pointer">{{ t('admin.suspend') }}</button>
                        <button @click="confirm('Delete salon?') && router.delete(`/admin/salons/${s.id}`)" class="p-1.5 rounded-full text-light-error hover:bg-light-error-container cursor-pointer">
                            <Trash2 class="w-3.5 h-3.5" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- 2. Services & Workers Across All Salons -->
            <div v-if="activeTab === 'catalog'" class="space-y-6">
                <div class="flex items-center gap-3">
                    <label class="text-xs font-medium">Filter by Salon:</label>
                    <select v-model="selectedSalonFilter" class="rounded-xl border-light-outline-variant text-xs">
                        <option value="">All Salons</option>
                        <option v-for="s in salons" :key="s.id" :value="s.id">{{ s.name_en }}</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 space-y-2.5">
                        <h3 class="font-display font-semibold">All Salon Services ({{ filteredServices.length }})</h3>
                        <div v-for="sv in filteredServices" :key="sv.id" class="rounded-xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-3.5 flex justify-between items-center text-xs">
                            <div>
                                <div class="font-medium">{{ sv.name_en }} / {{ sv.name_hi }}</div>
                                <div class="text-light-outline">
                                    {{ sv.salon?.name_en }}
                                    <span v-if="sv.category"> · {{ localized(sv.category, 'name') }}</span>
                                    · ₹{{ sv.discounted_price_inr || sv.price_inr }} · {{ sv.duration_minutes }}m
                                </div>
                            </div>
                            <button @click="router.delete(`/admin/services/${sv.id}`)" class="p-1.5 text-light-error cursor-pointer"><Trash2 class="w-4 h-4" /></button>
                        </div>
                    </div>
                    <form @submit.prevent="serviceForm.post('/admin/services', { onSuccess: () => serviceForm.reset('name_en', 'name_hi') })" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-5 space-y-3 text-xs self-start">
                        <h3 class="font-display font-semibold">Add Service to Salon</h3>
                        <div>
                            <label class="block text-[11px] font-medium mb-1">Salon</label>
                            <select v-model="serviceForm.salon_id" class="w-full rounded-xl border-light-outline-variant text-xs" required>
                                <option v-for="s in salons" :key="s.id" :value="s.id">{{ s.name_en }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium mb-1">Service Type / Category</label>
                            <select v-model="serviceForm.category_id" class="w-full rounded-xl border-light-outline-variant text-xs" required>
                                <option v-for="c in categories.filter(x => x.is_active)" :key="c.id" :value="c.id">{{ localized(c, 'name') }}</option>
                            </select>
                        </div>
                        <input v-model="serviceForm.name_en" placeholder="Name (EN)" required class="w-full rounded-xl border-light-outline-variant text-xs" />
                        <input v-model="serviceForm.name_hi" placeholder="नाम (HI)" required class="w-full rounded-xl border-light-outline-variant text-xs" />
                        <div class="grid grid-cols-2 gap-2">
                            <input v-model="serviceForm.price_inr" type="number" placeholder="Price ₹" required class="rounded-xl border-light-outline-variant text-xs" />
                            <input v-model="serviceForm.duration_minutes" type="number" placeholder="Mins" required class="rounded-xl border-light-outline-variant text-xs" />
                        </div>
                        <button type="submit" class="w-full py-2 rounded-full bg-light-primary text-light-on-primary text-xs font-medium cursor-pointer">Add Service</button>
                    </form>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 pt-4 border-t border-light-outline-variant/50">
                    <div class="lg:col-span-2 space-y-2.5">
                        <h3 class="font-display font-semibold">All Stylists &amp; Workers ({{ filteredWorkers.length }})</h3>
                        <div v-for="w in filteredWorkers" :key="w.id" class="rounded-xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-3.5 flex justify-between items-center text-xs">
                            <div>
                                <div class="font-medium">{{ w.name }} ({{ w.designation_en }})</div>
                                <div class="text-light-outline">{{ w.salon?.name_en }} · {{ w.experience_years }} yrs exp</div>
                            </div>
                            <button @click="router.delete(`/admin/workers/${w.id}`)" class="p-1.5 text-light-error cursor-pointer"><Trash2 class="w-4 h-4" /></button>
                        </div>
                    </div>
                    <form @submit.prevent="workerForm.post('/admin/workers', { onSuccess: () => workerForm.reset('name', 'phone') })" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-5 space-y-3 text-xs self-start">
                        <h3 class="font-display font-semibold">Add Stylist to Salon</h3>
                        <select v-model="workerForm.salon_id" class="w-full rounded-xl border-light-outline-variant text-xs" required>
                            <option v-for="s in salons" :key="s.id" :value="s.id">{{ s.name_en }}</option>
                        </select>
                        <input v-model="workerForm.name" placeholder="Full Name" required class="w-full rounded-xl border-light-outline-variant text-xs" />
                        <input v-model="workerForm.designation_en" placeholder="Designation (EN)" required class="w-full rounded-xl border-light-outline-variant text-xs" />
                        <input v-model="workerForm.designation_hi" placeholder="पद (HI)" required class="w-full rounded-xl border-light-outline-variant text-xs" />
                        <input v-model="workerForm.experience_years" type="number" placeholder="Years Exp" required class="w-full rounded-xl border-light-outline-variant text-xs" />
                        <button type="submit" class="w-full py-2 rounded-full bg-light-primary text-light-on-primary text-xs font-medium cursor-pointer">Add Stylist</button>
                    </form>
                </div>
            </div>

            <!-- 3. Bookings Management -->
            <div v-if="activeTab === 'bookings'" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-light-surface-container dark:bg-dark-surface-container">
                        <tr>
                            <th class="p-3.5">Code</th>
                            <th class="p-3.5">Salon</th>
                            <th class="p-3.5">Customer</th>
                            <th class="p-3.5">Date</th>
                            <th class="p-3.5">Amount</th>
                            <th class="p-3.5">Source</th>
                            <th class="p-3.5">Status</th>
                            <th class="p-3.5">Manage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="b in bookings" :key="b.id" class="border-t border-light-outline-variant/40">
                            <td class="p-3.5 font-mono">{{ b.booking_code }}</td>
                            <td class="p-3.5">{{ localized(b.salon, 'name') }}</td>
                            <td class="p-3.5">{{ b.customer?.name }}<span class="block text-[10px] text-light-outline">{{ b.customer?.phone }}</span></td>
                            <td class="p-3.5 font-mono">{{ b.booking_date }}</td>
                            <td class="p-3.5 font-mono">₹{{ b.total_amount_inr }}</td>
                            <td class="p-3.5 uppercase font-mono">{{ b.booking_source }}</td>
                            <td class="p-3.5"><StatusBadge :status="b.status" /></td>
                            <td class="p-3.5">
                                <select :value="b.status" @change="router.post(`/admin/bookings/${b.id}/status`, { status: $event.target.value }, { preserveScroll: true })" class="rounded-lg border-light-outline-variant text-[11px] py-1">
                                    <option value="pending">pending</option>
                                    <option value="confirmed">confirmed</option>
                                    <option value="arrived">arrived</option>
                                    <option value="in_service">in_service</option>
                                    <option value="completed">completed</option>
                                    <option value="cancelled">cancelled</option>
                                </select>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- 4. Consolidated QR Analytics -->
            <div v-if="activeTab === 'qr'" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-light-surface-container dark:bg-dark-surface-container">
                        <tr>
                            <th class="p-3.5">QR Code</th>
                            <th class="p-3.5">Salon</th>
                            <th class="p-3.5">Scans</th>
                            <th class="p-3.5">QR Bookings</th>
                            <th class="p-3.5">QR Revenue</th>
                            <th class="p-3.5">Status</th>
                            <th class="p-3.5">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="qr in qrCodes" :key="qr.id" class="border-t border-light-outline-variant/40">
                            <td class="p-3.5 font-mono font-bold">{{ qr.qr_code_code }}</td>
                            <td class="p-3.5">{{ localized(qr.salon, 'name') }} ({{ qr.salon?.city }})</td>
                            <td class="p-3.5 font-mono">{{ qr.scans_count }}</td>
                            <td class="p-3.5 font-mono">{{ qr.qr_bookings_count }}</td>
                            <td class="p-3.5 font-mono text-success">₹{{ qr.qr_revenue_sum || 0 }}</td>
                            <td class="p-3.5"><StatusBadge :status="qr.is_active ? 'active' : 'suspended'" /></td>
                            <td class="p-3.5 flex gap-2">
                                <button @click="router.post(`/admin/qr/${qr.id}/toggle`)" class="px-3 py-1 rounded-full border border-light-outline-variant text-[11px] cursor-pointer">
                                    {{ qr.is_active ? 'Disable' : 'Enable' }}
                                </button>
                                <button @click="router.post(`/admin/qr/${qr.id}/regenerate`)" class="px-3 py-1 rounded-full border border-light-outline-variant text-[11px] inline-flex items-center gap-1 cursor-pointer">
                                    <RefreshCw class="w-3 h-3" /> Regenerate
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- 5. Users (Vendors & Customers CRUD) -->
            <div v-if="activeTab === 'users'" class="space-y-6">
                <form @submit.prevent="userForm.post('/admin/users', { onSuccess: () => userForm.reset('name', 'email', 'phone') })" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-5 grid grid-cols-1 sm:grid-cols-6 gap-3 text-xs items-end">
                    <input v-model="userForm.name" placeholder="Name" required class="rounded-xl border-light-outline-variant text-xs" />
                    <input v-model="userForm.email" type="email" placeholder="Email" required class="rounded-xl border-light-outline-variant text-xs" />
                    <input v-model="userForm.phone" placeholder="Phone" class="rounded-xl border-light-outline-variant text-xs" />
                    <select v-model="userForm.role" class="rounded-xl border-light-outline-variant text-xs">
                        <option value="vendor">Vendor</option>
                        <option value="customer">Customer</option>
                        <option value="worker">Worker</option>
                    </select>
                    <input v-model="userForm.password" type="password" placeholder="Password" required class="rounded-xl border-light-outline-variant text-xs" />
                    <button type="submit" class="py-2.5 px-4 rounded-full bg-light-primary text-light-on-primary text-xs font-medium cursor-pointer">+ Add User</button>
                </form>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-5">
                        <h3 class="font-display font-semibold mb-3">Vendors ({{ vendors.length }})</h3>
                        <div v-for="v in vendors" :key="v.id" class="py-2.5 border-b border-light-outline-variant/40 flex justify-between items-center text-xs">
                            <div>
                                <div class="font-medium">{{ v.name }}</div>
                                <div class="text-light-outline">{{ v.email }} · {{ v.phone }}</div>
                            </div>
                            <div class="flex gap-1.5">
                                <button @click="router.post(`/admin/users/${v.id}/impersonate`)" class="px-3 py-1 rounded-full bg-light-primary-container text-gold cursor-pointer">Login</button>
                                <button @click="router.post(`/admin/users/${v.id}/toggle`)" class="px-3 py-1 rounded-full border border-light-outline-variant cursor-pointer">{{ v.is_active ? 'Suspend' : 'Activate' }}</button>
                                <button @click="confirm('Delete user?') && router.delete(`/admin/users/${v.id}`)" class="p-1 text-light-error cursor-pointer"><Trash2 class="w-3.5 h-3.5" /></button>
                            </div>
                        </div>
                    </div>
                    <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-5">
                        <h3 class="font-display font-semibold mb-3">Customers ({{ customers.length }})</h3>
                        <div v-for="c in customers" :key="c.id" class="py-2.5 border-b border-light-outline-variant/40 flex justify-between items-center text-xs">
                            <div>
                                <div class="font-medium">{{ c.name }}</div>
                                <div class="text-light-outline">{{ c.phone || c.email }} · {{ c.bookings_count }} bookings</div>
                            </div>
                            <div class="flex gap-1.5">
                                <button @click="router.post(`/admin/users/${c.id}/toggle`)" class="px-3 py-1 rounded-full border border-light-outline-variant cursor-pointer">{{ c.is_active ? 'Suspend' : 'Activate' }}</button>
                                <button @click="confirm('Delete customer?') && router.delete(`/admin/users/${c.id}`)" class="p-1 text-light-error cursor-pointer"><Trash2 class="w-3.5 h-3.5" /></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 6. Reviews Moderation & Payouts -->
            <div v-if="activeTab === 'reviews'" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-5 space-y-3">
                    <h3 class="font-display font-semibold">Reviews Moderation</h3>
                    <div v-for="r in reviews" :key="r.id" class="p-3 rounded-xl border border-light-outline-variant/50 text-xs space-y-1.5">
                        <div class="flex justify-between">
                            <strong>{{ r.customer?.name }} → {{ r.salon?.name_en }}</strong>
                            <StatusBadge :status="r.status" />
                        </div>
                        <p class="text-light-on-surface-variant">★ {{ r.salon_rating }} · "{{ r.comment }}"</p>
                        <div class="flex gap-2 pt-1">
                            <button @click="router.post(`/admin/reviews/${r.id}/moderate`, { status: 'published' })" class="px-2.5 py-1 rounded-full border text-[11px] cursor-pointer">Publish</button>
                            <button @click="router.post(`/admin/reviews/${r.id}/moderate`, { status: 'hidden' })" class="px-2.5 py-1 rounded-full border text-[11px] cursor-pointer">Hide</button>
                            <button @click="router.delete(`/admin/reviews/${r.id}`)" class="px-2.5 py-1 rounded-full text-light-error text-[11px] cursor-pointer">Delete</button>
                        </div>
                    </div>
                </div>
                <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-5 space-y-3">
                    <h3 class="font-display font-semibold">Processed Payouts</h3>
                    <div v-for="p in payouts" :key="p.id" class="p-3 rounded-xl border border-light-outline-variant/50 text-xs flex justify-between items-center">
                        <div>
                            <div class="font-mono font-bold">{{ p.reference_no }}</div>
                            <div class="text-light-outline">{{ p.salon?.name_en }}</div>
                        </div>
                        <div class="text-right">
                            <div class="font-mono font-bold text-success">₹{{ p.amount_inr }}</div>
                            <StatusBadge :status="p.status" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- 7. Master Data, Cities, Categories, Coupons & CMS -->
            <div v-if="activeTab === 'settings'" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <form @submit.prevent="settingsForm.put('/admin/settings')" class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-6 space-y-4 text-xs">
                    <h3 class="font-display text-lg font-semibold">Platform Finance &amp; Booking Rules</h3>
                    <div>
                        <label class="block mb-1">Global Commission (%)</label>
                        <input v-model="settingsForm.global_commission_pct" type="number" step="0.5" class="w-full rounded-xl border-light-outline-variant text-sm" />
                    </div>
                    <div>
                        <label class="block mb-1">GST Tax (%)</label>
                        <input v-model="settingsForm.gst_tax_pct" type="number" class="w-full rounded-xl border-light-outline-variant text-sm" />
                    </div>
                    <div>
                        <label class="block mb-1">Slot Reservation Hold (Minutes)</label>
                        <input v-model="settingsForm.reservation_hold_minutes" type="number" class="w-full rounded-xl border-light-outline-variant text-sm" />
                    </div>
                    <button type="submit" class="px-5 py-2.5 rounded-full bg-light-primary text-light-on-primary text-xs font-medium cursor-pointer">Save Settings</button>
                </form>

                <!-- Coupons -->
                <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-6 space-y-4 text-xs">
                    <h3 class="font-display text-lg font-semibold">Coupons</h3>
                    <form @submit.prevent="couponForm.post('/admin/coupons', { onSuccess: () => couponForm.reset('code', 'title_en', 'title_hi') })" class="space-y-2.5">
                        <input v-model="couponForm.code" placeholder="Code (e.g. DIWALI25)" required class="w-full rounded-xl border-light-outline-variant text-xs uppercase" />
                        <div class="grid grid-cols-2 gap-2">
                            <input v-model="couponForm.title_en" placeholder="Title (EN)" required class="rounded-xl border-light-outline-variant text-xs" />
                            <input v-model="couponForm.title_hi" placeholder="शीर्षक (HI)" required class="rounded-xl border-light-outline-variant text-xs" />
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <select v-model="couponForm.discount_type" class="rounded-xl border-light-outline-variant text-xs"><option value="percentage">%</option><option value="fixed">₹</option></select>
                            <input v-model="couponForm.discount_value" type="number" required class="rounded-xl border-light-outline-variant text-xs" />
                            <input v-model="couponForm.min_order_inr" type="number" required class="rounded-xl border-light-outline-variant text-xs" />
                        </div>
                        <button type="submit" class="px-4 py-2 rounded-full bg-light-primary text-light-on-primary text-xs font-medium cursor-pointer">Create Coupon</button>
                    </form>
                    <div class="space-y-1.5 pt-2 border-t border-light-outline-variant/40">
                        <div v-for="cp in coupons" :key="cp.id" class="flex justify-between items-center">
                            <span class="font-mono font-bold">{{ cp.code }} ({{ cp.discount_value }}{{ cp.discount_type === 'percentage' ? '%' : '₹' }})</span>
                            <div class="flex gap-2">
                                <button @click="router.post(`/admin/coupons/${cp.id}/toggle`)" class="underline cursor-pointer">{{ cp.is_active ? 'Active' : 'Inactive' }}</button>
                                <button @click="router.delete(`/admin/coupons/${cp.id}`)" class="text-light-error cursor-pointer">Delete</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cities & Categories -->
                <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-6 space-y-4 text-xs">
                    <h3 class="font-display text-lg font-semibold">Cities</h3>
                    <form @submit.prevent="cityForm.post('/admin/cities', { onSuccess: () => cityForm.reset() })" class="flex gap-2">
                        <input v-model="cityForm.name_en" placeholder="City (EN)" required class="flex-1 rounded-xl border-light-outline-variant text-xs" />
                        <input v-model="cityForm.name_hi" placeholder="शहर (HI)" required class="flex-1 rounded-xl border-light-outline-variant text-xs" />
                        <button type="submit" class="px-4 py-2 rounded-full bg-light-primary text-light-on-primary text-xs cursor-pointer">Add</button>
                    </form>
                    <div class="flex flex-wrap gap-2">
                        <span v-for="ct in cities" :key="ct.id" class="px-3 py-1 rounded-full bg-light-surface-container inline-flex items-center gap-2">
                            {{ ct.name_en }} / {{ ct.name_hi }}
                            <button @click="router.delete(`/admin/cities/${ct.id}`)" class="text-light-error cursor-pointer">×</button>
                        </span>
                    </div>

                    <h3 class="font-display text-lg font-semibold pt-4 border-t border-light-outline-variant/40">Service Types / Categories (Dynamic)</h3>
                    <form @submit.prevent="categoryForm.post('/admin/categories', { onSuccess: () => categoryForm.reset() })" class="grid grid-cols-2 gap-2">
                        <input v-model="categoryForm.name_en" placeholder="Name (EN) e.g. Hair & Styling" required class="rounded-xl border-light-outline-variant text-xs" />
                        <input v-model="categoryForm.name_hi" placeholder="नाम (HI) e.g. हेयर और स्टाइलिंग" required class="rounded-xl border-light-outline-variant text-xs" />
                        <button type="submit" class="col-span-2 py-2 rounded-full bg-light-primary text-light-on-primary text-xs cursor-pointer">Add Service Type / Category</button>
                    </form>
                    <div class="flex flex-wrap gap-2">
                        <span v-for="cat in categories" :key="cat.id" :class="cat.is_active ? 'bg-light-secondary-container text-light-on-secondary-container' : 'bg-light-surface-container opacity-60'" class="px-3 py-1 rounded-full inline-flex items-center gap-2">
                            <button @click="router.post(`/admin/categories/${cat.id}/toggle`)" class="cursor-pointer" :title="cat.is_active ? 'Click to disable' : 'Click to enable'">
                                {{ cat.name_en }} / {{ cat.name_hi }}
                            </button>
                            <button @click="router.delete(`/admin/categories/${cat.id}`)" class="text-light-error cursor-pointer">×</button>
                        </span>
                    </div>
                </div>

                <!-- FAQs -->
                <div class="rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant p-6 space-y-3 text-xs">
                    <h3 class="font-display text-lg font-semibold">FAQs</h3>
                    <form @submit.prevent="faqForm.post('/admin/faqs', { onSuccess: () => faqForm.reset() })" class="space-y-2">
                        <input v-model="faqForm.question_en" placeholder="Question (EN)" required class="w-full rounded-xl border-light-outline-variant text-xs" />
                        <input v-model="faqForm.question_hi" placeholder="प्रश्न (HI)" required class="w-full rounded-xl border-light-outline-variant text-xs" />
                        <input v-model="faqForm.answer_en" placeholder="Answer (EN)" required class="w-full rounded-xl border-light-outline-variant text-xs" />
                        <input v-model="faqForm.answer_hi" placeholder="उत्तर (HI)" required class="w-full rounded-xl border-light-outline-variant text-xs" />
                        <button type="submit" class="px-4 py-2 rounded-full bg-light-primary text-light-on-primary text-xs cursor-pointer">Add FAQ</button>
                    </form>
                    <div v-for="f in faqs" :key="f.id" class="p-2.5 rounded-xl border border-light-outline-variant/40 flex justify-between items-center">
                        <span>{{ f.question_en }}</span>
                        <button @click="router.delete(`/admin/faqs/${f.id}`)" class="text-light-error cursor-pointer">Delete</button>
                    </div>
                </div>
            </div>

            <!-- Salon Create / Edit Modal -->
            <div v-if="showSalonModal" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4">
                <form @submit.prevent="submitSalon" class="max-w-lg w-full rounded-2xl bg-light-surface-container-lowest dark:bg-dark-surface-container-low p-6 space-y-3 text-xs max-h-[90vh] overflow-y-auto">
                    <h3 class="font-display text-xl font-bold">{{ editingSalon ? 'Edit Salon' : 'Add New Salon' }}</h3>
                    <div v-if="!editingSalon">
                        <label class="block mb-1">Vendor Owner</label>
                        <select v-model="salonForm.owner_id" required class="w-full rounded-xl border-light-outline-variant text-xs">
                            <option v-for="v in vendors" :key="v.id" :value="v.id">{{ v.name }} ({{ v.email }})</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <input v-model="salonForm.name_en" placeholder="Name (EN)" required class="rounded-xl border-light-outline-variant text-xs" />
                        <input v-model="salonForm.name_hi" placeholder="नाम (HI)" required class="rounded-xl border-light-outline-variant text-xs" />
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <select v-model="salonForm.salon_type" class="rounded-xl border-light-outline-variant text-xs">
                            <option value="unisex">Unisex</option>
                            <option value="women">Women</option>
                            <option value="men">Men</option>
                            <option value="spa">Spa</option>
                        </select>
                        <input v-model="salonForm.phone" placeholder="Phone" required class="rounded-xl border-light-outline-variant text-xs" />
                    </div>
                    <input v-model="salonForm.address_line" placeholder="Street Address" required class="w-full rounded-xl border-light-outline-variant text-xs" />
                    <div class="grid grid-cols-3 gap-2">
                        <input v-model="salonForm.area" placeholder="Area" required class="rounded-xl border-light-outline-variant text-xs" />
                        <input v-model="salonForm.city" placeholder="City" required class="rounded-xl border-light-outline-variant text-xs" />
                        <input v-model="salonForm.pin_code" placeholder="PIN" required class="rounded-xl border-light-outline-variant text-xs" />
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <input v-model="salonForm.commission_rate_pct" type="number" step="0.5" placeholder="Commission %" required class="rounded-xl border-light-outline-variant text-xs" />
                        <select v-model="salonForm.status" class="rounded-xl border-light-outline-variant text-xs">
                            <option value="active">Active</option>
                            <option value="pending">Pending</option>
                            <option value="suspended">Suspended</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showSalonModal = false" class="px-4 py-2 rounded-full text-xs cursor-pointer">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-full bg-light-primary text-light-on-primary text-xs font-medium cursor-pointer">Save Salon</button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
