<script setup>
import { ref } from 'vue';
import axios from 'axios';

const emit = defineEmits(['authenticated']);

const email = ref('');
const password = ref('');
const passwordVisible = ref(false);
const loading = ref(false);
const errorMessage = ref('');

async function login() {
    errorMessage.value = '';
    loading.value = true;

    try {
        const response = await axios.post('/api/login', {
            email: email.value.trim(),
            password: password.value,
        });

        const result = response.data.data ?? response.data;

        const token = response.data.token ?? result.token;
        const user = response.data.user ?? result.user;

        if (!token || !user) {
            throw new Error('Respons login tidak lengkap.');
        }

        emit('authenticated', { token, user });

    } catch (error) {
        errorMessage.value =
            error.response?.data?.message ||
            error.message ||
            'Login gagal. Periksa kembali email dan password.';
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <main class="login-page">

        <section class="brand-side">

            <div class="brand-header">
                <div class="brand-logo">SK</div>

                <div>
                    <h2>SMART KOPERASI</h2>
                    <span>MANAGEMENT SYSTEM</span>
                </div>
            </div>

            <div class="brand-content">
                <span class="brand-eyebrow">
                    SISTEM INFORMASI KOPERASI
                </span>

                <h1>
                    Kelola Koperasi dengan
                    <span>Lebih Mudah.</span>
                </h1>

                <p>
                    Satu platform terintegrasi untuk mengelola
                    produk, persediaan, transaksi, dan aktivitas
                    operasional koperasi.
                </p>

                <div class="feature-list">
                    <div>
                        <span>✓</span>
                        Manajemen produk dan kategori
                    </div>

                    <div>
                        <span>✓</span>
                        Pemantauan persediaan barang
                    </div>

                    <div>
                        <span>✓</span>
                        Pencatatan transaksi penjualan
                    </div>
                </div>

                <div class="login-product-strip" aria-label="Contoh produk koperasi">
                    <img :src="'/images/products/stationery.webp'" alt="Perlengkapan alat tulis" loading="lazy">
                    <img :src="'/images/products/snacks.webp'" alt="Makanan ringan" loading="lazy">
                    <img :src="'/images/products/bottled-drinks.webp'" alt="Minuman kemasan" loading="lazy">
                </div>
            </div>

            <div class="brand-footer">
                SMART KOPERASI © 2026
                <span>Solusi Digital Koperasi</span>
            </div>

            <div class="circle circle-one"></div>
            <div class="circle circle-two"></div>

        </section>

        <section class="form-side">

            <div class="login-card">

                <div class="mobile-logo">
                    <div class="brand-logo">SK</div>
                    <strong>SMART KOPERASI</strong>
                </div>

                <div class="form-heading">
                    <span>SELAMAT DATANG KEMBALI</span>

                    <h1>Masuk ke Akun</h1>

                    <p>
                        Silakan masuk menggunakan akun yang
                        telah terdaftar.
                    </p>
                </div>

                <form @submit.prevent="login">

                    <div class="form-group">
                        <label for="email">Alamat Email</label>

                        <input
                            id="email"
                            v-model="email"
                            type="email"
                            placeholder="nama@email.com"
                            autocomplete="username"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>

                        <div class="password-field">
                            <input
                                id="password"
                                v-model="password"
                                :type="passwordVisible ? 'text' : 'password'"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                required
                            >

                            <button
                                type="button"
                                class="show-password"
                                @click="passwordVisible = !passwordVisible"
                            >
                                {{ passwordVisible ? 'Sembunyikan' : 'Lihat' }}
                            </button>
                        </div>
                    </div>

                    <div v-if="errorMessage" class="error-message">
                        {{ errorMessage }}
                    </div>

                    <button
                        type="submit"
                        class="login-button"
                        :disabled="loading"
                    >
                        {{ loading ? 'Memproses...' : 'Masuk ke Sistem' }}
                        <span v-if="!loading">→</span>
                    </button>

                </form>

                <div class="security-note">
                    <span>🔒</span>
                    Akses sistem dilindungi dengan autentikasi.
                </div>

            </div>

            <footer class="form-footer">
                © 2026 Smart Koperasi. All rights reserved.
            </footer>

        </section>

    </main>
</template>

<style scoped>
.login-page {
    min-height: 100vh;
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: radial-gradient(circle at 80% 15%, #e4efff 0, #f3f7fd 42%, #edf4fd 100%);
    color: #183b63;
}

.brand-side {
    position: relative;
    overflow: hidden;
    min-height: 100vh;
    padding: 48px clamp(35px, 6vw, 90px);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    background: linear-gradient(145deg, #102744 0%, #174a83 55%, #438be0 100%);
    color: white;
}

.brand-header {
    position: relative;
    z-index: 2;
    display: flex;
    align-items: center;
    gap: 13px;
}

.brand-logo {
    width: 48px;
    height: 48px;
    display: grid;
    place-items: center;
    border-radius: 13px;
    background: white;
    color: #2867ad;
    font-size: 19px;
    font-weight: 800;
}

.brand-header h2 {
    margin: 0;
    font-size: 16px;
    letter-spacing: 1.5px;
}

.brand-header span {
    font-size: 9px;
    letter-spacing: 2px;
    color: #c5dcfb;
}

.brand-content {
    position: relative;
    z-index: 2;
    max-width: 530px;
    margin: 60px 0;
}

.brand-eyebrow,
.form-heading > span {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 2px;
}

.brand-eyebrow {
    color: #b8d5fa;
}

.brand-content h1 {
    margin: 24px 0;
    font-size: clamp(36px, 4.5vw, 59px);
    line-height: 1.12;
    letter-spacing: -2px;
}

.brand-content h1 span {
    display: block;
    color: #c6ddff;
}

.brand-content > p {
    max-width: 440px;
    color: #d8e7fb;
    font-size: 15px;
    line-height: 1.9;
}

.feature-list {
    display: grid;
    gap: 17px;
    margin-top: 38px;
    font-size: 13px;
    color: #e5efff;
}

.feature-list div {
    display: flex;
    align-items: center;
    gap: 12px;
}

.feature-list span {
    width: 23px;
    height: 23px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    background: #ffffff24;
    color: #d4e6ff;
}

.brand-footer {
    position: relative;
    z-index: 2;
    display: flex;
    justify-content: space-between;
    gap: 15px;
    font-size: 10px;
    letter-spacing: 1px;
    color: #c1d8f7;
}

.circle {
    position: absolute;
    border: 1px solid #ffffff18;
    border-radius: 50%;
}

.circle-one {
    width: 440px;
    height: 440px;
    right: -180px;
    top: 12%;
}

.circle-two {
    width: 300px;
    height: 300px;
    right: -100px;
    top: 24%;
}

.form-side {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 50px 35px 25px;
}

.login-card {
    width: 100%;
    max-width: 410px;
}

.form-heading {
    margin-bottom: 36px;
}

.form-heading > span {
    color: #2867ad;
}

.form-heading h1 {
    margin: 15px 0 9px;
    font-size: 34px;
    letter-spacing: -1px;
    color: #183b63;
}

.form-heading p {
    margin: 0;
    color: #8295ad;
    font-size: 14px;
    line-height: 1.7;
}

.form-group {
    margin-bottom: 23px;
}

.form-group label {
    display: block;
    margin-bottom: 10px;
    font-size: 13px;
    font-weight: 700;
    color: #304f78;
}

.form-group input {
    width: 100%;
    height: 51px;
    padding: 0 15px;
    border: 1px solid #dce7f5;
    border-radius: 9px;
    background: white;
    outline: none;
    color: #263f63;
    font-size: 16px;
    transition: border 0.2s, box-shadow 0.2s;
}

.form-group input:focus {
    border-color: #397fd0;
    box-shadow: 0 0 0 4px #397fd01a;
}

.form-group input::placeholder {
    color: #b0bbb4;
}

.password-field {
    position: relative;
}

.password-field input {
    padding-right: 90px;
}

.show-password {
    position: absolute;
    top: 50%;
    right: 14px;
    transform: translateY(-50%);
    color: #2867ad;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
}

.error-message {
    margin-bottom: 18px;
    padding: 12px;
    border-radius: 8px;
    background: #fff0ef;
    color: #b83232;
    font-size: 12px;
    line-height: 1.5;
}

.login-button {
    width: 100%;
    height: 52px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 12px;
    border-radius: 9px;
    background: #2867ad;
    color: white;
    font-size: 16px;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.2s;
}

.login-button:hover {
    background: #1d4d83;
}

.login-button:disabled {
    opacity: 0.65;
    cursor: not-allowed;
}

.security-note {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    margin-top: 30px;
    color: #8295ad;
    font-size: 13px;
}

.form-footer {
    margin-top: 80px;
    color: #8498b2;
    font-size: 12px;
    text-align: center;
}

.mobile-logo {
    display: none;
}

@media (max-width: 850px) {
    .login-page {
        grid-template-columns: 1fr;
    }

    .brand-side {
        display: none;
    }

    .form-side {
        min-height: 100vh;
        padding: 35px 25px;
    }

    .mobile-logo {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 55px;
        color: #2867ad;
        font-size: 13px;
        letter-spacing: 1px;
    }

    .form-footer {
        margin-top: 55px;
    }
}

@media (max-width: 480px) {
    .form-heading h1 {
        font-size: 29px;
    }

    .login-card {
        max-width: 100%;
    }
}
</style>

<style scoped>
/* Blue edition login refinements */
.brand-content h1 { font-size: clamp(40px, 4.8vw, 64px); }
.brand-content > p { font-size: 16px; }
.feature-list { font-size: 15px; }
.form-heading > span { font-size: 12px; }
.form-heading h1 { font-size: 38px; }
.form-heading p { font-size: 15px; }
.form-group label { font-size: 15px; }
.form-group input { height: 56px; font-size: 16px; border-radius: 12px; }
.login-button { height: 56px; font-size: 16px; border-radius: 12px; background: linear-gradient(120deg, #2867ad, #438be0); box-shadow: 0 12px 25px #2867ad28; }
.login-button:hover { background: linear-gradient(120deg, #1d4d83, #2867ad); }
.security-note { font-size: 13px; }
.brand-logo { box-shadow: 0 10px 25px #061c3828; }
@media (max-width: 480px) { .form-heading h1 { font-size: 32px; } .brand-content h1 { font-size: 38px; } }
</style>


<style scoped>
/* Soft blue aesthetic login refresh */
.login-page {
    background: radial-gradient(circle at 82% 12%, #e3efff 0, #edf2ff 34%, #f7f9ff 72%, #eef8ff 100%);
    color: #203858;
}
.brand-side {
    background: linear-gradient(145deg, #172847 0%, #2a4f82 42%, #527bb8 72%, #83b4d9 115%);
    padding: 48px clamp(36px, 6vw, 92px);
}
.brand-side::after {
    content: ""; position: absolute; inset: 0; pointer-events: none;
    background: radial-gradient(circle at 80% 72%, #a9d8ee35, transparent 34%), linear-gradient(115deg, transparent 45%, #dcecff0b 100%);
}
.brand-header, .brand-content, .brand-footer { position: relative; z-index: 2; }
.brand-logo { color: #315c99; background: linear-gradient(145deg, #fff, #e5f1ff); box-shadow: 0 12px 28px #0c1c3838; }
.brand-header h2 { font-size: 18px; letter-spacing: 1.7px; }
.brand-header span { font-size: 11px; color: #d5e6ff; letter-spacing: 2px; }
.brand-eyebrow, .form-heading > span { font-size: 13px; letter-spacing: 2.1px; }
.brand-content h1 { font-size: clamp(43px, 4.6vw, 66px); line-height: 1.12; }
.brand-content h1 span { color: #d2e7ff; }
.brand-content > p { color: #e0edff; font-size: 17px; line-height: 1.85; }
.feature-list { gap: 16px; font-size: 16px; color: #f1f6ff; }
.feature-list span { width: 27px; height: 27px; flex: 0 0 27px; background: linear-gradient(145deg, #8fc9e7aa, #ffffff24); }
.login-product-strip { position: relative; z-index: 2; display: flex; gap: 12px; max-width: 440px; margin-top: 28px; }
.login-product-strip img { width: 30%; height: 82px; object-fit: cover; border: 2px solid #ffffff72; border-radius: 15px; box-shadow: 0 10px 24px #10274830; }
.login-product-strip img:nth-child(2) { transform: translateY(-7px); }
.brand-footer { font-size: 12px; color: #d7e8ff; letter-spacing: .08em; }
.form-side { background: linear-gradient(145deg, #f8fbff 0%, #f1f6ff 55%, #f5f2ff 100%); }
.login-card { max-width: 450px; padding: 34px; border: 1px solid #ffffff; border-radius: 26px; background: #ffffffd9; box-shadow: 0 24px 70px #315b8b18, inset 0 1px #fff; backdrop-filter: blur(16px); }
.form-heading { margin-bottom: 34px; }
.form-heading > span { color: #6687bc; }
.form-heading h1 { color: #203858; font-size: 41px; letter-spacing: -1.5px; }
.form-heading p { color: #7386a4; font-size: 16px; line-height: 1.75; }
.form-group label { color: #3d587e; font-size: 16px; }
.form-group input { height: 58px; padding-inline: 17px; border-color: #dbe6f5; border-radius: 13px; background: #fbfdff; color: #203858; font-size: 17px; }
.form-group input:focus { border-color: #7399d0; box-shadow: 0 0 0 4px #7399d020; }
.form-group input::placeholder { color: #a0aec2; }
.show-password { color: #527bb8; font-size: 14px; }
.login-button { height: 60px; border-radius: 14px; background: linear-gradient(110deg, #365f9d 0%, #5c83c2 52%, #81b6d9 100%); box-shadow: 0 13px 24px #416eaa30; font-size: 17px; }
.login-button:hover { background: linear-gradient(110deg, #284b80, #4f77b6 60%, #6da6d0); }
.security-note { color: #7185a4; font-size: 14px; }
.form-footer { color: #8393ad; font-size: 13px; }
.error-message { font-size: 14px; }
.mobile-logo { font-size: 15px; }
@media (max-height: 760px) and (min-width: 851px) { .login-product-strip { display: none; } .brand-content { margin: 34px 0; } }
@media (max-width: 850px) {
    .form-side { background: radial-gradient(circle at 20% 10%, #e2efff, transparent 42%), linear-gradient(145deg, #f8fbff, #f1f4ff); }
    .login-card { max-width: 500px; padding: 28px; }
    .mobile-logo { color: #365f9d; font-size: 15px; }
    .form-heading h1 { font-size: 36px; }
}
@media (max-width: 480px) { .login-card { padding: 23px 19px; border-radius: 21px; } .form-heading h1 { font-size: 33px; } .form-group label { font-size: 15px; } }
</style>
