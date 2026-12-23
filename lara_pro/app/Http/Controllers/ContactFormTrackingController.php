<?php

namespace App\Http\Controllers;

use App\Models\ContactFormSession;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Receives the contact form's progress reports. Each report is a full snapshot of the visit
 * so far, merged so values only move forward: a repeated, late or out-of-order report can
 * never undo progress. Field names are accepted from a fixed list; field values never arrive.
 */
class ContactFormTrackingController extends Controller
{
    public function store(Request $request): Response
    {
        $fields = array_keys(ContactFormSession::FIELDS);

        // A rejected report is dropped quietly: redirecting with errors would flash them
        // into the visitor's session and onto the form they are filling in.
        $validator = Validator::make($request->all(), [
            'id' => ['required', 'uuid'],
            'started' => ['nullable', 'boolean'],
            'section' => ['nullable', 'integer', 'between:0,4'],
            'last_field' => ['nullable', Rule::in($fields)],
            'completed' => ['nullable', 'array', 'max:'.count($fields)],
            'completed.*' => [Rule::in($fields)],
            'errors' => ['nullable', 'array', 'max:'.count($fields)],
            'errors.*' => ['integer', 'between:0,50'],
            'attempts' => ['nullable', 'integer', 'between:0,50'],
            'seconds' => ['nullable', 'integer', 'between:0,7200'],
        ]);

        if ($validator->fails()) {
            return response()->noContent();
        }

        $data = $validator->validated();

        $session = ContactFormSession::query()
            ->where('uuid', $data['id'])
            ->whereNull('submitted_at')
            ->where('created_at', '>=', now()->subDay())
            ->first();

        // A row belongs to the browser session that opened it. Unknown ids get the same empty
        // answer as known ones, so the endpoint cannot be used to probe for them.
        $visitorHash = $request->hasSession() ? hash_hmac('sha256', $request->session()->getId(), (string) config('app.key')) : null;

        if (! $session || ($session->visitor_hash && ! hash_equals($session->visitor_hash, (string) $visitorHash))) {
            return response()->noContent();
        }

        $completed = collect($session->fields_completed ?? [])->merge($data['completed'] ?? [])->unique();
        $errors = $session->error_counts ?? [];

        foreach ($data['errors'] ?? [] as $field => $count) {
            if (in_array($field, $fields, true)) {
                $errors[$field] = max((int) ($errors[$field] ?? 0), (int) $count);
            }
        }

        $session->forceFill([
            'started_at' => $session->started_at ?? (! empty($data['started']) ? now() : null),
            'furthest_section' => max($session->furthest_section, (int) ($data['section'] ?? 0)),
            'last_field' => $data['last_field'] ?? $session->last_field,
            // Keep page order so reports read naturally.
            'fields_completed' => array_values(array_filter($fields, fn (string $field): bool => $completed->contains($field))) ?: null,
            'error_counts' => array_filter($errors) ?: null,
            'submit_attempts' => max($session->submit_attempts, (int) ($data['attempts'] ?? 0)),
            'seconds_on_form' => max((int) $session->seconds_on_form, (int) ($data['seconds'] ?? 0)) ?: null,
        ])->save();

        return response()->noContent();
    }
}
