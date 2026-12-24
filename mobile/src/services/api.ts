import axios, { AxiosError } from 'axios';
import { API_BASE_URL } from '../constants/config';
import { tokenStorage } from '../utils/storage';

let onUnauthorizedCallback: (() => void) | null = null;

export const setUnauthorizedHandler = (handler: () => void) => {
  onUnauthorizedCallback = handler;
};

export const api = axios.create({
  baseURL: API_BASE_URL,
  timeout: 15000,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
});

api.interceptors.request.use(
  async (config) => {
    const token = await tokenStorage.getToken();
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
  },
  (error) => Promise.reject(error)
);

api.interceptors.response.use(
  (response) => response,
  async (error: AxiosError<{ message?: string }>) => {
    const status = error.response?.status;

    if (status === 401) {
      await tokenStorage.removeToken();
      if (onUnauthorizedCallback) {
        onUnauthorizedCallback();
      }
    }

    return Promise.reject(error);
  }
);

export const extractErrorMessage = (error: unknown, fallback = 'Đã xảy ra lỗi, vui lòng thử lại'): string => {
  if (axios.isAxiosError(error)) {
    if (!error.response) {
      return 'Không thể kết nối tới máy chủ. Vui lòng kiểm tra mạng hoặc Laravel API.';
    }
    const status = error.response.status;
    const msg = (error.response.data as { message?: string } | undefined)?.message;
    if (msg) return msg;
    if (status === 401) return 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.';
    if (status === 403) return 'Bạn không có quyền thực hiện thao tác này.';
    if (status === 404) return 'Không tìm thấy dữ liệu yêu cầu.';
    if (status >= 500) return 'Máy chủ đang gặp sự cố. Vui lòng thử lại sau.';
  }
  return fallback;
};
