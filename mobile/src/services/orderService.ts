import { api } from './api';
import { ApiResponse, Order, PaginatedData } from '../types/api';

export interface CreateOrderPayload {
  book_id: number;
  quantity: number;
  payment_method?: 'COD' | 'BANK_TRANSFER' | 'EWALLET';
  voucher_code?: string | null;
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

  async validateVoucher(
    voucher_code: string,
    subtotal_amount: number
  ): Promise<ApiResponse<{ voucher: { code: string; discount_type: string; discount_value: string; min_order_amount: string }; discount_amount: number }>> {
    const res = await api.post('/vouchers/validate', { voucher_code, subtotal_amount });
    return res.data;
  },

  async cancelOrder(id: number): Promise<ApiResponse<Order>> {
    const res = await api.post<ApiResponse<Order>>(`/orders/${id}/cancel`);
    return res.data;
  },

  async updateOrderStatus(
    id: number,
    order_status: 'CONFIRMED' | 'SHIPPING' | 'COMPLETED'
  ): Promise<ApiResponse<Order>> {
    const res = await api.post<ApiResponse<Order>>(`/orders/${id}/status`, { order_status });
    return res.data;
  },
};
