@extends('layouts.admin')

@section('title', 'Nhật Ký Kiểm Toán & Khóa Tồn Kho')
@section('page-title', 'Nhật Ký Kiểm Toán & Khóa Tồn Kho An Toàn')
@section('page-subtitle', 'Giám sát tính toàn vẹn dữ liệu, các giao dịch tài chính và cơ chế khóa chống Deadlock trong MySQL')

@section('content')
<!-- Hộp Giới Thiệu Kỹ Thuật 2 Stored Procedures -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
    <!-- SP 1 -->
    <div class="bg-warmwhite rounded-2xl border border-warmborder p-5 shadow-sm">
        <div class="flex items-center justify-between pb-3 mb-3 border-b border-warmborder/60">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-sage-light text-sage-dark flex items-center justify-center">
                    <i data-lucide="shield-check" class="w-4 h-4"></i>
                </span>
                <h3 class="font-title font-bold text-xs text-charcoal">Stored Procedure 1: Đặt Mua An Toàn</h3>
            </div>
            <code class="font-mono text-[11px] text-clay bg-clay-light px-2 py-0.5 rounded">sp_create_order_safe</code>
        </div>
        <ul class="space-y-1.5 text-xs text-charcoallight mb-3">
            <li class="flex items-start gap-1.5">
                <i data-lucide="check" class="w-3.5 h-3.5 text-sage-dark shrink-0 mt-0.5"></i>
                <span><strong class="text-charcoal">Idempotency Key:</strong> Chặn gửi lặp đơn hàng khi người dùng bấm mua nhiều lần do mạng chậm.</span>
            </li>
            <li class="flex items-start gap-1.5">
                <i data-lucide="check" class="w-3.5 h-3.5 text-sage-dark shrink-0 mt-0.5"></i>
                <span><strong class="text-charcoal">Pessimistic Lock (<code>FOR UPDATE</code>):</strong> Khóa dòng sách trong DB, ngăn chặn 2 người tranh mua cuốn cuối cùng.</span>
            </li>
            <li class="flex items-start gap-1.5">
                <i data-lucide="check" class="w-3.5 h-3.5 text-sage-dark shrink-0 mt-0.5"></i>
                <span><strong class="text-charcoal">Optimistic Lock (<code>version</code>):</strong> Tăng số phiên bản sách để bảo vệ tính nhất quán dữ liệu ngầm.</span>
            </li>
        </ul>
        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-sage-light text-sage-dark">
            <i data-lucide="shield" class="w-3 h-3"></i> Tự động ROLLBACK khi có ngoại lệ
        </span>
    </div>

    <!-- SP 2 -->
    <div class="bg-warmwhite rounded-2xl border border-warmborder p-5 shadow-sm">
        <div class="flex items-center justify-between pb-3 mb-3 border-b border-warmborder/60">
            <div class="flex items-center gap-2">
                <span class="w-8 h-8 rounded-xl bg-honey-light text-honey-dark flex items-center justify-center">
                    <i data-lucide="arrow-left-right" class="w-4 h-4"></i>
                </span>
                <h3 class="font-title font-bold text-xs text-charcoal">Stored Procedure 2: Chống Deadlock Trao Đổi</h3>
            </div>
            <code class="font-mono text-[11px] text-honey-dark bg-honey-light px-2 py-0.5 rounded">sp_accept_exchange_safe</code>
        </div>
        <ul class="space-y-1.5 text-xs text-charcoallight mb-3">
            <li class="flex items-start gap-1.5">
                <i data-lucide="check" class="w-3.5 h-3.5 text-honey-dark shrink-0 mt-0.5"></i>
                <span><strong class="text-charcoal">Ordered Locking:</strong> Luôn khóa 2 cuốn sách theo thứ tự ID tăng dần (<code>LEAST(id_A, id_B)</code> & <code>GREATEST(id_A, id_B)</code>).</span>
            </li>
            <li class="flex items-start gap-1.5">
                <i data-lucide="check" class="w-3.5 h-3.5 text-honey-dark shrink-0 mt-0.5"></i>
                <span><strong class="text-charcoal">Triệt tiêu Deadlock:</strong> Loại bỏ hoàn toàn chu trình chờ chéo (Circular Wait) khi 2 bạn đọc đồng ý cùng mili-giây.</span>
            </li>
            <li class="flex items-start gap-1.5">
                <i data-lucide="check" class="w-3.5 h-3.5 text-honey-dark shrink-0 mt-0.5"></i>
                <span><strong class="text-charcoal">Tự động giải phóng:</strong> Hủy các yêu cầu PENDING tranh chấp cùng cuốn sách khi hết hàng khả dụng.</span>
            </li>
        </ul>
        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-honey-light text-honey-dark">
            <i data-lucide="shield" class="w-3 h-3"></i> Ordered Resource Allocation
        </span>
    </div>
</div>

<!-- Tabs Chuyển Đổi: Nhật Ký vs Khóa Tồn Kho -->
<div class="bg-warmwhite rounded-2xl border border-warmborder shadow-sm overflow-hidden mb-6">
    <!-- Tab Navigation -->
    <div class="border-b border-warmborder bg-cream/30 px-6 pt-3 flex items-center gap-4">
        <button type="button" onclick="switchAuditTab('logs')" id="btnTabLogs" 
            class="pb-3 border-b-2 font-title font-bold text-xs transition-colors flex items-center gap-2 border-clay text-clay">
            <i data-lucide="file-text" class="w-4 h-4"></i>
            <span>Nhật Ký Kiểm Toán (Audit Logs)</span>
            <span class="px-2 py-0.2 rounded-full text-[10px] bg-clay-light text-clay font-mono">{{ $logs->total() }}</span>
        </button>
        <button type="button" onclick="switchAuditTab('locks')" id="btnTabLocks" 
            class="pb-3 border-b-2 font-title font-bold text-xs transition-colors flex items-center gap-2 border-transparent text-charcoallight hover:text-charcoal">
            <i data-lucide="lock" class="w-4 h-4"></i>
            <span>Giám Sát Khóa Tồn Kho (Inventory Locks)</span>
            <span class="px-2 py-0.2 rounded-full text-[10px] bg-cream text-charcoallight font-mono">{{ $locks->total() }}</span>
        </button>
    </div>

    <!-- Tab 1: Transaction Audit Logs -->
    <div id="tabLogsPane">
        <div class="p-4 border-b border-warmborder flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
            <span class="text-charcoallight">Lịch sử biến động dữ liệu và thao tác quản trị trên toàn hệ thống</span>
            
            <!-- Lọc Hành Động -->
            <form action="{{ route('admin.audit_logs.index') }}" method="GET" class="flex items-center gap-2">
                <select name="action_type" onchange="this.form.submit()" 
                    class="px-3 py-1.5 text-xs rounded-xl border border-warmborder bg-cream/40 text-charcoal focus:bg-white focus:border-clay focus:outline-none">
                    <option value="">Tất cả loại hành động</option>
                    <option value="CREATE_ORDER_SAFE" {{ request('action_type') === 'CREATE_ORDER_SAFE' ? 'selected' : '' }}>CREATE_ORDER_SAFE</option>
                    <option value="ACCEPT_EXCHANGE_SAFE" {{ request('action_type') === 'ACCEPT_EXCHANGE_SAFE' ? 'selected' : '' }}>ACCEPT_EXCHANGE_SAFE</option>
                    <option value="CREATE_BOOK" {{ request('action_type') === 'CREATE_BOOK' ? 'selected' : '' }}>CREATE_BOOK</option>
                    <option value="APPROVE_BOOK" {{ request('action_type') === 'APPROVE_BOOK' ? 'selected' : '' }}>APPROVE_BOOK</option>
                    <option value="LOCK_USER" {{ request('action_type') === 'LOCK_USER' ? 'selected' : '' }}>LOCK_USER</option>
                    <option value="CREATE_CATEGORY" {{ request('action_type') === 'CREATE_CATEGORY' ? 'selected' : '' }}>CREATE_CATEGORY</option>
                </select>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-[#F4EDE8] border-b border-warmborder font-title font-bold text-charcoal">
                        <th class="py-3 px-4 w-14">#ID</th>
                        <th class="py-3 px-4">Người Thực Hiện</th>
                        <th class="py-3 px-4">Hành Động</th>
                        <th class="py-3 px-4">Thực Thể</th>
                        <th class="py-3 px-4">Giá Trị Cũ</th>
                        <th class="py-3 px-4">Giá Trị Mới</th>
                        <th class="py-3 px-4">Thời Gian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-warmborder/60">
                    @forelse($logs as $log)
                        <tr class="hover:bg-cream/40 transition-colors">
                            <td class="py-3 px-4 font-mono text-charcoallight">#{{ $log->id }}</td>
                            <td class="py-3 px-4">
                                <span class="font-medium text-charcoal block">{{ $log->actor->full_name ?? 'Hệ thống tự động' }}</span>
                                <span class="text-[10px] text-charcoallight font-mono">ID: {{ $log->actor_id ?? 'System' }}</span>
                            </td>
                            <td class="py-3 px-4">
                                <code class="font-mono text-[11px] font-semibold text-clay bg-clay-light px-2 py-0.5 rounded">
                                    {{ $log->action_type }}
                                </code>
                            </td>
                            <td class="py-3 px-4">
                                <span class="inline-block whitespace-nowrap px-2 py-0.5 rounded-full text-[10px] font-medium bg-cream text-charcoal border border-warmborder">
                                    {{ $log->entity_type }} #{{ $log->entity_id }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-mono text-[11px] text-charcoallight max-w-xs truncate">
                                {{ $log->old_value ?? '—' }}
                            </td>
                            <td class="py-3 px-4 font-mono text-[11px] text-sage-dark font-medium max-w-xs truncate">
                                {{ $log->new_value ?? '—' }}
                            </td>
                            <td class="py-3 px-4 text-charcoallight text-[11px] font-mono whitespace-nowrap">
                                {{ $log->created_at->format('d/m/Y H:i:s') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="w-16 h-16 rounded-2xl bg-cream flex items-center justify-center text-charcoallight mb-3">
                                        <i data-lucide="clipboard-list" class="w-8 h-8 stroke-1"></i>
                                    </div>
                                    <p class="font-title font-semibold text-charcoal text-sm">Chưa có bản ghi kiểm toán nào</p>
                                    <p class="text-xs text-charcoallight mt-1">Khi các thao tác quản trị hoặc giao dịch an toàn diễn ra, dữ liệu sẽ được ghi nhận tại đây.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="px-5 py-4 border-t border-warmborder bg-[#FAF5F0] flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                <span class="text-charcoallight">
                    Hiển thị <strong class="text-charcoal">{{ $logs->firstItem() }}</strong> - <strong class="text-charcoal">{{ $logs->lastItem() }}</strong> trong <strong class="text-charcoal">{{ $logs->total() }}</strong> bản ghi
                </span>
                <div>
                    {{ $logs->links() }}
                </div>
            </div>
        @endif
    </div>

    <!-- Tab 2: Inventory Locks -->
    <div id="tabLocksPane" class="hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-[#F4EDE8] border-b border-warmborder font-title font-bold text-charcoal">
                        <th class="py-3 px-4 w-14">#ID</th>
                        <th class="py-3 px-4">Cuốn Sách Bị Khóa</th>
                        <th class="py-3 px-4">Người Thực Hiện</th>
                        <th class="py-3 px-4">Loại Khóa</th>
                        <th class="py-3 px-4 text-center">Số Lượng</th>
                        <th class="py-3 px-4">Idempotency Key</th>
                        <th class="py-3 px-4">Trạng Thái</th>
                        <th class="py-3 px-4">Hết Hạn Vào</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-warmborder/60">
                    @forelse($locks as $lk)
                        <tr class="hover:bg-cream/40 transition-colors">
                            <td class="py-3 px-4 font-mono text-charcoallight">#{{ $lk->id }}</td>
                            <td class="py-3 px-4 font-semibold text-charcoal">
                                {{ $lk->book->title ?? ('Book #' . $lk->book_id) }}
                            </td>
                            <td class="py-3 px-4 text-charcoal">
                                {{ $lk->user->full_name ?? ('User #' . $lk->user_id) }}
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold {{ $lk->lock_type === 'ORDER' ? 'bg-lavender-light text-lavender-dark' : 'bg-honey-light text-honey-dark' }}">
                                    {{ $lk->lock_type }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center font-bold text-charcoal">
                                {{ $lk->locked_quantity }}
                            </td>
                            <td class="py-3 px-4 font-mono text-[11px] text-charcoallight max-w-xs truncate">
                                {{ $lk->idempotency_key }}
                            </td>
                            <td class="py-3 px-4">
                                @php
                                    $lockBadge = match($lk->status) {
                                        'ACTIVE' => 'bg-honey-light text-honey-dark',
                                        'COMMITTED' => 'bg-sage-light text-sage-dark',
                                        'RELEASED' => 'bg-cream text-charcoallight',
                                        default => 'bg-rose-50 text-rose-600'
                                    };
                                @endphp
                                <span class="inline-block whitespace-nowrap px-2.5 py-0.5 rounded-full text-[10px] font-semibold {{ $lockBadge }}">
                                    {{ $lk->status }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-charcoallight text-[11px] font-mono whitespace-nowrap">
                                {{ $lk->expires_at ? $lk->expires_at->format('d/m/Y H:i:s') : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="w-16 h-16 rounded-2xl bg-cream flex items-center justify-center text-charcoallight mb-3">
                                        <i data-lucide="shield-check" class="w-8 h-8 stroke-1"></i>
                                    </div>
                                    <p class="font-title font-semibold text-charcoal text-sm">Hiện không có khóa giữ chỗ nào</p>
                                    <p class="text-xs text-charcoallight mt-1">Khi giao dịch đặt mua hoặc đổi sách diễn ra, bản ghi Pessimistic Lock sẽ hiển thị tại đây.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($locks->hasPages())
            <div class="px-5 py-4 border-t border-warmborder bg-[#FAF5F0] flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                <span class="text-charcoallight">
                    Hiển thị <strong class="text-charcoal">{{ $locks->firstItem() }}</strong> - <strong class="text-charcoal">{{ $locks->lastItem() }}</strong> trong <strong class="text-charcoal">{{ $locks->total() }}</strong> khóa
                </span>
                <div>
                    {{ $locks->links() }}
                </div>
            </div>
        @endif
    </div>
</div>

<script>
function switchAuditTab(tab) {
    const logsPane = document.getElementById('tabLogsPane');
    const locksPane = document.getElementById('tabLocksPane');
    const btnLogs = document.getElementById('btnTabLogs');
    const btnLocks = document.getElementById('btnTabLocks');

    if (tab === 'logs') {
        logsPane.classList.remove('hidden');
        locksPane.classList.add('hidden');
        btnLogs.className = 'pb-3 border-b-2 font-title font-bold text-xs transition-colors flex items-center gap-2 border-clay text-clay';
        btnLocks.className = 'pb-3 border-b-2 font-title font-bold text-xs transition-colors flex items-center gap-2 border-transparent text-charcoallight hover:text-charcoal';
    } else {
        locksPane.classList.remove('hidden');
        logsPane.classList.add('hidden');
        btnLocks.className = 'pb-3 border-b-2 font-title font-bold text-xs transition-colors flex items-center gap-2 border-clay text-clay';
        btnLogs.className = 'pb-3 border-b-2 font-title font-bold text-xs transition-colors flex items-center gap-2 border-transparent text-charcoallight hover:text-charcoal';
    }
}
</script>
@endsection
