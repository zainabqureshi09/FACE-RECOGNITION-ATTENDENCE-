import axios from 'axios';

const phpApi = axios.create({
  baseURL: process.env.NEXT_PUBLIC_PHP_API_URL || 'http://localhost:8000',
});

const pyApi = axios.create({
  baseURL: process.env.NEXT_PUBLIC_PY_API_URL || 'http://localhost:8001',
});

phpApi.interceptors.request.use((config) => {
  if (typeof window !== 'undefined') {
    const token = localStorage.getItem('token');
    if (token) {
      config.headers = config.headers || {};
      config.headers['Authorization'] = `Bearer ${token}`;
    }
  }
  return config;
});

export { phpApi, pyApi };
