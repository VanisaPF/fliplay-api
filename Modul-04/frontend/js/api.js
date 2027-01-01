// ===== Dipakai semua halaman: konfigurasi, data login, dan request ke API =====

// Base URL hanya diatur di config.js
const API_BASE_URL = window.FLIPPLAY_API_BASE_URL;

const tokenKey = 'flipplay_token';
const roleKey = 'flipplay_role';
const userKey = 'flipplay_user';
const flashKey = 'flipplay_flash';

const $ = (selector) => document.querySelector(selector);
const token = () => localStorage.getItem(tokenKey);
const role = () => localStorage.getItem(roleKey);
const userName = () => localStorage.getItem(userKey);

function clearSession() {
  localStorage.removeItem(tokenKey);
  localStorage.removeItem(roleKey);
  localStorage.removeItem(userKey);
}

// Pindah halaman sambil membawa pesan untuk ditampilkan di halaman tujuan
function goTo(page, message, isError = false) {
  sessionStorage.setItem(flashKey, JSON.stringify({ message, isError }));
  location.href = page;
}

// 401: token hilang, salah, atau kedaluwarsa
function handleExpiredSession() {
  clearSession();
  goTo('login.html', 'Sesi berakhir. Silakan login kembali.', true);
}

async function apiFetch(endpoint, options = {}) {
  const { auth = true, ...fetchOptions } = options; // auth: false untuk login & register
  const headers = { Accept: 'application/json', ...(fetchOptions.headers || {}) };
  const body = fetchOptions.body;

  if (auth && token()) headers.Authorization = `Bearer ${token()}`;
  if (body && !(body instanceof FormData)) headers['Content-Type'] = 'application/json';

  let response;
  try {
    response = await fetch(`${API_BASE_URL}${endpoint}`, { ...fetchOptions, headers });
  } catch (e) {
    throw new Error('Tidak bisa terhubung ke API. Periksa server backend dan CORS.');
  }

  const payload = await response.json().catch(() => null);

  if (response.status === 401 && auth) {
    handleExpiredSession();
    throw new Error('Sesi berakhir. Silakan login kembali.');
  }

  if (!response.ok) {
    let message = payload?.message || 'Permintaan gagal.';
    if (response.status === 403) message = `403 - ${payload?.message || 'Akses ditolak.'}`;
    const error = new Error(message);
    error.status = response.status;
    error.errors = payload?.errors || {};
    throw error;
  }
  return payload;
}
