<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\LoginEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * The activity log and the login history. Both can be read, filtered and exported here. Neither can be changed.
 */
class ActivityController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->filters($request);

        return view('admin.activity.index', [
            'entries' => $this->query($filters)->paginate(40)->withQueryString(),
            'filters' => $filters,
            'staff' => User::orderBy('name')->get(['id', 'name']),
            'sections' => ActivityLog::query()->distinct()->orderBy('section')->pluck('section'),
        ]);
    }

    public function export(Request $request)
    {
        $filters = $this->filters($request);
        $query = $this->query($filters);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            // The marker below makes Excel read names with accents correctly.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['When', 'Staff member', 'Role', 'Section', 'Action', 'Record', 'Old values', 'New values', 'IP address'], ',', '"', '');

            $query->chunk(500, function ($entries) use ($out) {
                foreach ($entries as $entry) {
                    fputcsv($out, array_map([$this, 'cell'], [
                        $entry->created_at?->format('Y-m-d H:i:s'), $entry->user_name, $entry->user_role, $entry->section, $entry->action,
                        $entry->subject_label, json_encode($entry->old_values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), json_encode($entry->new_values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $entry->ip_address,
                    ]), ',', '"', '');
                }
            });
            fclose($out);
        }, 'afroiso-activity-log-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function logins(Request $request)
    {
        $data = $request->validate(['email' => ['nullable', 'string', 'max:160'], 'result' => ['nullable', 'in:'.implode(',', array_keys(LoginEvent::RESULTS))]]);

        $events = LoginEvent::query()
            ->when($data['email'] ?? null, fn (Builder $query, string $email) => $query->where('email', 'like', '%'.$email.'%'))
            ->when($data['result'] ?? null, fn (Builder $query, string $result) => $query->where('result', $result))
            ->latest('created_at')->latest('id')
            ->paginate(40)->withQueryString();

        return view('admin.activity.logins', ['events' => $events, 'filters' => $data]);
    }

    /** @return array{user: ?int, section: ?string, from: ?string, to: ?string, action: ?string} */
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'user' => ['nullable', 'integer'],
            'section' => ['nullable', 'string', 'max:60'],
            'action' => ['nullable', 'in:created,updated,deleted'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        return ['user' => $data['user'] ?? null, 'section' => $data['section'] ?? null, 'action' => $data['action'] ?? null, 'from' => $data['from'] ?? null, 'to' => $data['to'] ?? null];
    }

    private function query(array $filters): Builder
    {
        return ActivityLog::query()
            ->when($filters['user'], fn (Builder $query, $id) => $query->where('user_id', $id))
            ->when($filters['section'], fn (Builder $query, $section) => $query->where('section', $section))
            ->when($filters['action'], fn (Builder $query, $action) => $query->where('action', $action))
            ->when($filters['from'], fn (Builder $query, $date) => $query->where('created_at', '>=', Carbon::parse($date)->startOfDay()))
            ->when($filters['to'], fn (Builder $query, $date) => $query->where('created_at', '<=', Carbon::parse($date)->endOfDay()))
            ->orderByDesc('created_at')->orderByDesc('id');
    }

    /** Stops a spreadsheet from treating text that starts with = + - or @ as a formula. */
    private function cell(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
