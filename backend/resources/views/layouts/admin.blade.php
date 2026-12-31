<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Bảng Điều Khiển') - Tiệm Sách BookSwap</title>

    <!-- Google Fonts: Quicksand (Tiêu đề Anime ấm áp) & Plus Jakarta Sans (Nội dung) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Quicksand:wght@500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

    <!-- Tailwind CSS (Play CDN) với bảng màu Cozy Anime Bookshop -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        cream: '#FDF8F5',       /* Nền trang sữa ấm */
                        warmwhite: '#FFFFFF',   /* Khung thẻ trắng ngà */
                        warmborder: '#EADDD7',  /* Viền nâu nhạt ấm */
                        charcoal: '#3D405B',    /* Màu chữ nâu than chính */
                        charcoallight: '#6C6E82',/* Chữ phụ nhẹ nhàng */
                        clay: {
                            DEFAULT: '#D97757', /* Cam đất ấm */
                            hover: '#C46243',
                            light: '#FDECE8',   /* Cam đào nhạt pastel */
                        },
                        sage: {
                            DEFAULT: '#81B29A', /* Xanh xô thơm */
                            light: '#EAF2EE',
                            dark: '#35634D',
                        },
                        honey: {
                            DEFAULT: '#F2CC8F', /* Vàng mật ong */
                            light: '#FDF6EA',
                            dark: '#855E1E',
                        },
                        lavender: {
                            DEFAULT: '#B8A7EA', /* Tím oải hương */
                            light: '#F5F3FF',
                            dark: '#6845B2',
                        }
                    },
                    fontFamily: {
                        title: ['Quicksand', 'sans-serif'],
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    },
                    borderRadius: {
                        'xl': '0.875rem',
                        '2xl': '1.25rem',
                        '3xl': '1.75rem',
                    },
                    boxShadow: {
                        'soft': '0 2px 10px rgba(61, 64, 91, 0.04)',
                        'soft-hover': '0 8px 20px rgba(61, 64, 91, 0.07)',
                    }
                }
            }
        }
    </script>

    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #FDF8F5;
            color: #3D405B;
            -webkit-font-smoothing: antialiased;
        }
        h1, h2, h3, h4, h5, h6, .font-title {
            font-family: 'Quicksand', sans-serif;
        }
        /* Custom scrollbar nhỏ nhắn màu be */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #FDF8F5;
        }
        ::-webkit-scrollbar-thumb {
            background: #EADDD7;
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #D97757;
        }
    </style>
    @stack('styles')
</head>
<body class="bg-cream text-charcoal min-h-screen flex antialiased">

    <!-- ==================== SIDEBAR TỦ SÁCH NHỎ ==================== -->
    <aside class="w-64 bg-warmwhite border-r border-warmborder flex-shrink-0 flex flex-col fixed inset-y-0 left-0 z-30 transition-all duration-300">
        
        <!-- Logo Tiệm Sách -->
        <div class="h-20 flex items-center px-6 border-b border-warmborder/70 gap-3">
            <div class="w-11 h-11 rounded-2xl bg-clay-light flex items-center justify-center text-clay shadow-sm flex-shrink-0">
                <i data-lucide="book-heart" class="w-6 h-6"></i>
            </div>
            <div>
                <span class="font-title font-bold text-lg text-charcoal tracking-tight block leading-tight">BookSwap</span>
                <span class="text-xs text-clay font-medium flex items-center gap-1">
                    <span>Tiệm Sách Nhỏ</span>
                    <span class="inline-block w-1.5 h-1.5 rounded-full bg-sage"></span>
                </span>
            </div>
        </div>

        <!-- Menu Danh Mục (Bo góc mềm, hover êm dịu) -->
        <nav class="flex-1 overflow-y-auto px-4 py-5 space-y-1.5">
            <div class="px-3.5 pb-1.5 text-[10px] font-title font-bold uppercase tracking-wider text-charcoallight/65">
                Tổng Quan
            </div>

            <a href="{{ route('admin.dashboard') }}" 
               class="flex items-center gap-3 px-4 py-2.5 rounded-full text-sm font-medium transition-all duration-200 {{ request()->routeIs('admin.dashboard') ? 'bg-clay-light text-clay font-semibold' : 'text-charcoal hover:bg-cream hover:text-clay' }}">
                <i data-lucide="layout-grid" class="w-4 h-4 {{ request()->routeIs('admin.dashboard') ? 'text-clay' : 'text-charcoallight' }}"></i>
                <span>Bảng điều khiển</span>
            </a>

            <div class="pt-4 px-3.5 pb-1.5 text-[10px] font-title font-bold uppercase tracking-wider text-charcoallight/65">
                Kho Sách
            </div>

            <a href="{{ route('admin.books.index') }}" 
               class="flex items-center gap-3 px-4 py-2.5 rounded-full text-sm font-medium transition-all duration-200 {{ request()->routeIs('admin.books.*') ? 'bg-clay-light text-clay font-semibold' : 'text-charcoal hover:bg-cream hover:text-clay' }}">
                <i data-lucide="book-open" class="w-4 h-4 {{ request()->routeIs('admin.books.*') ? 'text-clay' : 'text-charcoallight' }}"></i>
                <span>Kệ sách trao đổi</span>
            </a>

            <a href="{{ route('admin.categories.index') }}" 
               class="flex items-center gap-3 px-4 py-2.5 rounded-full text-sm font-medium transition-all duration-200 {{ request()->routeIs('admin.categories.*') ? 'bg-clay-light text-clay font-semibold' : 'text-charcoal hover:bg-cream hover:text-clay' }}">
                <i data-lucide="bookmark" class="w-4 h-4 {{ request()->routeIs('admin.categories.*') ? 'text-clay' : 'text-charcoallight' }}"></i>
                <span>Danh mục thể loại</span>
            </a>

            <div class="pt-4 px-3.5 pb-1.5 text-[10px] font-title font-bold uppercase tracking-wider text-charcoallight/65">
                Giao Dịch
            </div>

            <a href="{{ route('admin.exchanges.index') }}" 
               class="flex items-center gap-3 px-4 py-2.5 rounded-full text-sm font-medium transition-all duration-200 {{ request()->routeIs('admin.exchanges.*') ? 'bg-clay-light text-clay font-semibold' : 'text-charcoal hover:bg-cream hover:text-clay' }}">
                <i data-lucide="repeat" class="w-4 h-4 {{ request()->routeIs('admin.exchanges.*') ? 'text-clay' : 'text-charcoallight' }}"></i>
                <span>Yêu cầu trao đổi</span>
            </a>

            <a href="{{ route('admin.orders.index') }}" 
               class="flex items-center gap-3 px-4 py-2.5 rounded-full text-sm font-medium transition-all duration-200 {{ request()->routeIs('admin.orders.*') ? 'bg-clay-light text-clay font-semibold' : 'text-charcoal hover:bg-cream hover:text-clay' }}">
                <i data-lucide="shopping-bag" class="w-4 h-4 {{ request()->routeIs('admin.orders.*') ? 'text-clay' : 'text-charcoallight' }}"></i>
                <span>Đơn mua sách</span>
            </a>

            <a href="{{ route('admin.users.index') }}" 
               class="flex items-center gap-3 px-4 py-2.5 rounded-full text-sm font-medium transition-all duration-200 {{ request()->routeIs('admin.users.*') ? 'bg-clay-light text-clay font-semibold' : 'text-charcoal hover:bg-cream hover:text-clay' }}">
                <i data-lucide="users" class="w-4 h-4 {{ request()->routeIs('admin.users.*') ? 'text-clay' : 'text-charcoallight' }}"></i>
                <span>Bạn đọc</span>
            </a>

            <a href="{{ route('admin.shops.index') }}" 
               class="flex items-center gap-3 px-4 py-2.5 rounded-full text-sm font-medium transition-all duration-200 {{ request()->routeIs('admin.shops.*') ? 'bg-clay-light text-clay font-semibold' : 'text-charcoal hover:bg-cream hover:text-clay' }}">
                <i data-lucide="store" class="w-4 h-4 {{ request()->routeIs('admin.shops.*') ? 'text-clay' : 'text-charcoallight' }}"></i>
                <span>Gian hàng đối tác</span>
            </a>

            <a href="{{ route('admin.reviews.index') }}" 
               class="flex items-center gap-3 px-4 py-2.5 rounded-full text-sm font-medium transition-all duration-200 {{ request()->routeIs('admin.reviews.*') ? 'bg-clay-light text-clay font-semibold' : 'text-charcoal hover:bg-cream hover:text-clay' }}">
                <i data-lucide="message-square-heart" class="w-4 h-4 {{ request()->routeIs('admin.reviews.*') ? 'text-clay' : 'text-charcoallight' }}"></i>
                <span>Đánh giá sách</span>
            </a>

            <a href="{{ route('admin.warehouses.index') }}" 
               class="flex items-center gap-3 px-4 py-2.5 rounded-full text-sm font-medium transition-all duration-200 {{ request()->routeIs('admin.warehouses.*') ? 'bg-clay-light text-clay font-semibold' : 'text-charcoal hover:bg-cream hover:text-clay' }}">
                <i data-lucide="warehouse" class="w-4 h-4 {{ request()->routeIs('admin.warehouses.*') ? 'text-clay' : 'text-charcoallight' }}"></i>
                <span>Kho hàng</span>
            </a>

            <a href="{{ route('admin.vouchers.index') }}" 
               class="flex items-center gap-3 px-4 py-2.5 rounded-full text-sm font-medium transition-all duration-200 {{ request()->routeIs('admin.vouchers.*') ? 'bg-clay-light text-clay font-semibold' : 'text-charcoal hover:bg-cream hover:text-clay' }}">
                <i data-lucide="ticket-percent" class="w-4 h-4 {{ request()->routeIs('admin.vouchers.*') ? 'text-clay' : 'text-charcoallight' }}"></i>
                <span>Phiếu ưu đãi</span>
            </a>

            <div class="pt-4 px-3.5 pb-1.5 text-[10px] font-title font-bold uppercase tracking-wider text-charcoallight/65">
                Nâng Cao
            </div>

            <a href="{{ route('admin.smart_matches.index') }}" 
               class="flex items-center gap-3 px-4 py-2.5 rounded-full text-sm font-medium transition-all duration-200 {{ request()->routeIs('admin.smart_matches.*') ? 'bg-clay-light text-clay font-semibold' : 'text-charcoal hover:bg-cream hover:text-clay' }}">
                <i data-lucide="sparkles" class="w-4 h-4 {{ request()->routeIs('admin.smart_matches.*') ? 'text-clay' : 'text-honey-dark' }}"></i>
                <span>Ghép đôi sách</span>
            </a>

            <a href="{{ route('admin.audit_logs.index') }}" 
               class="flex items-center gap-3 px-4 py-2.5 rounded-full text-sm font-medium transition-all duration-200 {{ request()->routeIs('admin.audit_logs.*') ? 'bg-clay-light text-clay font-semibold' : 'text-charcoal hover:bg-cream hover:text-clay' }}">
                <i data-lucide="shield-check" class="w-4 h-4 {{ request()->routeIs('admin.audit_logs.*') ? 'text-clay' : 'text-sage-dark' }}"></i>
                <span>Nhật ký hệ thống</span>
            </a>
        </nav>

        <!-- Trạng Thái Góc Tiệm (Cozy Widget) -->
        <div class="p-4 border-t border-warmborder/70">
            <div class="bg-cream rounded-2xl p-3.5 border border-warmborder flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-honey-light flex items-center justify-center text-honey-dark flex-shrink-0">
                    <i data-lucide="coffee" class="w-4 h-4"></i>
                </div>
                <div class="overflow-hidden">
                    <div class="text-xs font-title font-bold text-charcoal truncate">Tiệm Đang Mở Cửa</div>
                    <div class="text-[11px] text-charcoallight flex items-center gap-1 mt-0.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-sage animate-pulse"></span>
                        <span>Trực tuyến &bull; Bình yên</span>
                    </div>
                </div>
            </div>
        </div>
    </aside>

    <!-- ==================== KHU VỰC NỘI DUNG CHÍNH ==================== -->
    <div class="pl-64 flex-1 flex flex-col min-h-screen">
        
        <!-- Top Header (Ấm áp, Thân thiện kiểu Thủ Thư Anime) -->
        <header class="h-20 bg-warmwhite/90 backdrop-blur-md border-b border-warmborder sticky top-0 z-20 px-8 flex items-center justify-between">
            
            <!-- Lời Chào Thủ Thư -->
            <div class="flex items-center gap-3">
                <div class="hidden sm:flex items-center gap-2">
                    <span class="text-2xl animate-bounce">🍃</span>
                    <div>
                        <h2 class="font-title font-bold text-lg text-charcoal">Chào bạn, Thủ thư ơi!</h2>
                        <p class="text-xs text-charcoallight">Hôm nay tiệm sách có nhiều cuốn sách hay và trao đổi mới ghé thăm ✨</p>
                    </div>
                </div>
            </div>

            <!-- Thanh Tìm Kiếm & Avatar Thủ Thư -->
            <div class="flex items-center gap-4">
                
                <!-- Search Viên Thuốc -->
                <div class="relative hidden md:block">
                    <input type="text" 
                           placeholder="Tìm tựa sách, bạn đọc..." 
                           class="w-64 pl-10 pr-4 py-2 bg-cream text-charcoal text-xs rounded-full border border-warmborder focus:outline-none focus:border-clay focus:ring-2 focus:ring-clay-light transition-all placeholder:text-charcoallight/60">
                    <i data-lucide="search" class="w-4 h-4 text-charcoallight absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                </div>

                <!-- Nút Chuông Thông Báo -->
                <button class="w-10 h-10 rounded-full bg-cream border border-warmborder flex items-center justify-center text-charcoal hover:bg-clay-light hover:text-clay hover:border-clay/40 transition-colors relative" title="Thông báo mới">
                    <i data-lucide="bell" class="w-4 h-4"></i>
                    <span class="w-2 h-2 rounded-full bg-clay absolute top-2 right-2 ring-2 ring-warmwhite"></span>
                </button>

                <!-- Avatar Thủ Thư Anime & Nút Đăng Xuất -->
                <div class="flex items-center gap-3 pl-3 border-l border-warmborder">
                    <img src="https://api.dicebear.com/7.x/bottts/svg?seed=MikanLibrarian&backgroundColor=fdece8" 
                         alt="Thủ thư Mikan" 
                         class="w-10 h-10 rounded-full bg-clay-light border-2 border-warmborder shadow-sm object-cover">
                    <div class="hidden lg:block text-left">
                        <div class="font-title font-bold text-xs text-charcoal leading-tight">
                            {{ Auth::user()->full_name ?? 'Thủ thư Mikan' }}
                        </div>
                        <div class="text-[11px] text-clay font-medium">
                            {{ Auth::user()->email ?? 'Quản lý tiệm sách' }}
                        </div>
                    </div>

                    <form action="{{ route('admin.logout') }}" method="POST" class="ml-1">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-cream border border-warmborder text-xs font-title font-bold text-charcoal hover:bg-clay-light hover:text-clay hover:border-clay/40 transition-all duration-200"
                                title="Đăng xuất">
                            <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                            <span class="hidden sm:inline">Đăng xuất</span>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <!-- Main Body -->
        <main class="flex-1 p-8">
            
            <!-- Thông Báo Flash (Alerts) -->
            @if(session('success'))
                <div class="mb-6 p-4 rounded-2xl bg-sage-light border border-sage/30 flex items-center gap-3 text-sage-dark shadow-soft animate-fade-in">
                    <div class="w-8 h-8 rounded-full bg-sage/20 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="check" class="w-4 h-4"></i>
                    </div>
                    <div class="text-sm font-medium flex-1">{{ session('success') }}</div>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-6 p-4 rounded-2xl bg-clay-light border border-clay/30 flex items-center gap-3 text-clay hover:border-clay shadow-soft animate-fade-in">
                    <div class="w-8 h-8 rounded-full bg-clay/20 flex items-center justify-center flex-shrink-0">
                        <i data-lucide="alert-circle" class="w-4 h-4"></i>
                    </div>
                    <div class="text-sm font-medium flex-1">{{ session('error') }}</div>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-6 p-4 rounded-2xl bg-clay-light border border-clay/30 text-charcoal shadow-soft">
                    <div class="flex items-center gap-2 font-title font-bold text-sm text-clay mb-2">
                        <i data-lucide="alert-triangle" class="w-4 h-4"></i>
                        <span>Có chút nhầm lẫn rồi nè, bạn kiểm tra lại nhé:</span>
                    </div>
                    <ul class="list-disc list-inside text-xs space-y-1 text-charcoallight">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Nội Dung Từng Trang -->
            @yield('content')
        </main>

        <!-- Footer Ấm Áp -->
        <footer class="py-5 px-8 bg-warmwhite border-t border-warmborder text-center text-xs text-charcoallight flex flex-col sm:flex-row items-center justify-between gap-2">
            <div class="flex items-center gap-1.5">
                <span>Tiệm Sách BookSwap</span>
                <span>&bull;</span>
                <span class="text-clay">Nơi câu chuyện cũ tìm thấy chủ nhân mới 📖</span>
            </div>
            <div>
                <span>Bình yên &bull; Gần gũi &bull; Chia sẻ</span>
            </div>
        </footer>
    </div>

    <!-- Khởi tạo Icon Lucide & Helper Modal Anime -->
    <script>
        lucide.createIcons();
        function openModal(id) {
            const el = document.getElementById(id);
            if (el) {
                el.classList.remove('hidden');
                el.classList.add('flex');
                lucide.createIcons();
            }
        }
        function closeModal(id) {
            const el = document.getElementById(id);
            if (el) {
                el.classList.add('hidden');
                el.classList.remove('flex');
            }
        }
    </script>
    @stack('scripts')
</body>
</html>
