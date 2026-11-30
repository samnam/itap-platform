import axios, { AxiosError } from 'axios';

/** Base URL of the iTap API, e.g. https://api-staging.itap.qa/api */
export const API_URL = (import.meta.env.VITE_API_URL as string | undefined) ?? '/api';

const TOKEN_KEY = 'itap.token';

export const tokenStore = {
  get(): string | null {
    try { return localStorage.getItem(TOKEN_KEY); } catch { return null; }
  },
  set(token: string | null) {
    try {
      if (token) localStorage.setItem(TOKEN_KEY, token);
      else localStorage.removeItem(TOKEN_KEY);
    } catch { /* storage unavailable: session-only login */ }
  },
};

export const api = axios.create({
  baseURL: API_URL,
  headers: { Accept: 'application/json' },
});

api.interceptors.request.use((config) => {
  const token = tokenStore.get();
  if (token) config.headers.Authorization = `Bearer ${token}`;
  config.headers['Accept-Language'] = document.documentElement.lang || 'en';
  return config;
});

type Unauthorized = () => void;
let onUnauthorized: Unauthorized = () => {};
export function setUnauthorizedHandler(fn: Unauthorized) { onUnauthorized = fn; }

api.interceptors.response.use(
  (r) => r,
  (error: AxiosError) => {
    if (error.response?.status === 401) onUnauthorized();
    return Promise.reject(error);
  },
);

/** Human-readable message from a Laravel error response. */
export function errorMessage(err: unknown, fallback = 'Something went wrong. Try again.'): string {
  if (axios.isAxiosError(err)) {
    const data = err.response?.data as { message?: string; errors?: Record<string, string[]> } | undefined;
    if (data?.errors) {
      const first = Object.values(data.errors)[0]?.[0];
      if (first) return first;
    }
    if (data?.message) return data.message;
    if (!err.response) return 'Cannot reach the server. Check your connection.';
  }
  return fallback;
}

/** Field errors from a Laravel 422 response. */
export function fieldErrors(err: unknown): Record<string, string> {
  if (axios.isAxiosError(err) && err.response?.status === 422) {
    const errors = (err.response.data as { errors?: Record<string, string[]> }).errors ?? {};
    return Object.fromEntries(Object.entries(errors).map(([k, v]) => [k, v[0]]));
  }
  return {};
}

/** Download a file endpoint (export) with the auth header. */
export async function download(path: string, filename: string, params?: Record<string, unknown>) {
  const res = await api.get(path, { params, responseType: 'blob' });
  const url = URL.createObjectURL(res.data as Blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = filename;
  a.click();
  URL.revokeObjectURL(url);
}

/** Laravel length-aware paginator. */
export interface Paginated<T> {
  data: T[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number | null;
  to: number | null;
}
