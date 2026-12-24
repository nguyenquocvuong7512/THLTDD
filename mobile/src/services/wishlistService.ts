import { api } from './api';
import { ApiResponse, WishlistItem } from '../types/api';

export const wishlistService = {
  async getWishlists(): Promise<ApiResponse<WishlistItem[]>> {
    const res = await api.get<ApiResponse<WishlistItem[]>>('/wishlists');
    return res.data;
  },

  async addToWishlist(bookId: number): Promise<ApiResponse<WishlistItem>> {
    const res = await api.post<ApiResponse<WishlistItem>>('/wishlists', { book_id: bookId });
    return res.data;
  },

  async removeFromWishlist(idOrBookId: number): Promise<ApiResponse<null>> {
    const res = await api.delete<ApiResponse<null>>(`/wishlists/${idOrBookId}`);
    return res.data;
  },

  async checkWishlist(bookId: number): Promise<ApiResponse<{ book_id: number; is_wishlisted: boolean }>> {
    const res = await api.get<ApiResponse<{ book_id: number; is_wishlisted: boolean }>>(`/wishlists/check/${bookId}`);
    return res.data;
  },
};
