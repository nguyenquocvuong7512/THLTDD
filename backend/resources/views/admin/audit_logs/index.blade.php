@extends('layouts.admin')

@section('title', 'Nhật Ký Hoạt Động & Giữ Chỗ Sách')
@section('page-title', 'Nhật Ký Hoạt Động & Giữ Chỗ Sách')
@section('page-subtitle', 'Theo dõi lịch sử giao dịch mua bán, trao đổi và trạng thái giữ chỗ sách tại tiệm')

@section('content')
<!-- Tabs Chuyển Đổi: Nhật Ký vs Sách Đang Giữ Chỗ -->
<div class="bg-warmwhite rounded-2xl border border-warmborder shadow-sm overflow-hidden mb-6">
    <!-- Tab Navigation -->
    <div class="border-b border-warmborder bg-cream/30 px-6 pt-3 flex items-center gap-4">
        <button type="button" onclick="switchAuditTab('logs')" id="btnTabLogs" 
            class="pb-3 border-b-2 font-title font-bold text-xs transition-colors flex items-center gap-2 border-clay text-clay">
            <i data-lucide="file-text" class="w-4 h-4"></i>
            <span>Nhật Ký Giao Dịch</span>
            <span class="px-2 py-0.2 rounded-full text-[10px] bg-clay-light text-clay font-mono">{{ $logs->total() }}</span>
        </button>
        <button type="button" onclick="switchAuditTab('locks')" id="btnTabLocks" 
            class="pb-3 border-b-2 font-title font-bold text-xs transition-colors flex items-center gap-2 border-transparent text-charcoallight hover:text-charcoal">
            <i data-lucide="lock" class="w-4 h-4"></i>
            <span>Sách Đang Giữ Chỗ</span>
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
