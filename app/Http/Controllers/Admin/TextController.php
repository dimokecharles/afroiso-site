<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\BankDetailsChanged;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\SimpleText;
use App\Support\SiteText;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class TextController extends Controller
{
    public function index(Request $request)
    {
        $groups = collect(config('texts.items'))
            ->filter(fn (array $item) => $this->mayEdit($request, $item))
            ->map(fn (array $item, string $key) => $item + ['key' => $key, 'changed' => SiteText::custom($key) !== null])
            ->groupBy('group');

        return view('admin.texts.index', [
            'groups' => $groups,
            'policiesPublished' => $this->policiesPublished(),
            'lockedByEnv' => (bool) config('afroiso.policies_published'),
        ]);
    }

    public function edit(Request $request, string $key)
    {
        $item = $this->item($request, $key);
        $value = SiteText::custom($key);

        // A policy that has never been edited starts from its built-in draft, so nobody has to retype it.
        if ($value === null) {
            $value = str_starts_with($key, 'policy.')
                ? SimpleText::fromHtml(view('pages.policies.'.substr($key, 7))->render())
                : $item['default'];
        }

        return view('admin.texts.form', ['key' => $key, 'item' => $item, 'value' => $value, 'changed' => SiteText::custom($key) !== null]);
    }

    public function update(Request $request, string $key)
    {
        $item = $this->item($request, $key);
        $before = SiteText::custom($key);

        if ($request->input('action') === 'reset') {
            SiteText::set($key, null);
            $this->record($key, $item, $before, null, $request);

            return redirect()->route('admin.texts.index')->with('status', $item['label'].' is back to its built-in wording.');
        }

        $rules = ['required', 'string', $item['kind'] === 'line' ? 'max:200' : 'max:60000'];
        if ($key === 'contact.email') {
            $rules[] = 'email';
        }
        if (str_starts_with($key, 'social.')) {
            $rules[] = 'url:http,https';
        }
        $data = $request->validate(['value' => $rules]);
        $value = $item['kind'] === 'line' ? trim(preg_replace('/\s+/', ' ', $data['value'])) : $data['value'];
        SiteText::set($key, $value);
        $this->record($key, $item, $before, $value, $request);

        return redirect()->route('admin.texts.index')->with('status', $item['label'].' saved.');
    }

    /** Show or hide the policy pages on the live website. */
    public function publish(Request $request)
    {
        $wasPublished = SiteText::custom('policies.published') === '1';
        SiteText::set('policies.published', $request->boolean('published') ? '1' : null);
        ActivityLog::note('Website text', $request->boolean('published') ? 'policies_published' : 'policies_unpublished', 'Privacy, refund and terms policies', ['published' => $wasPublished ? 'yes' : 'no'], ['published' => $request->boolean('published') ? 'yes' : 'no']);

        return back()->with('status', $request->boolean('published') ? 'The policies are now published.' : 'The policies are no longer published.');
    }

    private function item(Request $request, string $key): array
    {
        $item = config('texts.items')[$key] ?? null;
        abort_if($item === null, 404);
        abort_unless($this->mayEdit($request, $item), 403, 'Your role does not include this part of the admin panel.');

        return $item;
    }

    /** Some pieces of text, such as the bank details, can only be opened by roles that have the matching admin area. */
    private function mayEdit(Request $request, array $item): bool
    {
        return empty($item['area']) || $request->user()->canAccess($item['area']);
    }

    /** Keep a line in the activity log and, for the bank details, warn the directors by email. */
    private function record(string $key, array $item, ?string $before, ?string $after, Request $request): void
    {
        ActivityLog::note('Website text', $after === null ? 'reset' : 'updated', $item['label'], ['wording' => $before ?? '(built-in wording)'], ['wording' => $after ?? '(built-in wording)']);

        if ($key !== 'payments.bank_details') {
            return;
        }

        $person = $request->user();
        $recipients = User::where('role', 'admin')->where('is_active', true)->pluck('email')->merge(config('afroiso.alert_emails'))->unique()->values()->all();
        $what = $after === null ? 'Bank details reset to the built-in wording' : ($before === null ? 'Bank details added' : 'Bank details changed');

        foreach ($recipients as $email) {
            try {
                Mail::to($email)->send(new BankDetailsChanged($person->name, $person->roleLabel(), (string) $request->ip(), now()->format('j F Y, H:i'), $what, route('admin.activity.index', ['section' => 'Website text'])));
            } catch (\Throwable $e) {
                // A mail problem must never stop the change being recorded. The activity log still has it.
                report($e);
            }
        }
    }

    private function policiesPublished(): bool
    {
        return config('afroiso.policies_published') || SiteText::custom('policies.published') === '1';
    }
}
