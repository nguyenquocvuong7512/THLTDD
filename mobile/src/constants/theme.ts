import { Platform } from 'react-native';

export const COLORS = {
  // Nền & Bề mặt (Tông kem, trắng giấy Nhật Bản)
  background: '#FFF7F2',
  surface: '#FFFFFF',
  surfaceSoft: '#FFFDFB',
  surfaceWarm: '#FFF2EB',

  // Màu thương hiệu (Hồng Sakura & Xanh Indigo)
  primary: '#E98A70',
  primaryHover: '#D97458',
  primarySoft: '#F9DCD8',
  primaryLight: '#FDECE8',

  indigo: '#303C5B',
  indigoMuted: '#56607A',
  indigoLight: '#8D95AA',

  // Viền
  border: '#F3E5DC',
  borderLight: '#F8EFE9',
  borderStrong: '#EADDD7',

  // Trạng thái
  successText: '#2F5D46',
  successBg: '#EAF2EE',
  successBorder: '#A6C5B3',

  purpleText: '#5B459E',
  purpleBg: '#F5F3FF',
  purpleBorder: '#D8CCF2',

  warningText: '#B45309',
  warningBg: '#FFF7F2',
  warningBorder: '#F2CC8F',

  errorText: '#B83B2A',
  errorBg: '#FDECE8',
  errorBorder: '#F9DCD8',

  white: '#FFFFFF',
  black: '#1A202C',
};

export const SPACING = {
  xs: 4,
  sm: 8,
  md: 12,
  lg: 16,
  xl: 20,
  xxl: 24,
  xxxl: 32,
};

export const RADIUS = {
  sm: 8,
  md: 12,
  lg: 16,
  xl: 20,
  xxl: 24,
  full: 9999,
};

export const SHADOWS = {
  card: Platform.select({
    web: {
      boxShadow: '0 6px 20px -4px rgba(48, 60, 91, 0.06)',
    },
    default: {
      shadowColor: '#303C5B',
      shadowOffset: { width: 0, height: 4 },
      shadowOpacity: 0.06,
      shadowRadius: 12,
      elevation: 3,
    },
  }),
  soft: Platform.select({
    web: {
      boxShadow: '0 2px 10px -2px rgba(48, 60, 91, 0.05)',
    },
    default: {
      shadowColor: '#303C5B',
      shadowOffset: { width: 0, height: 2 },
      shadowOpacity: 0.05,
      shadowRadius: 6,
      elevation: 2,
    },
  }),
  sm: Platform.select({
    web: {
      boxShadow: '0 2px 10px -2px rgba(48, 60, 91, 0.05)',
    },
    default: {
      shadowColor: '#303C5B',
      shadowOffset: { width: 0, height: 2 },
      shadowOpacity: 0.05,
      shadowRadius: 6,
      elevation: 2,
    },
  }),
  md: Platform.select({
    web: {
      boxShadow: '0 6px 20px -4px rgba(48, 60, 91, 0.08)',
    },
    default: {
      shadowColor: '#303C5B',
      shadowOffset: { width: 0, height: 4 },
      shadowOpacity: 0.08,
      shadowRadius: 12,
      elevation: 4,
    },
  }),
};
