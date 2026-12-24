import { api } from './api';
import { ApiResponse, Order, PaginatedData } from '../types/api';

export interface CreateOrderPayload {
  book_id: number;
  quantity: number;
  payment_method?: 'COD' | 'BANK_TRANSFER' | 'WALLET';
  note?: string | null;
}

export const orderService = {
  async getOrders(page = 1, perPage = 30): Promise<ApiResponse<PaginatedData<Order>>> {
    const res = await api.get<ApiResponse<PaginatedData<Order>>>('/orders', {
      params: { page, per_page: perPage },
    });
    return res.data;
  },

  async getOrderDetail(id: number): Promise<ApiResponse<Order>> {
    const res = await api.get<ApiResponse<Order>>(`/orders/${id}`);
    return res.data;
  },

  async createOrder(payload: CreateOrderPayload): Promise<ApiResponse<Order>> {
    const res = await api.post<ApiResponse<Order>>('/orders', payload);
    return res.data;
  },

  async cancelOrder(id: number): Promise<ApiResponse<Order>> {
    const res = await api.post<ApiResponse<Order>>(`/orders/${id}/cancel`);
    return res.data;
  },
};
