<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\StudySmart;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\MailLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Operational views for administrators: the mail log. */
class StudySmartOpsAdminController extends Controller
{
    public function mailLogs(Request $request): JsonResponse
    {
        abort_unless($request->user()?->hasPermission('studysmart.audit.view'), 403, 'Only administrators can read the mail log.');
        $data = $request->validate([
            'status' => ['nullable', 'in:queued,sent,failed'],
            'template' => ['nullable', 'string', 'max:60'],
        ]);

        $logs = MailLog::query()
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($data['template'] ?? null, fn ($q, $t) => $q->where('template_key', $t))
            ->orderByDesc('id')->limit(200)->get();

        return response()->json(['data' => $logs]);
    }
}
