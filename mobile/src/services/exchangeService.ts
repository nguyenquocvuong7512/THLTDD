import { api } from './api';
import { ApiResponse, Exchange, PaginatedData } from '../types/api';

export interface CreateExchangePayload {
  offered_book_id: number;
  requested_book_id: number;
  cash_difference?: number;
  note?: string | null;
}

export const exchangeService = {
  async getExchanges(page = 1, perPage = 30): Promise<ApiResponse<PaginatedData<Exchange>>> {
    const res = await api.get<ApiResponse<PaginatedData<Exchange>>>('/exchanges', {
      params: { page, per_page: perPage },
    });
    return res.data;
  },

  async getExchangeDetail(id: number): Promise<ApiResponse<Exchange>> {
    const res = await api.get<ApiResponse<Exchange>>(`/exchanges/${id}`);
    return res.data;
  },

  async createExchange(payload: CreateExchangePayload): Promise<ApiResponse<Exchange>> {
    const res = await api.post<ApiResponse<Exchange>>('/exchanges', payload);
    return res.data;
  },

  async acceptExchange(id: number): Promise<ApiResponse<Exchange>> {
    const res = await api.post<ApiResponse<Exchange>>(`/exchanges/${id}/accept`);
    return res.data;
  },

  async rejectExchange(id: number): Promise<ApiResponse<Exchange>> {
    const res = await api.post<ApiResponse<Exchange>>(`/exchanges/${id}/reject`);
    return res.data;
  },

  async cancelExchange(id: number): Promise<ApiResponse<Exchange>> {
    const res = await api.post<ApiResponse<Exchange>>(`/exchanges/${id}/cancel`);
    return res.data;
  },

  async completeExchange(id: number): Promise<ApiResponse<Exchange>> {
    const res = await api.post<ApiResponse<Exchange>>(`/exchanges/${id}/complete`);
    return res.data;
  },
};
