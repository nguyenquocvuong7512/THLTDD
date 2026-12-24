import { api } from './api';
import { ApiResponse, Book, Category, PaginatedData } from '../types/api';

export const categoryService = {
  async getCategories(q?: string): Promise<ApiResponse<Category[]>> {
    const res = await api.get<ApiResponse<Category[]>>('/categories', {
      params: q ? { q } : undefined,
    });
    return res.data;
  },

  async getCategoryBooks(categoryId: number, page = 1, perPage = 10): Promise<ApiResponse<PaginatedData<Book>>> {
    const res = await api.get<ApiResponse<PaginatedData<Book>>>(`/categories/${categoryId}/books`, {
      params: { page, per_page: perPage },
    });
    return res.data;
  },
};
