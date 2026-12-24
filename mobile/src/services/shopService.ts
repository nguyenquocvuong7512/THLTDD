import { api } from './api';
import { ApiResponse, Book, PaginatedData, Shop } from '../types/api';

export const shopService = {
  async getShops(q?: string, page = 1, perPage = 10): Promise<ApiResponse<PaginatedData<Shop>>> {
    const res = await api.get<ApiResponse<PaginatedData<Shop>>>('/shops', {
      params: { q, page, per_page: perPage },
    });
    return res.data;
  },

  async getShopDetail(id: number): Promise<ApiResponse<Shop>> {
    const res = await api.get<ApiResponse<Shop>>(`/shops/${id}`);
    return res.data;
  },

  async getShopBooks(
    id: number,
    page = 1,
    perPage = 20
  ): Promise<ApiResponse<PaginatedData<Book>>> {
    const res = await api.get<ApiResponse<PaginatedData<Book>>>(`/shops/${id}/books`, {
      params: { page, per_page: perPage },
    });
    return res.data;
  },
};
