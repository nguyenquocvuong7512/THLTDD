<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Đăng Nhập Quản Trị - BookSwap Admin</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Quicksand:wght@600;700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        cream: '#FFF7F2',
                        sakura: '#F9DCD8',
                        coral: {
                            DEFAULT: '#E98A70',
                            hover: '#D67358',
                        },
                        navy: '#303C5B',
                        matcha: '#A6C5B3',
                        lavender: '#B8A6DC',
                    },
                    fontFamily: {
                        title: ['Quicksand', 'sans-serif'],
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #FFF7F2;
            color: #303C5B;
        }
        .font-title {
            font-family: 'Quicksand', sans-serif;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 sm:p-6 bg-cream relative overflow-x-hidden">
    <!-- Decorative soft sakura blobs -->
    <div class="pointer-events-none fixed -top-24 -left-24 w-80 h-80 rounded-full bg-sakura/45 blur-3xl"></div>
    <div class="pointer-events-none fixed -bottom-24 -right-24 w-96 h-96 rounded-full bg-matcha/30 blur-3xl"></div>

    <div class="relative w-full max-w-4xl bg-white rounded-3xl border border-[#F3E5DC] shadow-[0_20px_50px_-12px_rgba(48,60,91,0.12)] overflow-hidden grid grid-cols-1 lg:grid-cols-12">
        <!-- Left Panel: Japanese Anime Bookstore Identity -->
        <div class="lg:col-span-5 bg-gradient-to-br from-[#FFF7F2] via-[#F9DCD8]/60 to-[#F9DCD8] p-8 flex flex-col justify-between border-b lg:border-b-0 lg:border-r border-[#F3E5DC]">
            <div>
                <div class="inline-flex items-center gap-3 mb-6">
                    <div class="w-11 h-11 rounded-2xl bg-white border border-[#F3E5DC] shadow-sm flex items-center justify-center text-coral">
                        <i data-lucide="book-heart" class="w-6 h-6"></i>
                    </div>
                    <div>
                        <span class="font-title font-bold text-lg text-navy block leading-tight">BookSwap Admin</span>
                        <span class="text-xs text-[#56607A] font-medium">Tiệm Sách Nhỏ Nhật Bản</span>
                    </div>
                </div>

                <h2 class="font-title font-bold text-2xl text-navy leading-snug mb-3">
                    Chào mừng Thủ thư trở lại tiệm sách!
                </h2>
                <p class="text-xs sm:text-sm text-[#56607A] leading-relaxed">
                    Đăng nhập để kiểm duyệt sách mới, theo dõi các kèo trao đổi và chăm sóc đơn hàng của bạn đọc mỗi ngày.
                </p>
            </div>

            <div class="mt-8 pt-6 border-t border-[#EADDD7]/70 flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-white border border-[#F3E5DC] flex items-center justify-center text-coral flex-shrink-0">
                    <i data-lucide="flower-2" class="w-5 h-5"></i>
                </div>
                <div class="text-xs text-[#56607A]">
                    <span class="font-title font-bold text-navy block">Không gian quản trị ấm áp</span>
                    <span>Bình yên &bull; Ngăn nắp &bull; Tin cậy</span>
                </div>
            </div>
        </div>

        <!-- Right Panel: Login Form -->
        <div class="lg:col-span-7 p-8 sm:p-10 flex flex-col justify-center">
            <div class="mb-6">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-cream border border-[#F3E5DC] text-[11px] font-title font-bold text-coral mb-2">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                    <span>Khu vực quản trị</span>
                </span>
                <h1 class="font-title font-bold text-2xl text-navy">Đăng nhập hệ thống</h1>
                <p class="text-xs text-[#56607A] mt-1">Sử dụng tài khoản quản trị viên được cấp trong cơ sở dữ liệu.</p>
            </div>

            @if(session('success'))
                <div class="mb-5 p-3.5 rounded-2xl bg-[#EAF2EE] border border-matcha text-[#2F5D46] text-xs font-medium flex items-center gap-2.5">
                    <i data-lucide="check-circle-2" class="w-4 h-4 flex-shrink-0"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 p-3.5 rounded-2xl bg-[#FDECE8] border border-sakura text-[#B83B2A] text-xs font-medium flex items-start gap-2.5">
                    <i data-lucide="alert-circle" class="w-4 h-4 flex-shrink-0 mt-0.5"></i>
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <form action="{{ route('admin.login.submit') }}" method="POST" id="loginForm" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-title font-bold text-navy mb-1.5">
                        Email đăng nhập <span class="text-coral">*</span>
                    </label>
                    <div class="relative">
                        <input type="email"
                               id="email"
                               name="email"
                               value="{{ old('email') }}"
                               placeholder="admin@bookswap.vn"
                               required
                               autofocus
                               class="w-full pl-10 pr-4 py-2.5 text-sm rounded-xl border border-[#EADDD7] bg-cream/40 text-navy focus:bg-white focus:border-coral focus:ring-2 focus:ring-sakura/60 focus:outline-none transition-all">
                        <i data-lucide="mail" class="w-4 h-4 text-[#56607A] absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    </div>
                </div>

                <div>
                    <label for="password" class="block text-xs font-title font-bold text-navy mb-1.5">
                        Mật khẩu <span class="text-coral">*</span>
                    </label>
                    <div class="relative">
                        <input type="password"
                               id="password"
                               name="password"
                               placeholder="••••••••"
                               required
                               class="w-full pl-10 pr-11 py-2.5 text-sm rounded-xl border border-[#EADDD7] bg-cream/40 text-navy focus:bg-white focus:border-coral focus:ring-2 focus:ring-sakura/60 focus:outline-none transition-all">
                        <i data-lucide="lock" class="w-4 h-4 text-[#56607A] absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                        <button type="button"
                                onclick="togglePassword()"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-[#56607A] hover:text-coral transition-colors p-1"
                                title="Hiện / Ẩn mật khẩu">
                            <i id="eyeIcon" data-lucide="eye" class="w-4 h-4"></i>
                        </button>
                    </div>
                </div>

                <button type="submit"
                        id="submitBtn"
                        class="w-full py-3 px-5 rounded-xl bg-coral hover:bg-coral-hover text-white font-title font-bold text-sm shadow-sm hover:shadow-md transition-all duration-200 flex items-center justify-center gap-2">
                    <i data-lucide="log-in" class="w-4 h-4"></i>
                    <span id="submitText">Đăng nhập</span>
                </button>
            </form>
        </div>
    </div>

    <script>
        lucide.createIcons();

        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('eyeIcon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.setAttribute('data-lucide', 'eye-off');
            } else {
                input.type = 'password';
                icon.setAttribute('data-lucide', 'eye');
            }
            lucide.createIcons();
        }

        document.getElementById('loginForm')?.addEventListener('submit', function () {
            const btn = document.getElementById('submitBtn');
            const text = document.getElementById('submitText');
            if (btn && text) {
                btn.disabled = true;
                btn.classList.add('opacity-80', 'cursor-not-allowed');
                text.textContent = 'Đang xác thực...';
            }
        });
    </script>
</body>
</html>
