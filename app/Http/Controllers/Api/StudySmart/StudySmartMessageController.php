<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\StudySmart;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\InboundMessage;
use App\Services\StudySmart\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Inbox of public enquiries and job applications, for content managers. */
class StudySmartMessageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = InboundMessage::query()->orderByDesc('created_at');
        if ($request->filled('kind')) {
            $query->where('kind', $request->string('kind'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $counts = InboundMessage::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return response()->json([
            'data' => $query->paginate(25),
            'counts' => [
                'new' => (int) ($counts['new'] ?? 0),
                'read' => (int) ($counts['read'] ?? 0),
                'replied' => (int) ($counts['replied'] ?? 0),
                'archived' => (int) ($counts['archived'] ?? 0),
            ],
        ]);
    }

    public function update(Request $request, InboundMessage $message): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(InboundMessage::STATUSES)],
            'admin_note' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ]);

        $before = $message->only(['status', 'admin_note']);
        $message->update($data);
        AuditLogger::record($request->user(), 'message.updated', $message, $this->changes($before, $message));

        return response()->json(['data' => $message->refresh()]);
    }

    public function destroy(Request $request, InboundMessage $message): JsonResponse
    {
        AuditLogger::record($request->user(), 'message.deleted', $message, ['email' => [$message->email, null]]);
        $message->delete();

        return response()->json(['message' => 'Message deleted.']);
    }

    /** @param  array<string, mixed>  $before */
    private function changes(array $before, InboundMessage $message): array
    {
        $changes = [];
        foreach ($before as $field => $old) {
            if ($old !== $message->{$field}) {
                $changes[$field] = [$old, $message->{$field}];
            }
        }

        return $changes;
    }
}
