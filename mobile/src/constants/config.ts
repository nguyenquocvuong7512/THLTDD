import { Platform } from 'react-native';

/**
 * Cấu hình Base URL theo môi trường chạy:
 * - Expo Web (cùng laptop với Laravel): http://127.0.0.1:8000/api
 * - Android Emulator: http://10.0.2.2:8000/api
 * - Thiết bị thật: cấu hình EXPO_PUBLIC_API_URL=http://192.168.x.x:8000/api
 */
const getDefaultBaseUrl = (): string => {
  if (process.env.EXPO_PUBLIC_API_URL) {
    return process.env.EXPO_PUBLIC_API_URL.replace(/\/+$/, '');
  }

  if (Platform.OS === 'android') {
    return 'http://10.0.2.2:8000/api';
  }

  return 'http://127.0.0.1:8000/api';
};

export const API_BASE_URL = getDefaultBaseUrl();
export const SERVER_ORIGIN = API_BASE_URL.replace(/\/api$/, '');

export const FALLBACK_BOOK_COVER =
  'https://images.unsplash.com/photo-1544947950-fa07a98d237f?auto=format&fit=crop&w=400&q=80';

export const resolveImageUrl = (url?: string | null): string => {
  if (!url) return FALLBACK_BOOK_COVER;
  if (url.startsWith('http://') || url.startsWith('https://')) {
    return url;
  }
  const normalized = url.startsWith('/') ? url : `/${url}`;
  return `${SERVER_ORIGIN}${normalized}`;
};
