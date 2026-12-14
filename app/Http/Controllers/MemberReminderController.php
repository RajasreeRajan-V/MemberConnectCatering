<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Models\MemberReminder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MemberReminderController extends Controller
{
    public function index(Request $request)
    {
        $items = MemberReminder::where('user_id', $request->user()->id)
            ->orderBy('remind_at')
            ->get()
            ->map(fn ($r) => $this->formatReminder($r))
            ->values();

        return ApiResponse::success(['items' => $items], 'Reminders fetched');
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title'       => 'required|string|max:255',
            'notes'       => 'nullable|string',
            'remind_at'   => 'required|date',
            'repeat_type' => 'nullable|string|in:none,daily,weekly,monthly,yearly',
        ])->stopOnFirstFailure();

        if ($validator->fails()) {
            return ApiResponse::error($validator->errors()->first(), 422);
        }

        $reminder = MemberReminder::create([
            'user_id'      => $request->user()->id,
            'title'        => $request->title,
            'notes'        => $request->notes,
            'remind_at'    => Carbon::parse($request->remind_at),
            'repeat_type'  => $request->input('repeat_type', 'none'),
            'is_completed' => false,
        ]);

        return ApiResponse::success($this->formatReminder($reminder), 'Reminder created');
    }

    public function update(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id'           => 'required|integer',
            'title'        => 'required|string|max:255',
            'notes'        => 'nullable|string',
            'remind_at'    => 'required|date',
            'repeat_type'  => 'nullable|string|in:none,daily,weekly,monthly,yearly',
            'is_completed' => 'nullable|in:0,1,true,false',
        ])->stopOnFirstFailure();

        if ($validator->fails()) {
            return ApiResponse::error($validator->errors()->first(), 422);
        }

        $reminder = MemberReminder::where('id', $request->id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$reminder) {
            return ApiResponse::error('Reminder not found.', 404);
        }

        $reminder->update([
            'title'        => $request->title,
            'notes'        => $request->notes ?? $reminder->notes,
            'remind_at'    => Carbon::parse($request->remind_at),
            'repeat_type'  => $request->input('repeat_type', $reminder->repeat_type),
            'is_completed' => $request->has('is_completed')
                ? filter_var($request->is_completed, FILTER_VALIDATE_BOOLEAN)
                : $reminder->is_completed,
        ]);

        return ApiResponse::success($this->formatReminder($reminder->fresh()), 'Reminder updated');
    }

    public function destroy(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'id' => 'required|integer',
        ])->stopOnFirstFailure();

        if ($validator->fails()) {
            return ApiResponse::error($validator->errors()->first(), 422);
        }

        $reminder = MemberReminder::where('id', $request->id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$reminder) {
            return ApiResponse::error('Reminder not found.', 404);
        }

        $deletedId = (string) $reminder->id;
        $reminder->delete();

        return ApiResponse::success(['deleted_id' => $deletedId], 'Reminder deleted');
    }

    private function formatReminder(MemberReminder $r): array
    {
        return [
            'id'           => (string) $r->id,
            'title'        => $r->title,
            'notes'        => (string) ($r->notes ?? ''),
            'remind_at'    => $r->remind_at ? $r->remind_at->format('Y-m-d H:i:s') : '',
            'repeat_type'  => (string) ($r->repeat_type ?? 'none'),
            'is_completed' => $r->is_completed ? '1' : '0',
            'created_at'   => $r->created_at ? $r->created_at->format('Y-m-d H:i:s') : '',
        ];
    }
}
