import { Platform } from 'react-native';
import { api } from './api';
import { ApiResponse, Book, BookImage, BookReviewsData, PaginatedData } from '../types/api';

export interface BookPayload {
  category_id: number;
  title: string;
  author: string;
  isbn?: string | null;
  publisher?: string | null;
  publish_year?: number | null;
  book_condition: 'NEW' | 'LIKE_NEW' | 'GOOD' | 'FAIR' | string;
  condition_percent?: number;
  listing_type: 'SALE' | 'EXCHANGE' | 'BOTH' | string;
  price?: number;
  stock_quantity?: number;
  description?: string | null;
}

export interface BookQueryParams {
  q?: string;
  category_id?: number;
  listing_type?: 'SALE' | 'EXCHANGE' | 'BOTH' | string;
  book_condition?: string;
  min_price?: number;
  max_price?: number;
  sort?: 'newest' | 'price_asc' | 'price_desc' | 'title_asc' | string;
  page?: number;
  per_page?: number;
}

export const bookService = {
  async getBooks(params?: BookQueryParams): Promise<ApiResponse<PaginatedData<Book>>> {
    const res = await api.get<ApiResponse<PaginatedData<Book>>>('/books', { params });
    return res.data;
  },

  async getBookDetail(id: number): Promise<ApiResponse<Book>> {
    const res = await api.get<ApiResponse<Book>>(`/books/${id}`);
    return res.data;
  },

  async getMyBooks(page = 1, perPage = 10): Promise<ApiResponse<PaginatedData<Book>>> {
    const res = await api.get<ApiResponse<PaginatedData<Book>>>('/my-books', {
      params: { page, per_page: perPage },
    });
    return res.data;
  },

  async createBook(payload: BookPayload): Promise<ApiResponse<Book>> {
    const res = await api.post<ApiResponse<Book>>('/books', payload);
    return res.data;
  },

  async updateBook(id: number, payload: Partial<BookPayload>): Promise<ApiResponse<Book>> {
    const res = await api.put<ApiResponse<Book>>(`/books/${id}`, payload);
    return res.data;
  },

  async deleteBook(id: number): Promise<ApiResponse<null>> {
    const res = await api.delete<ApiResponse<null>>(`/books/${id}`);
    return res.data;
  },

  async uploadBookImages(
    id: number,
    files: Array<{ uri: string; name?: string; type?: string }>
  ): Promise<ApiResponse<BookImage[]>> {
    const formData = new FormData();
    for (let index = 0; index < files.length; index++) {
      const file = files[index];
      const name = file.name || `book_${id}_${index}.jpg`;
      const type = file.type || 'image/jpeg';
      if (Platform.OS === 'web') {
        const response = await fetch(file.uri);
        const blob = await response.blob();
        formData.append('images[]', blob, name);
      } else {
        formData.append('images[]', {
          uri: file.uri,
          name,
          type,
        } as unknown as Blob);
      }
    }

    const res = await api.post<ApiResponse<BookImage[]>>(`/books/${id}/images`, formData, {
      headers: {
        'Content-Type': 'multipart/form-data',
      },
    });
    return res.data;
  },

  async deleteBookImage(bookId: number, imageId: number): Promise<ApiResponse<null>> {
    const res = await api.delete<ApiResponse<null>>(`/books/${bookId}/images/${imageId}`);
    return res.data;
  },

  async getBookReviews(bookId: number): Promise<ApiResponse<BookReviewsData>> {
    const res = await api.get<ApiResponse<BookReviewsData>>(`/books/${bookId}/reviews`);
    return res.data;
  },

  async createBookReview(
    bookId: number,
    payload: {
      rating: number;
      comment?: string;
      image?: { uri: string; name?: string; type?: string } | null;
    }
  ): Promise<ApiResponse<unknown>> {
    const formData = new FormData();
    formData.append('rating', String(payload.rating));
    if (payload.comment) {
      formData.append('comment', payload.comment);
    }
    if (payload.image) {
      const name = payload.image.name || `review_${Date.now()}.jpg`;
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

    const res = await api.post<ApiResponse<unknown>>(`/books/${bookId}/reviews`, formData, {
      headers: {
        'Content-Type': 'multipart/form-data',
      },
    });
    return res.data;
  },
};
