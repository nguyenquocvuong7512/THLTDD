export interface ApiResponse<T> {
  success: boolean;
  message: string;
  data: T;
}

export interface PaginatedData<T> {
  current_page: number;
  data: T[];
  last_page: number;
  per_page: number;
  total: number;
  next_page_url: string | null;
  prev_page_url: string | null;
}

export interface User {
  id: number;
  full_name: string;
  email: string;
  phone: string | null;
  avatar_url: string | null;
  role: string;
  status: string;
  trust_score: string | number;
  created_at?: string;
}

export interface AuthPayload {
  user: User;
  token: string;
  token_type: string;
}

export interface Category {
  id: number;
  name: string;
  slug: string;
  description?: string | null;
  books_count?: number;
}

export interface Shop {
  id: number;
  seller_id: number;
  shop_name: string;
  description: string | null;
  pickup_address: string | null;
  image_url?: string | null;
  approval_status: string;
  rating_avg: string | number;
  books_count?: number;
  seller?: Pick<User, 'id' | 'full_name' | 'avatar_url' | 'trust_score'>;
}

export interface BookImage {
  id: number;
  book_id: number;
  image_url: string;
  is_primary: boolean | number;
  sort_order: number;
}

export interface BookReview {
  id: number;
  book_id: number;
  user_id: number;
  rating: number;
  comment: string | null;
  image_url: string | null;
  approval_status: string;
  created_at?: string;
  user?: {
    id: number;
    full_name: string;
    avatar_url?: string | null;
  };
}

export interface BookReviewsData {
  reviews: BookReview[];
  avg_rating: number;
  total: number;
}

export interface Book {
  id: number;
  owner_id: number;
  shop_id: number | null;
  category_id: number;
  title: string;
  author: string;
  isbn: string | null;
  publisher: string | null;
  publish_year: number | null;
  book_condition: 'NEW' | 'LIKE_NEW' | 'GOOD' | 'FAIR' | string;
  condition_percent: number;
  listing_type: 'SELL' | 'EXCHANGE' | 'BOTH' | string;
  price: string | number;
  stock_quantity: number;
  reserved_quantity: number;
  description: string | null;
  approval_status: string;
  created_at?: string;
  category?: Pick<Category, 'id' | 'name' | 'slug'>;
  owner?: Pick<User, 'id' | 'full_name'>;
  shop?: Pick<Shop, 'id' | 'shop_name'> | null;
  primary_image?: BookImage | null;
  images?: BookImage[];
}

export interface WishlistItem {
  id: number;
  user_id: number;
  book_id: number;
  desired_title: string | null;
  desired_author: string | null;
  created_at?: string;
  book?: Book | null;
}

export interface OrderItem {
  id: number;
  order_id: number;
  book_id: number;
  quantity: number;
  unit_price: string | number;
  line_total: string | number;
  subtotal?: string | number;
  book?: Pick<Book, 'id' | 'title' | 'author' | 'price'> | null;
}

export interface Order {
  id: number;
  order_code: string;
  buyer_id: number;
  seller_id: number;
  shop_id?: number | null;
  shipping_address_id: number | null;
  subtotal_amount?: string | number;
  discount_amount?: string | number;
  shipping_fee: string | number;
  total_amount: string | number;
  final_amount?: string | number;
  payment_method: 'COD' | 'BANK_TRANSFER' | 'EWALLET' | string;
  payment_status: string;
  order_status: string;
  note: string | null;
  created_at?: string;
  buyer?: Pick<User, 'id' | 'full_name' | 'phone'> | null;
  seller?: Pick<User, 'id' | 'full_name' | 'phone'> | null;
  items?: OrderItem[];
}

export interface ExchangeItem {
  id: number;
  exchange_id: number;
  book_id: number;
  owner_id: number;
  role: 'OFFERED' | 'REQUESTED' | string;
  book?: Pick<Book, 'id' | 'title' | 'author' | 'price' | 'book_condition'> | null;
}

export interface Exchange {
  id: number;
  exchange_code: string;
  requester_id: number;
  receiver_id: number;
  status: string;
  note: string | null;
  created_at?: string;
  requester?: Pick<User, 'id' | 'full_name'> | null;
  receiver?: Pick<User, 'id' | 'full_name'> | null;
  items?: ExchangeItem[];
}
