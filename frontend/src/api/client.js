import axios from 'axios';

const TOKEN_STORAGE_KEY = 'pmt_token';

export const tokenStorage = {
  get: () => localStorage.getItem(TOKEN_STORAGE_KEY),
  set: (token) => localStorage.setItem(TOKEN_STORAGE_KEY, token),
  clear: () => localStorage.removeItem(TOKEN_STORAGE_KEY),
};

export const apiClient = axios.create({
  baseURL: '/api',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
});

apiClient.interceptors.request.use((config) => {
  const token = tokenStorage.get();
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

export function extractApiError(error, fallback = 'Something went wrong. Please try again.') {
  const response = error?.response;
  if (!response) {
    return {
      status: 0,
      message: 'Unable to reach the API server. Make sure Laravel is running on port 8000.',
      fieldErrors: {},
    };
  }

  return {
    status: response.status,
    message: response.data?.message || fallback,
    fieldErrors: response.data?.errors || {},
  };
}

export const authApi = {
  register: (payload) => apiClient.post('/auth/register', payload).then((r) => r.data.data),
  login: (payload) => apiClient.post('/auth/login', payload).then((r) => r.data.data),
  logout: () => apiClient.post('/auth/logout'),
  me: () => apiClient.get('/auth/me').then((r) => r.data.data),
};

export const postsApi = {
  list: (params) => apiClient.get('/posts', { params }).then((r) => r.data),
  get: (id) => apiClient.get(`/posts/${id}`).then((r) => r.data.data),
  create: (payload) => apiClient.post('/posts', payload).then((r) => r.data.data),
  update: (id, payload) => apiClient.put(`/posts/${id}`, payload).then((r) => r.data.data),
  remove: (id) => apiClient.delete(`/posts/${id}`),
};
