<script setup>
import { computed, onMounted, ref } from 'vue';
import axios from 'axios';
import Login from './components/Login.vue';

axios.defaults.headers.common.Accept = 'application/json';

const currentUser = ref(null);
const checkingSession = ref(true);
const activePage = ref('dashboard');
const mobileMenuOpen = ref(false);
const loading = ref(false);
const toast = ref({ message: '', type: 'success' });
let toastTimer;

const products = ref([]);
const categories = ref([]);
const transactions = ref([]);
const stockMovements = ref([]);

const productSearch = ref('');
const transactionSearch = ref('');
const movementFilter = ref('all');

const showProductModal = ref(false);
const showCategoryModal = ref(false);
const showStockModal = ref(false);
const showDetailModal = ref(false);
const showReceiptModal = ref(false);

const selectedTransaction = ref(null);
const lastReceipt = ref(null);

const productForm = ref(emptyProductForm());
const categoryForm = ref({ id: null, name: '', description: '' });
const stockForm = ref({ product: null, stock: 0, notes: '' });

const cart = ref([]);
const amountPaid = ref('');

function emptyProductForm() {
    return {
        id: null,
        category_id: '',
        name: '',
        sku: '',
        barcode: '',
        description: '',
        price: '',
        stock: 0,
        minimum_stock: 5,
        is_active: true,
    };
}

// Foto ilustratif berdasarkan nama/kategori produk. Tidak mengubah skema database.
function productImage(product) {
    const text = `${product?.name || ''} ${product?.category?.name || ''}`.toLowerCase();

    if (/(mie|mi instan|noodle|ramen)/.test(text)) return '/images/products/instant-noodles.webp';
    if (/(snack|keripik|biskuit|wafer|roti|cokelat|permen|makanan ringan)/.test(text)) return '/images/products/snacks.webp';
    if (/(sabun|shampoo|sampo|pasta gigi|odol|tisu|detergen|toiletries|perawatan)/.test(text)) return '/images/products/personal-care.webp';
    if (/(beras|gula|minyak|sembako|tepung|garam|kebutuhan pokok)/.test(text)) return '/images/products/groceries.webp';
    if (/(susu|kotak|kaleng|soda|minuman kemasan)/.test(text)) return '/images/products/packaged-drinks.webp';
    if (/(air mineral|air putih|teh|kopi|jus|juice|sirup|minuman|drink|water)/.test(text)) return '/images/products/bottled-drinks.webp';
    if (/(pulpen|pena|pensil|spidol|stabilo|marker|ballpoint)/.test(text)) return '/images/products/writing-tools.webp';
    if (/(buku|kertas|penggaris|penghapus|alat tulis|stationery|atk)/.test(text)) return '/images/products/stationery.webp';

    return '/images/products/groceries.webp';
}

const isAdmin = computed(() => currentUser.value?.role === 'admin');
const isCashier = computed(() => currentUser.value?.role === 'cashier');

const pageMeta = computed(() => {
    const map = {
        dashboard: ['Dashboard', 'Ringkasan operasional koperasi hari ini.'],
        products: ['Manajemen Produk', 'Kelola katalog, harga, dan ketersediaan produk.'],
        categories: ['Kategori Produk', 'Atur pengelompokan produk koperasi.'],
        pos: ['Kasir / Point of Sale', 'Proses pembelian dengan perhitungan transaksi dari server.'],
        transactions: ['Riwayat Transaksi', 'Telusuri transaksi dan periksa detail penjualan.'],
        stock: ['Smart Stock', 'Pantau stok kritis, rekomendasi restock, dan mutasi persediaan.'],
        reports: ['Laporan Penjualan', 'Ringkasan performa penjualan berdasarkan transaksi tersimpan.'],
    };
    return map[activePage.value] || map.dashboard;
});

const navigation = computed(() => {
    const items = [
        { key: 'dashboard', label: 'Dashboard', icon: '⌂', group: 'Utama' },
        { key: 'pos', label: 'Kasir / POS', icon: '▣', group: 'Utama' },
        { key: 'transactions', label: 'Riwayat Transaksi', icon: '◷', group: 'Operasional' },
    ];

    if (isAdmin.value) {
        items.splice(2, 0,
            { key: 'products', label: 'Produk', icon: '▦', group: 'Inventaris' },
            { key: 'categories', label: 'Kategori', icon: '▤', group: 'Inventaris' },
            { key: 'stock', label: 'Smart Stock', icon: '⇄', group: 'Inventaris' },
        );
        items.push({ key: 'reports', label: 'Laporan', icon: '▥', group: 'Analitik' });
    }

    return items;
});
const navigationGroups = computed(() => [...new Set(navigation.value.map((item) => item.group))]);

const activeProducts = computed(() => products.value.filter((product) => product.is_active));
const lowStockProducts = computed(() => activeProducts.value
    .filter((product) => Number(product.stock) <= Number(product.minimum_stock))
    .sort((a, b) => Number(a.stock) - Number(b.stock)));

const outOfStockCount = computed(() => activeProducts.value.filter((product) => Number(product.stock) <= 0).length);
const inventoryUnits = computed(() => activeProducts.value.reduce((sum, product) => sum + Number(product.stock || 0), 0));
const todayTransactions = computed(() => transactions.value.filter((transaction) => isToday(transaction.created_at)));
const todayRevenue = computed(() => todayTransactions.value.reduce((sum, transaction) => sum + Number(transaction.total_amount || 0), 0));
const monthTransactions = computed(() => transactions.value.filter((transaction) => isThisMonth(transaction.created_at)));
const monthRevenue = computed(() => monthTransactions.value.reduce((sum, transaction) => sum + Number(transaction.total_amount || 0), 0));
const averageTransaction = computed(() => monthTransactions.value.length ? monthRevenue.value / monthTransactions.value.length : 0);

const filteredProducts = computed(() => {
    const term = productSearch.value.trim().toLowerCase();
    if (!term) return products.value;
    return products.value.filter((product) =>
        [product.name, product.sku, product.barcode, product.category?.name]
            .some((value) => String(value || '').toLowerCase().includes(term))
    );
});

const filteredTransactions = computed(() => {
    const term = transactionSearch.value.trim().toLowerCase();
    if (!term) return transactions.value;
    return transactions.value.filter((transaction) =>
        [
            transaction.transaction_number,
            transaction.user?.name,
            transaction.user?.email,
            transaction.status,
        ].some((value) => String(value || '').toLowerCase().includes(term))
    );
});

const filteredMovements = computed(() => {
    if (movementFilter.value === 'all') return stockMovements.value;
    return stockMovements.value.filter((movement) => movement.movement_type === movementFilter.value);
});

const cartTotal = computed(() => cart.value.reduce(
    (sum, item) => sum + Number(item.price) * Number(item.quantity),
    0
));
const cartQuantity = computed(() => cart.value.reduce((sum, item) => sum + Number(item.quantity), 0));
const changeAmount = computed(() => Math.max(Number(amountPaid.value || 0) - cartTotal.value, 0));
const canCheckout = computed(() => cart.value.length > 0 && Number(amountPaid.value || 0) >= cartTotal.value && !loading.value);

const salesLast7Days = computed(() => {
    const days = [];
    for (let offset = 6; offset >= 0; offset -= 1) {
        const date = new Date();
        date.setHours(0, 0, 0, 0);
        date.setDate(date.getDate() - offset);
        const key = dateKey(date);
        const amount = transactions.value
            .filter((transaction) => dateKey(new Date(transaction.created_at)) === key)
            .reduce((sum, transaction) => sum + Number(transaction.total_amount || 0), 0);
        days.push({
            key,
            label: new Intl.DateTimeFormat('id-ID', { weekday: 'short' }).format(date),
            amount,
        });
    }
    const max = Math.max(...days.map((day) => day.amount), 1);
    return days.map((day) => ({ ...day, height: Math.max(5, (day.amount / max) * 100) }));
});

const topProducts = computed(() => {
    const totals = new Map();
    for (const transaction of transactions.value) {
        for (const detail of transaction.details || []) {
            const name = detail.product?.name || `Produk #${detail.product_id}`;
            const current = totals.get(name) || { name, quantity: 0, revenue: 0 };
            current.quantity += Number(detail.quantity || 0);
            current.revenue += Number(detail.line_total || 0);
            totals.set(name, current);
        }
    }
    return [...totals.values()].sort((a, b) => b.quantity - a.quantity).slice(0, 5);
});

function showToast(message, type = 'success') {
    toast.value = { message, type };
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toast.value = { message: '', type: 'success' };
    }, 3800);
}

function errorText(error) {
    const data = error?.response?.data;
    if (data?.errors) {
        const first = Object.values(data.errors).flat()[0];
        if (first) return first;
    }
    return data?.message || error?.message || 'Terjadi kesalahan. Silakan coba lagi.';
}

function unwrap(response) {
    return response?.data?.data ?? response?.data ?? null;
}

function clearSession() {
    localStorage.removeItem('smart_koperasi_token');
    localStorage.removeItem('smart_koperasi_user');
    delete axios.defaults.headers.common.Authorization;
    currentUser.value = null;
    products.value = [];
    categories.value = [];
    transactions.value = [];
    stockMovements.value = [];
    cart.value = [];
    activePage.value = 'dashboard';
}

async function loadApplicationData() {
    loading.value = true;
    const requests = await Promise.allSettled([
        axios.get('/api/products'),
        axios.get('/api/categories'),
        axios.get('/api/transactions'),
    ]);

    if (requests[0].status === 'fulfilled') products.value = unwrap(requests[0].value) || [];
    else if (requests[0].reason?.response?.status === 401) return handleExpiredSession();
    else showToast(`Produk: ${errorText(requests[0].reason)}`, 'error');

    if (requests[1].status === 'fulfilled') categories.value = unwrap(requests[1].value) || [];
    else if (requests[1].reason?.response?.status === 401) return handleExpiredSession();
    else showToast(`Kategori: ${errorText(requests[1].reason)}`, 'error');

    if (requests[2].status === 'fulfilled') transactions.value = unwrap(requests[2].value) || [];
    else if (requests[2].reason?.response?.status === 401) return handleExpiredSession();
    else showToast(`Transaksi: ${errorText(requests[2].reason)}`, 'error');

    if (isAdmin.value) await loadStockMovements(false);
    loading.value = false;
}

async function loadStockMovements(showMessage = true) {
    if (!isAdmin.value) return;
    try {
        const response = await axios.get('/api/stock-movements');
        stockMovements.value = unwrap(response) || [];
    } catch (error) {
        if (error.response?.status === 401) handleExpiredSession();
        else if (showMessage) showToast(errorText(error), 'error');
    }
}

function handleExpiredSession() {
    loading.value = false;
    clearSession();
    checkingSession.value = false;
    showToast('Sesi berakhir. Silakan masuk kembali.', 'error');
}

async function handleAuthenticated({ token, user }) {
    localStorage.setItem('smart_koperasi_token', token);
    localStorage.setItem('smart_koperasi_user', JSON.stringify(user));
    axios.defaults.headers.common.Authorization = `Bearer ${token}`;
    currentUser.value = user;
    activePage.value = 'dashboard';
    await loadApplicationData();
}

async function logout() {
    try {
        await axios.post('/api/logout');
    } catch (error) {
        // Session is cleared locally even if the network is unavailable.
    }
    clearSession();
    showToast('Kamu berhasil keluar dari Smart Koperasi.');
}

async function navigate(page) {
    activePage.value = page;
    mobileMenuOpen.value = false;
    if (page === 'stock') await loadStockMovements();
    if (page === 'transactions') await loadTransactions();
    if (page === 'products' || page === 'pos') await loadProducts();
}

async function loadProducts() {
    try {
        products.value = unwrap(await axios.get('/api/products')) || [];
    } catch (error) {
        if (error.response?.status === 401) handleExpiredSession();
        else showToast(errorText(error), 'error');
    }
}

async function loadTransactions() {
    try {
        transactions.value = unwrap(await axios.get('/api/transactions')) || [];
    } catch (error) {
        if (error.response?.status === 401) handleExpiredSession();
        else showToast(errorText(error), 'error');
    }
}

function openProductModal(product = null) {
    productForm.value = product
        ? {
            id: product.id,
            category_id: product.category_id,
            name: product.name,
            sku: product.sku,
            barcode: product.barcode || '',
            description: product.description || '',
            price: Number(product.price),
            stock: Number(product.stock),
            minimum_stock: Number(product.minimum_stock || 0),
            is_active: Boolean(product.is_active),
        }
        : emptyProductForm();
    showProductModal.value = true;
}

async function saveProduct() {
    const form = productForm.value;
    const payload = {
        category_id: Number(form.category_id),
        name: form.name.trim(),
        sku: form.sku.trim(),
        barcode: form.barcode.trim() || null,
        description: form.description.trim() || null,
        price: Number(form.price),
        minimum_stock: Number(form.minimum_stock),
        is_active: Boolean(form.is_active),
    };

    if (!form.id) payload.stock = Number(form.stock);

    try {
        loading.value = true;
        if (form.id) await axios.put(`/api/products/${form.id}`, payload);
        else await axios.post('/api/products', payload);
        showProductModal.value = false;
        await loadProducts();
        showToast(form.id ? 'Produk berhasil diperbarui.' : 'Produk berhasil ditambahkan.');
    } catch (error) {
        showToast(errorText(error), 'error');
    } finally {
        loading.value = false;
    }
}

async function deleteProduct(product) {
    if (!window.confirm(`Hapus produk "${product.name}"? Produk yang memiliki riwayat transaksi atau mutasi stok tidak dapat dihapus. Kamu bisa menonaktifkannya.`)) return;
    try {
        await axios.delete(`/api/products/${product.id}`);
        await loadProducts();
        showToast('Produk berhasil dihapus.');
    } catch (error) {
        showToast(errorText(error), 'error');
    }
}

function openCategoryModal(category = null) {
    categoryForm.value = category
        ? { id: category.id, name: category.name, description: category.description || '' }
        : { id: null, name: '', description: '' };
    showCategoryModal.value = true;
}

async function saveCategory() {
    const form = categoryForm.value;
    const payload = { name: form.name.trim(), description: form.description.trim() || null };
    try {
        loading.value = true;
        if (form.id) await axios.put(`/api/categories/${form.id}`, payload);
        else await axios.post('/api/categories', payload);
        showCategoryModal.value = false;
        categories.value = unwrap(await axios.get('/api/categories')) || [];
        showToast(form.id ? 'Kategori berhasil diperbarui.' : 'Kategori berhasil ditambahkan.');
    } catch (error) {
        showToast(errorText(error), 'error');
    } finally {
        loading.value = false;
    }
}

async function deleteCategory(category) {
    if (!window.confirm(`Hapus kategori "${category.name}"? Kategori yang masih memiliki produk tidak dapat dihapus.`)) return;
    try {
        await axios.delete(`/api/categories/${category.id}`);
        categories.value = unwrap(await axios.get('/api/categories')) || [];
        showToast('Kategori berhasil dihapus.');
    } catch (error) {
        showToast(errorText(error), 'error');
    }
}

function openStockModal(product) {
    stockForm.value = {
        product,
        stock: Number(product.stock),
        notes: '',
    };
    showStockModal.value = true;
}

async function saveStockAdjustment() {
    const form = stockForm.value;
    try {
        loading.value = true;
        await axios.patch(`/api/products/${form.product.id}/stock`, {
            stock: Number(form.stock),
            notes: form.notes.trim(),
        });
        showStockModal.value = false;
        await Promise.all([loadProducts(), loadStockMovements(false)]);
        showToast('Stok berhasil disesuaikan dan mutasinya tercatat.');
    } catch (error) {
        showToast(errorText(error), 'error');
    } finally {
        loading.value = false;
    }
}

function addToCart(product) {
    if (Number(product.stock) < 1) {
        showToast('Stok produk sedang kosong.', 'error');
        return;
    }
    const existing = cart.value.find((item) => item.id === product.id);
    if (existing) {
        if (existing.quantity >= Number(product.stock)) {
            showToast(`Stok ${product.name} hanya ${product.stock}.`, 'error');
            return;
        }
        existing.quantity += 1;
    } else {
        cart.value.push({
            id: product.id,
            name: product.name,
            sku: product.sku,
            price: Number(product.price),
            stock: Number(product.stock),
            image: productImage(product),
            quantity: 1,
        });
    }
}

function changeCartQuantity(item, amount) {
    const next = item.quantity + amount;
    if (next < 1) {
        removeFromCart(item.id);
        return;
    }
    if (next > item.stock) {
        showToast(`Stok ${item.name} hanya ${item.stock}.`, 'error');
        return;
    }
    item.quantity = next;
}

function removeFromCart(productId) {
    cart.value = cart.value.filter((item) => item.id !== productId);
}

function setExactCash(value) {
    amountPaid.value = String(value);
}

async function checkout() {
    if (!cart.value.length) {
        showToast('Keranjang masih kosong.', 'error');
        return;
    }
    if (Number(amountPaid.value || 0) < cartTotal.value) {
        showToast('Jumlah pembayaran belum mencukupi.', 'error');
        return;
    }

    try {
        loading.value = true;
        const response = await axios.post('/api/transactions', {
            items: cart.value.map((item) => ({
                product_id: item.id,
                quantity: item.quantity,
            })),
            amount_paid: Number(amountPaid.value).toFixed(2),
            payment_method: 'cash',
        });
        lastReceipt.value = unwrap(response);
        showReceiptModal.value = true;
        cart.value = [];
        amountPaid.value = '';
        await Promise.all([loadProducts(), loadTransactions()]);
        showToast('Transaksi berhasil disimpan.');
    } catch (error) {
        showToast(errorText(error), 'error');
        if (error.response?.status === 422) await loadProducts();
    } finally {
        loading.value = false;
    }
}

async function openTransactionDetail(transaction) {
    try {
        selectedTransaction.value = unwrap(await axios.get(`/api/transactions/${transaction.id}`));
        showDetailModal.value = true;
    } catch (error) {
        showToast(errorText(error), 'error');
    }
}

function clearCart() {
    cart.value = [];
    amountPaid.value = '';
}

function printReceipt() {
    window.print();
}

function closeAllModals() {
    showProductModal.value = false;
    showCategoryModal.value = false;
    showStockModal.value = false;
    showDetailModal.value = false;
    showReceiptModal.value = false;
}

function isToday(value) {
    if (!value) return false;
    return dateKey(new Date(value)) === dateKey(new Date());
}

function isThisMonth(value) {
    if (!value) return false;
    const date = new Date(value);
    const now = new Date();
    return date.getFullYear() === now.getFullYear() && date.getMonth() === now.getMonth();
}

function dateKey(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

function formatCurrency(value) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value || 0));
}

function formatDate(value, withTime = true) {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '-';
    return new Intl.DateTimeFormat('id-ID', withTime
        ? { dateStyle: 'medium', timeStyle: 'short' }
        : { dateStyle: 'medium' }
    ).format(date);
}

function initials(name = '') {
    return String(name).trim().split(/\s+/).slice(0, 2).map((part) => part[0]?.toUpperCase() || '').join('') || 'SK';
}

function restockRecommendation(product) {
    const minimum = Number(product.minimum_stock || 0);
    return Math.max((minimum * 2) - Number(product.stock || 0), 0);
}

function movementLabel(type) {
    const labels = {
        initial: 'Stok awal',
        sale: 'Penjualan',
        restock: 'Restock',
        adjustment: 'Penyesuaian',
    };
    return labels[type] || type || '-';
}

onMounted(async () => {
    const token = localStorage.getItem('smart_koperasi_token');
    if (!token) {
        checkingSession.value = false;
        return;
    }

    axios.defaults.headers.common.Authorization = `Bearer ${token}`;
    try {
        const response = await axios.get('/api/me');
        const user = unwrap(response);
        currentUser.value = user?.user || user;
        await loadApplicationData();
    } catch (error) {
        clearSession();
    } finally {
        checkingSession.value = false;
    }
});
</script>

<template>
    <div v-if="checkingSession" class="boot-screen">
        <div class="boot-mark">SK</div>
        <div class="spinner"></div>
        <p>Menyiapkan Smart Koperasi...</p>
    </div>

    <Login v-else-if="!currentUser" @authenticated="handleAuthenticated" />

    <div v-else class="app-shell">
        <div v-if="mobileMenuOpen" class="mobile-scrim" @click="mobileMenuOpen = false"></div>

        <aside class="sidebar" :class="{ 'sidebar-open': mobileMenuOpen }">
            <div class="sidebar-brand">
                <div class="brand-symbol">SK</div>
                <div class="brand-copy">
                    <strong>SMART KOPERASI</strong>
                    <span>INVENTORY & POS SYSTEM</span>
                </div>
                <button class="icon-button sidebar-close" aria-label="Tutup menu" @click="mobileMenuOpen = false">×</button>
            </div>

            <div class="workspace-chip">
                <span class="workspace-dot"></span>
                <span>Koperasi Kampus</span>
                <span class="workspace-caret">⌄</span>
            </div>

            <nav class="sidebar-nav">
                <template v-for="group in navigationGroups" :key="group">
                    <p class="nav-caption">{{ group }}</p>
                    <button
                        v-for="item in navigation.filter((entry) => entry.group === group)"
                        :key="item.key"
                        class="nav-item"
                        :class="{ active: activePage === item.key }"
                        @click="navigate(item.key)"
                    >
                        <span class="nav-icon">{{ item.icon }}</span>
                        <span>{{ item.label }}</span>
                        <span v-if="item.key === 'stock' && lowStockProducts.length" class="nav-count">{{ lowStockProducts.length }}</span>
                    </button>
                </template>
            </nav>

            <div class="sidebar-bottom">
                <div class="sidebar-help">
                    <div class="help-icon">✦</div>
                    <strong>Smart Stock Alert</strong>
                    <p>{{ lowStockProducts.length ? `${lowStockProducts.length} produk perlu diperiksa.` : 'Persediaan aktif dalam batas aman.' }}</p>
                    <button @click="navigate(isAdmin ? 'stock' : 'pos')">{{ isAdmin ? 'Lihat persediaan' : 'Buka kasir' }} <span>→</span></button>
                </div>
                <div class="sidebar-version">SMART KOPERASI <span>v1.0</span></div>
            </div>
        </aside>

        <main class="main-area">
            <header class="topbar">
                <div class="topbar-left">
                    <button class="icon-button mobile-menu-button" aria-label="Buka menu" @click="mobileMenuOpen = true">☰</button>
                    <div class="breadcrumb">Workspace <span>/</span> <strong>{{ pageMeta[0] }}</strong></div>
                </div>
                <div class="topbar-right">
                    <div class="system-status"><span></span> Sistem aktif</div>
                    <div class="topbar-divider"></div>
                    <div class="user-identity">
                        <div class="avatar">{{ initials(currentUser.name) }}</div>
                        <div class="user-copy">
                            <strong>{{ currentUser.name }}</strong>
                            <span>{{ isAdmin ? 'Administrator' : 'Cashier' }}</span>
                        </div>
                    </div>
                    <button class="logout-button" @click="logout" title="Keluar">↪</button>
                </div>
            </header>

            <section class="page-content">
                <div class="page-heading">
                    <div>
                        <p class="eyebrow">OVERVIEW / {{ isAdmin ? 'ADMIN PANEL' : 'CASHIER PANEL' }}</p>
                        <h1>{{ pageMeta[0] }}</h1>
                        <p class="page-description">{{ pageMeta[1] }}</p>
                    </div>
                    <div class="heading-date">{{ formatDate(new Date(), false) }}</div>
                </div>

                <div v-if="activePage === 'dashboard'" class="page-stack">
                    <section class="welcome-banner">
                        <div class="welcome-copy">
                            <span class="banner-kicker">SMART KOPERASI MANAGEMENT</span>
                            <h2>Selamat datang, {{ currentUser.name?.split(' ')[0] || 'Pengguna' }}.</h2>
                            <p>Pantau aktivitas koperasi, kelola persediaan, dan proses transaksi dari satu tempat.</p>
                            <button class="banner-button" @click="navigate(isAdmin ? 'products' : 'pos')">
                                {{ isAdmin ? 'Kelola produk' : 'Mulai transaksi' }} <span>→</span>
                            </button>
                        </div>
                        <div class="banner-art" aria-hidden="true">
                            <div class="art-ring ring-a"></div>
                            <div class="art-ring ring-b"></div>
                            <div class="art-card">
                                <span>DAILY OPERATION</span>
                                <strong>{{ todayTransactions.length }}</strong>
                                <small>Transaksi hari ini</small>
                                <div class="art-bars"><i></i><i></i><i></i><i></i><i></i><i></i></div>
                            </div>
                        </div>
                    </section>

                    <section v-if="isAdmin" class="feature-banner dashboard-feature">
                        <div class="feature-banner-icon">✦</div>
                        <div>
                            <span>FITUR UNGGULAN ADMIN</span>
                            <h2>Smart Inventory Intelligence</h2>
                            <p>Deteksi stok kritis, klasifikasi prioritas, rekomendasi restock, dan pencatatan mutasi persediaan dalam satu alur kerja.</p>
                        </div>
                        <button class="feature-shortcut" @click="navigate('stock')">Buka Smart Stock <span>→</span></button>
                    </section>
                    <section v-else class="feature-banner dashboard-feature">
                        <div class="feature-banner-icon">▣</div>
                        <div>
                            <span>FITUR UNGGULAN KASIR</span>
                            <h2>Smart POS & Atomic Checkout</h2>
                            <p>Keranjang multi-item, hitung total dari database, validasi stok di server, dan transaksi all-or-nothing agar stok tidak terpotong sebagian.</p>
                        </div>
                        <button class="feature-shortcut" @click="navigate('pos')">Mulai transaksi <span>→</span></button>
                    </section>

                    <div class="stat-grid">
                        <article class="stat-card">
                            <div class="stat-top"><span class="stat-icon green">▦</span><span class="stat-trend">KATALOG</span></div>
                            <p>Total produk aktif</p>
                            <strong>{{ activeProducts.length }}</strong>
                            <small>{{ categories.length }} kategori tersedia</small>
                        </article>
                        <article class="stat-card">
                            <div class="stat-top"><span class="stat-icon blue">⇄</span><span class="stat-trend">INVENTARIS</span></div>
                            <p>Unit persediaan</p>
                            <strong>{{ inventoryUnits.toLocaleString('id-ID') }}</strong>
                            <small>Jumlah stok seluruh produk aktif</small>
                        </article>
                        <article class="stat-card">
                            <div class="stat-top"><span class="stat-icon amber">◷</span><span class="stat-trend">HARI INI</span></div>
                            <p>Transaksi hari ini</p>
                            <strong>{{ todayTransactions.length }}</strong>
                            <small>{{ formatCurrency(todayRevenue) }} omzet hari ini</small>
                        </article>
                        <article class="stat-card">
                            <div class="stat-top"><span class="stat-icon red">!</span><span class="stat-trend">PERHATIAN</span></div>
                            <p>Stok perlu diperiksa</p>
                            <strong>{{ lowStockProducts.length }}</strong>
                            <small>{{ outOfStockCount }} produk habis</small>
                        </article>
                    </div>

                    <div class="dashboard-grid">
                        <section class="panel sales-panel">
                            <div class="panel-heading">
                                <div><h3>Aktivitas penjualan</h3><p>Nilai transaksi selama 7 hari terakhir</p></div>
                                <span class="panel-tag">7 HARI</span>
                            </div>
                            <div class="chart-total">{{ formatCurrency(salesLast7Days.reduce((sum, day) => sum + day.amount, 0)) }}</div>
                            <div class="bar-chart">
                                <div v-for="day in salesLast7Days" :key="day.key" class="bar-column">
                                    <strong v-if="day.amount">{{ formatCurrency(day.amount) }}</strong>
                                    <div class="bar-track"><div class="bar-fill" :style="{ height: `${day.height}%` }"></div></div>
                                    <span>{{ day.label }}</span>
                                </div>
                            </div>
                            <div v-if="!transactions.length" class="chart-empty">Belum ada transaksi untuk ditampilkan. Aktivitas penjualan akan muncul setelah kasir memproses pembelian.</div>
                        </section>

                        <section class="panel alert-panel">
                            <div class="panel-heading">
                                <div><h3>Smart Stock Alert</h3><p>Produk pada atau di bawah stok minimum</p></div>
                                <span class="alert-count">{{ lowStockProducts.length }}</span>
                            </div>
                            <div v-if="lowStockProducts.length" class="alert-list">
                                <div v-for="product in lowStockProducts.slice(0, 4)" :key="product.id" class="alert-row">
                                    <img class="product-mini-icon" :src="productImage(product)" :alt="'Foto ' + product.name" loading="lazy" decoding="async">
                                    <div class="alert-product"><strong>{{ product.name }}</strong><span>{{ product.sku }}</span></div>
                                    <div class="alert-stock"><strong :class="{ danger: Number(product.stock) === 0 }">{{ product.stock }}</strong><span>stok</span></div>
                                </div>
                            </div>
                            <div v-else class="empty-state compact"><span>✓</span><strong>Stok dalam batas aman</strong><p>Belum ada produk yang mencapai batas stok minimum.</p></div>
                            <button v-if="isAdmin" class="text-action" @click="navigate('stock')">Buka rekomendasi restock <span>→</span></button>
                        </section>
                    </div>

                    <section class="panel recent-panel">
                        <div class="panel-heading">
                            <div><h3>Transaksi terbaru</h3><p>Aktivitas penjualan terakhir yang tercatat</p></div>
                            <button class="text-action" @click="navigate('transactions')">Lihat semua <span>→</span></button>
                        </div>
                        <div v-if="transactions.length" class="table-wrap">
                            <table>
                                <thead><tr><th>No. transaksi</th><th>Kasir</th><th>Tanggal</th><th>Total</th><th>Status</th><th></th></tr></thead>
                                <tbody>
                                    <tr v-for="transaction in transactions.slice(0, 5)" :key="transaction.id">
                                        <td class="primary-cell">{{ transaction.transaction_number }}</td>
                                        <td>{{ transaction.user?.name || '-' }}</td>
                                        <td>{{ formatDate(transaction.created_at) }}</td>
                                        <td class="money-cell">{{ formatCurrency(transaction.total_amount) }}</td>
                                        <td><span class="status-pill success">{{ transaction.status || 'completed' }}</span></td>
                                        <td><button class="table-link" @click="openTransactionDetail(transaction)">Detail</button></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div v-else class="empty-state"><span>◷</span><strong>Belum ada transaksi</strong><p>Transaksi yang berhasil diproses akan muncul di sini.</p></div>
                    </section>
                </div>

                <div v-else-if="activePage === 'products'" class="page-stack">
                    <div class="toolbar">
                        <div class="search-box"><span>⌕</span><input v-model="productSearch" placeholder="Cari nama produk, SKU, atau barcode..."></div>
                        <button class="primary-button" @click="openProductModal()">＋ Tambah produk</button>
                    </div>
                    <div class="inline-stats">
                        <span><strong>{{ products.length }}</strong> seluruh produk</span>
                        <span><strong>{{ activeProducts.length }}</strong> produk aktif</span>
                        <span><strong>{{ lowStockProducts.length }}</strong> stok perlu diperiksa</span>
                    </div>
                    <section class="panel">
                        <div class="panel-heading"><div><h3>Daftar produk</h3><p>Data produk yang tersimpan pada database koperasi</p></div><span class="panel-tag">{{ filteredProducts.length }} PRODUK</span></div>
                        <div v-if="filteredProducts.length" class="table-wrap">
                            <table>
                                <thead><tr><th>Produk</th><th>SKU / Barcode</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th><th class="actions-head">Aksi</th></tr></thead>
                                <tbody>
                                    <tr v-for="product in filteredProducts" :key="product.id">
                                        <td><div class="product-cell"><img class="product-avatar product-photo" :src="productImage(product)" :alt="'Foto ' + product.name" loading="lazy" decoding="async"><div><strong>{{ product.name }}</strong><small>{{ product.description || 'Tidak ada deskripsi' }}</small></div></div></td>
                                        <td><strong>{{ product.sku }}</strong><small class="muted-block">{{ product.barcode || 'Tanpa barcode' }}</small></td>
                                        <td>{{ product.category?.name || '-' }}</td>
                                        <td class="money-cell">{{ formatCurrency(product.price) }}</td>
                                        <td><span class="stock-badge" :class="Number(product.stock) <= Number(product.minimum_stock) ? 'low' : 'normal'">{{ product.stock }} unit</span></td>
                                        <td><span class="status-pill" :class="product.is_active ? 'success' : 'muted'">{{ product.is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                        <td><div class="table-actions"><button class="small-action" @click="openProductModal(product)">Edit</button><button class="small-action" @click="openStockModal(product)">Stok</button><button class="small-action danger-action" @click="deleteProduct(product)">Hapus</button></div></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div v-else class="empty-state"><span>▦</span><strong>Produk tidak ditemukan</strong><p>Coba ubah kata kunci pencarian atau tambahkan produk baru.</p></div>
                    </section>
                </div>

                <div v-else-if="activePage === 'categories'" class="page-stack">
                    <div class="toolbar"><div class="toolbar-note">Kategori membantu mengelompokkan produk agar lebih mudah dikelola.</div><button class="primary-button" @click="openCategoryModal()">＋ Tambah kategori</button></div>
                    <div class="category-grid">
                        <article v-for="category in categories" :key="category.id" class="category-card">
                            <div class="category-card-top"><div class="category-icon">▤</div><span class="panel-tag">KATEGORI</span></div>
                            <h3>{{ category.name }}</h3>
                            <p>{{ category.description || 'Belum ada deskripsi kategori.' }}</p>
                            <div class="category-card-bottom"><span><strong>{{ category.products_count ?? 0 }}</strong> produk</span><div><button class="small-action" @click="openCategoryModal(category)">Edit</button><button class="small-action danger-action" @click="deleteCategory(category)">Hapus</button></div></div>
                        </article>
                        <div v-if="!categories.length" class="empty-state"><span>▤</span><strong>Belum ada kategori</strong><p>Tambahkan kategori pertama untuk mengelompokkan produk.</p></div>
                    </div>
                </div>

                <div v-else-if="activePage === 'pos'" class="page-stack">
                    <div class="pos-layout">
                        <section class="panel catalog-panel">
                            <div class="panel-heading"><div><h3>Pilih produk</h3><p>Produk aktif dengan stok tersedia</p></div><span class="panel-tag">{{ activeProducts.filter((p) => Number(p.stock) > 0).length }} TERSEDIA</span></div>
                            <div class="search-box pos-search"><span>⌕</span><input v-model="productSearch" placeholder="Cari produk atau SKU..."></div>
                            <div class="pos-product-grid">
                                <button v-for="product in activeProducts.filter((p) => Number(p.stock) > 0).filter((p) => !productSearch || `${p.name} ${p.sku}`.toLowerCase().includes(productSearch.toLowerCase()))" :key="product.id" class="pos-product" @click="addToCart(product)">
                                    <div class="pos-product-art"><img :src="productImage(product)" :alt="'Foto ' + product.name" loading="lazy" decoding="async"></div>
                                    <strong>{{ product.name }}</strong>
                                    <span>{{ product.sku }}</span>
                                    <div class="pos-product-bottom"><b>{{ formatCurrency(product.price) }}</b><small>Stok {{ product.stock }}</small></div>
                                </button>
                                <div v-if="!activeProducts.some((p) => Number(p.stock) > 0)" class="empty-state full-width"><span>▦</span><strong>Belum ada produk tersedia</strong><p>Periksa persediaan produk sebelum melakukan transaksi.</p></div>
                            </div>
                        </section>

                        <section class="panel cart-panel">
                            <div class="panel-heading"><div><h3>Keranjang belanja</h3><p>{{ cartQuantity }} item dipilih</p></div><button v-if="cart.length" class="table-link" @click="clearCart">Kosongkan</button></div>
                            <div v-if="cart.length" class="cart-items">
                                <div v-for="item in cart" :key="item.id" class="cart-item">
                                    <img class="cart-item-photo" :src="item.image" :alt="'Foto ' + item.name" loading="lazy" decoding="async"><div class="cart-item-info"><strong>{{ item.name }}</strong><span>{{ formatCurrency(item.price) }}</span></div>
                                    <div class="quantity-control"><button @click="changeCartQuantity(item, -1)">−</button><strong>{{ item.quantity }}</strong><button @click="changeCartQuantity(item, 1)">＋</button></div>
                                    <strong class="cart-line-total">{{ formatCurrency(item.price * item.quantity) }}</strong>
                                    <button class="remove-item" aria-label="Hapus item" @click="removeFromCart(item.id)">×</button>
                                </div>
                            </div>
                            <div v-else class="cart-empty"><div>＋</div><strong>Keranjang masih kosong</strong><p>Pilih produk di sebelah kiri untuk memulai transaksi.</p></div>
                            <div class="cart-summary">
                                <div><span>Total item</span><strong>{{ cartQuantity }}</strong></div>
                                <div class="grand-total"><span>Total pembayaran</span><strong>{{ formatCurrency(cartTotal) }}</strong></div>
                                <label class="field-label" for="amount-paid">Uang diterima</label>
                                <input id="amount-paid" v-model="amountPaid" class="field-input" type="number" min="0" step="1" placeholder="Masukkan jumlah pembayaran">
                                <div class="quick-cash"><button v-for="amount in [10000, 20000, 50000, 100000]" :key="amount" @click="setExactCash(Math.max(amount, cartTotal))">{{ formatCurrency(Math.max(amount, cartTotal)) }}</button></div>
                                <div class="change-row"><span>Kembalian</span><strong>{{ formatCurrency(changeAmount) }}</strong></div>
                                <button class="checkout-button" :disabled="!canCheckout" @click="checkout">{{ loading ? 'Memproses...' : 'Proses transaksi' }} <span>→</span></button>
                                <p class="checkout-note">Total akhir dan validasi stok dihitung kembali oleh server.</p>
                            </div>
                        </section>
                    </div>
                </div>

                <div v-else-if="activePage === 'transactions'" class="page-stack">
                    <div class="toolbar"><div class="search-box"><span>⌕</span><input v-model="transactionSearch" placeholder="Cari nomor transaksi atau nama kasir..."></div><button class="secondary-button" @click="loadTransactions">↻ Perbarui data</button></div>
                    <section class="panel">
                        <div class="panel-heading"><div><h3>Semua transaksi</h3><p>{{ filteredTransactions.length }} transaksi ditemukan</p></div><span class="panel-tag">TRANSACTION LOG</span></div>
                        <div v-if="filteredTransactions.length" class="table-wrap">
                            <table>
                                <thead><tr><th>Nomor transaksi</th><th>Kasir</th><th>Tanggal</th><th>Item</th><th>Total</th><th>Status</th><th></th></tr></thead>
                                <tbody>
                                    <tr v-for="transaction in filteredTransactions" :key="transaction.id">
                                        <td class="primary-cell">{{ transaction.transaction_number }}</td>
                                        <td>{{ transaction.user?.name || '-' }}</td>
                                        <td>{{ formatDate(transaction.created_at) }}</td>
                                        <td>{{ (transaction.details || []).reduce((sum, item) => sum + Number(item.quantity || 0), 0) }} unit</td>
                                        <td class="money-cell">{{ formatCurrency(transaction.total_amount) }}</td>
                                        <td><span class="status-pill success">{{ transaction.status || 'completed' }}</span></td>
                                        <td><button class="table-link" @click="openTransactionDetail(transaction)">Lihat detail →</button></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div v-else class="empty-state"><span>◷</span><strong>Transaksi belum tersedia</strong><p>Transaksi yang sudah diproses akan tercatat pada halaman ini.</p></div>
                    </section>
                </div>

                <div v-else-if="activePage === 'stock'" class="page-stack">
                    <section class="feature-banner">
                        <div class="feature-banner-icon">✦</div>
                        <div><span>FITUR UNGGULAN</span><h2>Smart Stock Alert & Restock Recommendation</h2><p>Sistem menandai stok yang mencapai batas minimum dan menghitung saran pengisian ulang menuju target dua kali stok minimum.</p></div>
                    </section>
                    <div class="stat-grid stock-stats">
                        <article class="stat-card"><div class="stat-top"><span class="stat-icon red">!</span><span class="stat-trend">KRITIS</span></div><p>Produk stok habis</p><strong>{{ outOfStockCount }}</strong><small>Produk aktif tanpa persediaan</small></article>
                        <article class="stat-card"><div class="stat-top"><span class="stat-icon amber">⌁</span><span class="stat-trend">PERINGATAN</span></div><p>Di bawah batas minimum</p><strong>{{ lowStockProducts.length }}</strong><small>Termasuk produk stok habis</small></article>
                        <article class="stat-card"><div class="stat-top"><span class="stat-icon green">＋</span><span class="stat-trend">REKOMENDASI</span></div><p>Total saran restock</p><strong>{{ lowStockProducts.reduce((sum, p) => sum + restockRecommendation(p), 0) }}</strong><small>Unit untuk mencapai target persediaan</small></article>
                    </div>
                    <section class="panel">
                        <div class="panel-heading"><div><h3>Rekomendasi pengisian ulang</h3><p>Target rekomendasi: 2 × stok minimum setiap produk</p></div><span class="panel-tag">SMART ALERT</span></div>
                        <div v-if="lowStockProducts.length" class="table-wrap">
                            <table><thead><tr><th>Produk</th><th>Stok saat ini</th><th>Stok minimum</th><th>Target stok</th><th>Saran restock</th><th>Prioritas</th><th>Aksi</th></tr></thead>
                                <tbody><tr v-for="product in lowStockProducts" :key="product.id">
                                    <td class="primary-cell">{{ product.name }}<small class="muted-block">{{ product.sku }}</small></td>
                                    <td><strong :class="{ 'text-danger': Number(product.stock) === 0 }">{{ product.stock }}</strong></td>
                                    <td>{{ product.minimum_stock }}</td><td>{{ Number(product.minimum_stock) * 2 }}</td>
                                    <td><span class="stock-badge low">＋ {{ restockRecommendation(product) }} unit</span></td>
                                    <td><span class="status-pill" :class="Number(product.stock) === 0 ? 'danger' : 'warning'">{{ Number(product.stock) === 0 ? 'Habis' : 'Perlu restock' }}</span></td>
                                    <td><button class="small-action" @click="openStockModal(product)">Sesuaikan stok</button></td>
                                </tr></tbody>
                            </table>
                        </div>
                        <div v-else class="empty-state"><span>✓</span><strong>Semua stok dalam batas aman</strong><p>Tidak ada rekomendasi restock saat ini.</p></div>
                    </section>
                    <section class="panel">
                        <div class="panel-heading"><div><h3>Riwayat mutasi stok</h3><p>Catatan stok awal, penjualan, restock, dan penyesuaian</p></div><select v-model="movementFilter" class="select-filter"><option value="all">Semua mutasi</option><option value="initial">Stok awal</option><option value="sale">Penjualan</option><option value="restock">Restock</option><option value="adjustment">Penyesuaian</option></select></div>
                        <div v-if="filteredMovements.length" class="table-wrap">
                            <table><thead><tr><th>Produk</th><th>Jenis mutasi</th><th>Jumlah</th><th>Stok sebelum</th><th>Stok sesudah</th><th>Pengguna</th><th>Waktu</th></tr></thead>
                                <tbody><tr v-for="movement in filteredMovements" :key="movement.id">
                                    <td class="primary-cell">{{ movement.product?.name || `Produk #${movement.product_id}` }}</td>
                                    <td>{{ movementLabel(movement.movement_type) }}</td><td>{{ movement.quantity }}</td><td>{{ movement.stock_before }}</td><td><strong>{{ movement.stock_after }}</strong></td><td>{{ movement.user?.name || '-' }}</td><td>{{ formatDate(movement.created_at) }}</td>
                                </tr></tbody>
                            </table>
                        </div>
                        <div v-else class="empty-state"><span>⇄</span><strong>Belum ada riwayat mutasi</strong><p>Mutasi stok akan tercatat otomatis saat terjadi penjualan atau penyesuaian.</p></div>
                    </section>
                </div>

                <div v-else-if="activePage === 'reports'" class="page-stack">
                    <div class="report-summary">
                        <article class="report-highlight"><span>OMZET BULAN INI</span><strong>{{ formatCurrency(monthRevenue) }}</strong><small>{{ monthTransactions.length }} transaksi berhasil</small></article>
                        <article class="stat-card"><p>Rata-rata transaksi</p><strong>{{ formatCurrency(averageTransaction) }}</strong><small>Rata-rata nilai transaksi bulan ini</small></article>
                        <article class="stat-card"><p>Produk terjual</p><strong>{{ monthTransactions.reduce((sum, tx) => sum + (tx.details || []).reduce((n, item) => n + Number(item.quantity || 0), 0), 0) }}</strong><small>Total unit pada transaksi bulan ini</small></article>
                    </div>
                    <section class="panel">
                        <div class="panel-heading"><div><h3>Produk terlaris</h3><p>Diurutkan berdasarkan jumlah unit pada riwayat transaksi yang tersedia</p></div><span class="panel-tag">TOP PRODUCTS</span></div>
                        <div v-if="topProducts.length" class="top-product-list">
                            <div v-for="(product, index) in topProducts" :key="product.name" class="top-product-row">
                                <span class="rank-number">{{ String(index + 1).padStart(2, '0') }}</span><div class="top-product-info"><strong>{{ product.name }}</strong><span>{{ product.quantity }} unit terjual</span></div><strong>{{ formatCurrency(product.revenue) }}</strong>
                            </div>
                        </div>
                        <div v-else class="empty-state"><span>▥</span><strong>Belum ada data penjualan</strong><p>Laporan produk akan terbentuk setelah transaksi tersimpan.</p></div>
                    </section>
                    <section class="panel">
                        <div class="panel-heading"><div><h3>Catatan laporan</h3><p>Ruang lingkup data yang ditampilkan</p></div></div>
                        <p class="report-note">Laporan ini dihitung dari data transaksi yang dikembalikan oleh API. Admin melihat seluruh transaksi, sedangkan akun Cashier hanya melihat transaksi miliknya. Nilai transaksi dihitung oleh backend Laravel berdasarkan harga produk pada database.</p>
                    </section>
                </div>
            </section>
        </main>

        <div v-if="toast.message" class="toast" :class="toast.type"><span>{{ toast.type === 'error' ? '!' : '✓' }}</span>{{ toast.message }}</div>

        <div v-if="showProductModal" class="modal-backdrop" @click.self="closeAllModals">
            <section class="modal-card">
                <div class="modal-heading"><div><span class="eyebrow">KATALOG PRODUK</span><h2>{{ productForm.id ? 'Edit produk' : 'Tambah produk baru' }}</h2></div><button class="icon-button" @click="showProductModal = false">×</button></div>
                <form class="modal-form" @submit.prevent="saveProduct">
                    <div class="form-grid">
                        <label class="form-field span-2">Nama produk<input v-model="productForm.name" required maxlength="150" placeholder="Contoh: Buku Tulis"></label>
                        <label class="form-field">SKU<input v-model="productForm.sku" required maxlength="50" placeholder="ATK001"></label>
                        <label class="form-field">Barcode (opsional)<input v-model="productForm.barcode" maxlength="100" placeholder="Nomor barcode"></label>
                        <label class="form-field">Kategori<select v-model="productForm.category_id" required><option value="" disabled>Pilih kategori</option><option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option></select></label>
                        <label class="form-field">Harga (Rp)<input v-model.number="productForm.price" type="number" min="0" step="0.01" required></label>
                        <label v-if="!productForm.id" class="form-field">Stok awal<input v-model.number="productForm.stock" type="number" min="0" step="1" required></label>
                        <label class="form-field">Batas stok minimum<input v-model.number="productForm.minimum_stock" type="number" min="0" step="1" required></label>
                        <label class="form-field span-2">Deskripsi<textarea v-model="productForm.description" rows="3" placeholder="Deskripsi singkat produk"></textarea></label>
                        <label class="checkbox-field span-2"><input v-model="productForm.is_active" type="checkbox"> Produk aktif dan dapat dijual</label>
                    </div>
                    <p v-if="productForm.id" class="form-hint">Stok tidak diubah melalui form produk. Gunakan menu penyesuaian stok agar setiap perubahan tercatat pada riwayat mutasi.</p>
                    <div class="modal-actions"><button type="button" class="secondary-button" @click="showProductModal = false">Batal</button><button type="submit" class="primary-button" :disabled="loading">{{ loading ? 'Menyimpan...' : 'Simpan produk' }}</button></div>
                </form>
            </section>
        </div>

        <div v-if="showCategoryModal" class="modal-backdrop" @click.self="showCategoryModal = false">
            <section class="modal-card modal-narrow">
                <div class="modal-heading"><div><span class="eyebrow">KATEGORI</span><h2>{{ categoryForm.id ? 'Edit kategori' : 'Tambah kategori' }}</h2></div><button class="icon-button" @click="showCategoryModal = false">×</button></div>
                <form class="modal-form" @submit.prevent="saveCategory">
                    <label class="form-field">Nama kategori<input v-model="categoryForm.name" required maxlength="100" placeholder="Contoh: Alat Tulis"></label>
                    <label class="form-field">Deskripsi<textarea v-model="categoryForm.description" rows="3" placeholder="Keterangan kategori"></textarea></label>
                    <div class="modal-actions"><button type="button" class="secondary-button" @click="showCategoryModal = false">Batal</button><button type="submit" class="primary-button" :disabled="loading">{{ loading ? 'Menyimpan...' : 'Simpan kategori' }}</button></div>
                </form>
            </section>
        </div>

        <div v-if="showStockModal" class="modal-backdrop" @click.self="showStockModal = false">
            <section class="modal-card modal-narrow">
                <div class="modal-heading"><div><span class="eyebrow">INVENTARIS</span><h2>Penyesuaian stok</h2></div><button class="icon-button" @click="showStockModal = false">×</button></div>
                <form class="modal-form" @submit.prevent="saveStockAdjustment">
                    <div class="stock-product-summary"><strong>{{ stockForm.product?.name }}</strong><span>Stok saat ini: {{ stockForm.product?.stock }} unit</span></div>
                    <label class="form-field">Stok baru<input v-model.number="stockForm.stock" type="number" min="0" step="1" required></label>
                    <label class="form-field">Catatan penyesuaian<textarea v-model="stockForm.notes" rows="3" maxlength="1000" required placeholder="Contoh: Penambahan stok dari pemasok"></textarea></label>
                    <p class="form-hint">Perubahan stok akan disimpan dan dicatat sebagai mutasi oleh sistem.</p>
                    <div class="modal-actions"><button type="button" class="secondary-button" @click="showStockModal = false">Batal</button><button type="submit" class="primary-button" :disabled="loading">{{ loading ? 'Menyimpan...' : 'Simpan perubahan' }}</button></div>
                </form>
            </section>
        </div>

        <div v-if="showDetailModal && selectedTransaction" class="modal-backdrop" @click.self="showDetailModal = false">
            <section class="modal-card receipt-card">
                <div class="modal-heading"><div><span class="eyebrow">DETAIL PENJUALAN</span><h2>Rincian transaksi</h2></div><button class="icon-button" @click="showDetailModal = false">×</button></div>
                <div class="receipt-meta"><div><span>Nomor transaksi</span><strong>{{ selectedTransaction.transaction_number }}</strong></div><div><span>Tanggal</span><strong>{{ formatDate(selectedTransaction.created_at) }}</strong></div><div><span>Kasir</span><strong>{{ selectedTransaction.user?.name || '-' }}</strong></div></div>
                <div class="table-wrap receipt-table"><table><thead><tr><th>Produk</th><th>Qty</th><th>Harga</th><th>Subtotal</th></tr></thead><tbody><tr v-for="detail in selectedTransaction.details || []" :key="detail.id"><td>{{ detail.product?.name || `Produk #${detail.product_id}` }}</td><td>{{ detail.quantity }}</td><td>{{ formatCurrency(detail.unit_price) }}</td><td>{{ formatCurrency(detail.line_total) }}</td></tr></tbody></table></div>
                <div class="receipt-totals"><div><span>Subtotal</span><strong>{{ formatCurrency(selectedTransaction.subtotal) }}</strong></div><div><span>Diskon</span><strong>{{ formatCurrency(selectedTransaction.discount_amount) }}</strong></div><div class="receipt-grand"><span>Total</span><strong>{{ formatCurrency(selectedTransaction.total_amount) }}</strong></div><div><span>Dibayar</span><strong>{{ formatCurrency(selectedTransaction.amount_paid) }}</strong></div><div><span>Kembalian</span><strong>{{ formatCurrency(selectedTransaction.change_amount) }}</strong></div></div>
                <div class="modal-actions"><button class="secondary-button" @click="showDetailModal = false">Tutup</button><button class="primary-button" @click="printReceipt">Cetak</button></div>
            </section>
        </div>

        <div v-if="showReceiptModal && lastReceipt" class="modal-backdrop" @click.self="showReceiptModal = false">
            <section class="modal-card receipt-card success-receipt">
                <div class="receipt-success-mark">✓</div><div class="receipt-success-copy"><span>TRANSAKSI BERHASIL</span><h2>Pembayaran tersimpan</h2><p>Stok dan riwayat transaksi telah diperbarui oleh server.</p></div>
                <div class="receipt-meta"><div><span>Nomor transaksi</span><strong>{{ lastReceipt.transaction_number }}</strong></div><div><span>Waktu</span><strong>{{ formatDate(lastReceipt.created_at) }}</strong></div></div>
                <div class="receipt-totals"><div class="receipt-grand"><span>Total pembayaran</span><strong>{{ formatCurrency(lastReceipt.total_amount) }}</strong></div><div><span>Uang diterima</span><strong>{{ formatCurrency(lastReceipt.amount_paid) }}</strong></div><div><span>Kembalian</span><strong>{{ formatCurrency(lastReceipt.change_amount) }}</strong></div></div>
                <div class="modal-actions"><button class="secondary-button" @click="showReceiptModal = false">Selesai</button><button class="primary-button" @click="printReceipt">Cetak struk</button></div>
            </section>
        </div>
    </div>
</template>
