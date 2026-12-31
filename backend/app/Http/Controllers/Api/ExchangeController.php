<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\ExchangeRequest;
use App\Models\TransactionAuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ExchangeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $query = ExchangeRequest::with([
            'requester:id,full_name',
            'receiver:id,full_name',
            'offeredBook:id,title,author,price',
            'requestedBook:id,title,author,price',
        ])->where(function ($q) use ($userId) {
            $q->where('requester_id', $userId)->orWhere('receiver_id', $userId);
        });

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where('exchange_code', 'like', "%{$q}%");
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $perPage = min((int) $request->input('per_page', 10), 50);
        $exchanges = $query->orderBy('id', 'desc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'Lấy danh sách yêu cầu trao đổi thành công',
            'data' => $exchanges,
        ]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $exchange = ExchangeRequest::with([
            'requester:id,full_name',
            'receiver:id,full_name',
            'offeredBook.primaryImage',
            'requestedBook.primaryImage',
        ])->find($id);

        if (!$exchange) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy yêu cầu trao đổi',
                'data' => null,
            ], 404);
        }

        $userId = (int) $request->user()->id;
        if ((int) $exchange->requester_id !== $userId && (int) $exchange->receiver_id !== $userId) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không có quyền xem yêu cầu trao đổi này',
                'data' => null,
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Lấy chi tiết yêu cầu trao đổi thành công',
            'data' => $exchange,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'offered_book_id' => 'required|integer|exists:books,id',
            'requested_book_id' => 'required|integer|exists:books,id|different:offered_book_id',
            'cash_difference' => 'nullable|numeric',
            'note' => 'nullable|string|max:500',
        ]);

        $requester = $request->user();
        $offeredBook = Book::find($validated['offered_book_id']);
        $requestedBook = Book::find($validated['requested_book_id']);

        if ($offeredBook->approval_status !== 'APPROVED' || $requestedBook->approval_status !== 'APPROVED') {
            return response()->json([
                'success' => false,
                'message' => 'Chỉ có thể trao đổi các sách đã được duyệt',
                'data' => null,
            ], 422);
        }

        if (!in_array($offeredBook->listing_type, ['EXCHANGE', 'BOTH'], true) || !in_array($requestedBook->listing_type, ['EXCHANGE', 'BOTH'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Sách được chọn không hỗ trợ hình thức trao đổi',
                'data' => null,
            ], 422);
        }

        if ((int) $offeredBook->owner_id !== (int) $requester->id) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn chỉ có thể dùng sách của chính mình để đề nghị trao đổi',
                'data' => null,
            ], 422);
        }

        if ((int) $requestedBook->owner_id === (int) $requester->id) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không thể trao đổi với sách của chính mình',
                'data' => null,
            ], 422);
        }

        $duplicate = ExchangeRequest::where('requester_id', $requester->id)
            ->where('offered_book_id', $offeredBook->id)
            ->where('requested_book_id', $requestedBook->id)
            ->where('status', 'PENDING')
            ->exists();

        if ($duplicate) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn đã gửi yêu cầu trao đổi tương tự và đang chờ phản hồi',
                'data' => null,
            ], 422);
        }

        $exchange = DB::transaction(function () use ($requester, $offeredBook, $requestedBook, $validated) {
            $exchange = ExchangeRequest::create([
                'exchange_code' => 'EXC-' . strtoupper(Str::random(8)),
                'requester_id' => $requester->id,
                'receiver_id' => $requestedBook->owner_id,
                'offered_book_id' => $offeredBook->id,
                'requested_book_id' => $requestedBook->id,
                'cash_difference' => $validated['cash_difference'] ?? 0,
                'status' => 'PENDING',
                'requester_confirmed' => true,
                'receiver_confirmed' => false,
                'note' => $validated['note'] ?? null,
            ]);

            TransactionAuditLog::create([
                'actor_id' => $requester->id,
                'action_type' => 'EXCHANGE_CREATED',
                'entity_type' => 'EXCHANGE',
                'entity_id' => $exchange->id,
                'old_value' => null,
                'new_value' => json_encode(['status' => 'PENDING']),
                'created_at' => now(),
            ]);

            return $exchange;
        });

        return response()->json([
            'success' => true,
            'message' => 'Gửi yêu cầu trao đổi thành công',
            'data' => $exchange->load(['requester:id,full_name', 'receiver:id,full_name', 'offeredBook', 'requestedBook']),
        ], 201);
    }

    public function accept(Request $request, string $id): JsonResponse
    {
        return $this->updateExchangeStatus($request, $id, 'ACCEPTED', 'receiver');
    }

    public function reject(Request $request, string $id): JsonResponse
    {
        return $this->updateExchangeStatus($request, $id, 'REJECTED', 'receiver');
    }

    public function cancel(Request $request, string $id): JsonResponse
    {
        return $this->updateExchangeStatus($request, $id, 'CANCELLED', 'requester');
    }

    public function complete(Request $request, string $id): JsonResponse
    {
        $exchange = ExchangeRequest::find($id);
        if (!$exchange) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy yêu cầu trao đổi', 'data' => null], 404);
        }

        $userId = (int) $request->user()->id;
        if ($userId !== (int) $exchange->requester_id && $userId !== (int) $exchange->receiver_id) {
            return response()->json(['success' => false, 'message' => 'Bạn không có quyền hoàn thành yêu cầu trao đổi này', 'data' => null], 403);
        }

        if ($exchange->status !== 'ACCEPTED') {
            return response()->json(['success' => false, 'message' => 'Chỉ có thể hoàn thành yêu cầu trao đổi đã được chấp nhận', 'data' => null], 422);
        }

        DB::transaction(function () use ($exchange, $userId) {
            $oldStatus = $exchange->status;
            $exchange->update([
                'status' => 'COMPLETED',
                'requester_confirmed' => true,
                'receiver_confirmed' => true,
            ]);

            TransactionAuditLog::create([
                'actor_id' => $userId,
                'action_type' => 'EXCHANGE_COMPLETED',
                'entity_type' => 'EXCHANGE',
                'entity_id' => $exchange->id,
                'old_value' => json_encode(['status' => $oldStatus]),
                'new_value' => json_encode(['status' => 'COMPLETED']),
                'created_at' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Đã hoàn thành trao đổi sách',
            'data' => $exchange->fresh(),
        ]);
    }

    private function updateExchangeStatus(Request $request, string $id, string $newStatus, string $actorRole): JsonResponse
    {
        $exchange = ExchangeRequest::find($id);
        if (!$exchange) {
            return response()->json(['success' => false, 'message' => 'Không tìm thấy yêu cầu trao đổi', 'data' => null], 404);
        }

        $userId = (int) $request->user()->id;
        $allowedId = $actorRole === 'receiver' ? (int) $exchange->receiver_id : (int) $exchange->requester_id;

        if ($userId !== $allowedId) {
            return response()->json(['success' => false, 'message' => 'Bạn không có quyền thực hiện thao tác này', 'data' => null], 403);
        }

        if ($exchange->status !== 'PENDING') {
            return response()->json(['success' => false, 'message' => 'Yêu cầu trao đổi không còn ở trạng thái chờ phản hồi', 'data' => null], 422);
        }

        DB::transaction(function () use ($exchange, $newStatus, $actorRole, $userId) {
            $oldStatus = $exchange->status;
            $payload = ['status' => $newStatus];
            if ($actorRole === 'receiver' && $newStatus === 'ACCEPTED') {
                $payload['receiver_confirmed'] = true;
            }
            $exchange->update($payload);

            TransactionAuditLog::create([
                'actor_id' => $userId,
                'action_type' => 'EXCHANGE_' . $newStatus,
                'entity_type' => 'EXCHANGE',
                'entity_id' => $exchange->id,
                'old_value' => json_encode(['status' => $oldStatus]),
                'new_value' => json_encode(['status' => $newStatus]),
                'created_at' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật trạng thái trao đổi thành công',
            'data' => $exchange->fresh(),
        ]);
    }
}
