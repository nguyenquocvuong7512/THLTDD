import { api } from './api';
import { ApiResponse, AuthPayload, User } from '../types/api';

export interface LoginParams {
  email: string;
  password: string;
}

export interface RegisterParams {
  full_name: string;
  email: string;
  password: string;
  password_confirmation: string;
  phone?: string;
}

export interface UpdateProfileParams {
  full_name?: string;
  phone?: string | null;
}

export interface ChangePasswordParams {
  current_password: string;
  new_password: string;
  new_password_confirmation: string;
}

export const authService = {
  async login(params: LoginParams): Promise<ApiResponse<AuthPayload>> {
    const res = await api.post<ApiResponse<AuthPayload>>('/auth/login', params);
    return res.data;
  },

  async register(params: RegisterParams): Promise<ApiResponse<AuthPayload>> {
    const res = await api.post<ApiResponse<AuthPayload>>('/auth/register', params);
    return res.data;
  },

  async logout(): Promise<ApiResponse<null>> {
    const res = await api.post<ApiResponse<null>>('/auth/logout');
    return res.data;
  },

  async me(): Promise<ApiResponse<User>> {
    const res = await api.get<ApiResponse<User>>('/auth/me');
    return res.data;
  },

  async updateProfile(params: UpdateProfileParams): Promise<ApiResponse<User>> {
    const res = await api.put<ApiResponse<User>>('/auth/profile', params);
    return res.data;
  },

  async changePassword(params: ChangePasswordParams): Promise<ApiResponse<null>> {
    const res = await api.put<ApiResponse<null>>('/auth/change-password', params);
    return res.data;
  },
};
