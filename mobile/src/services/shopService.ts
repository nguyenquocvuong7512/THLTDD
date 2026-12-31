import { Platform } from 'react-native';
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

  async getMyShop(): Promise<ApiResponse<Shop | null>> {
    const res = await api.get<ApiResponse<Shop | null>>('/my-shop');
    return res.data;
  },

  async registerShop(payload: {
    shop_name: string;
    pickup_address: string;
    description?: string;
    image?: { uri: string; name?: string; type?: string } | null;
  }): Promise<ApiResponse<Shop>> {
    const formData = new FormData();
    formData.append('shop_name', payload.shop_name);
    formData.append('pickup_address', payload.pickup_address);
    if (payload.description) {
      formData.append('description', payload.description);
    }
    if (payload.image) {
      const name = payload.image.name || `shop_${Date.now()}.jpg`;
      if (Platform.OS === 'web') {
        const response = await fetch(payload.image.uri);
        const blob = await response.blob();
        formData.append('image', blob, name);
      } else {
        formData.append('image', {
          uri: payload.image.uri,
          name,
          type: payload.image.type || 'image/jpeg',
        } as unknown as Blob);
      }
    }

    const res = await api.post<ApiResponse<Shop>>('/shops', formData, {
      headers: {
        'Content-Type': 'multipart/form-data',
      },
    });
    return res.data;
  },
};
