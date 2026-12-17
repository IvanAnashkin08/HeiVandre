const API_BASE = '/api';
const TOKEN_KEY = 'heivandre_token';

export function getToken() {
    return localStorage.getItem(TOKEN_KEY);
}
export function setToken(token) {
    if (token) localStorage.setItem(TOKEN_KEY, token);
    else localStorage.removeItem(TOKEN_KEY);
}

async function request(path, { method = 'GET', body, auth = false, query } = {}) {
    const url = new URL(API_BASE + path, window.location.origin);
    if (query) {
        Object.entries(query).forEach(([k, v]) => {
            if (v !== undefined && v !== null && v !== '') url.searchParams.set(k, v);
        });
    }

    const headers = {};
    if (body !== undefined) headers['Content-Type'] = 'application/json';
    if (auth) {
        const token = getToken();
        if (token) headers['Authorization'] = `Bearer ${token}`;
    }

    const res = await fetch(url, {
        method,
        headers,
        body: body !== undefined ? JSON.stringify(body) : undefined
    });

    let json = null;
    try { json = await res.json(); } catch (_) {}

    if (!res.ok) {
        const err = new Error(json?.message || `Ошибка ${res.status}`);
        err.status = res.status;
        err.errors = json?.errors || null;
        throw err;
    }
    return json && json.data !== undefined ? json.data : json;
}


export const login = (email, password) =>
    request('/login', { method: 'POST', body: { email, password } });
export const register = (payload) =>
    request('/register', { method: 'POST', body: payload });
export const logout = () =>
    request('/logout', { method: 'POST', auth: true }).catch(() => {});
export const getMe = () => request('/me', { auth: true });
export const updateMe = (payload) =>
    request('/me', { method: 'PUT', body: payload, auth: true });


export const fetchProducts = (query = {}) => request('/products', { query });
export const fetchProduct = (id) => request(`/products/${id}`);
export const fetchCategories = () => request('/categories');


export const createOrder = (payload) =>
    request('/orders', { method: 'POST', body: payload, auth: true });
export const fetchOrders = () => request('/orders', { auth: true });
export const fetchOrder = (id) => request(`/orders/${id}`, { auth: true });
export const cancelOrder = (id) =>
    request(`/orders/${id}/cancel`, { method: 'POST', auth: true });


export const adminCreateProduct = (payload) =>
    request('/products', { method: 'POST', body: payload, auth: true });
export const adminUpdateProduct = (id, payload) =>
    request(`/products/${id}`, { method: 'PUT', body: payload, auth: true });
export const adminArchiveProduct = (id) =>
    request(`/products/${id}`, { method: 'DELETE', auth: true });
export const adminUpdateStock = (payload) =>
    request('/stocks', { method: 'PATCH', body: payload, auth: true });
export const adminUpdateOrderStatus = (id, status) =>
    request(`/orders/${id}/status`, { method: 'PATCH', body: { status }, auth: true });
export const adminCreateCategory = (name, slug) =>
    request('/categories', { method: 'POST', body: { name, slug }, auth: true });
export const adminDeleteCategory = (id) =>
    request(`/categories/${id}`, { method: 'DELETE', auth: true });
export const adminFetchUsers = () => request('/users', { auth: true });
export const adminFetchLogs = () => request('/logs', { auth: true });