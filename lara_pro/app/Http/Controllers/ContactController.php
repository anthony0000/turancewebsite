<?php

namespace App\Http\Controllers;

use App\Mail\ContactMessageReceived;
use App\Models\ContactFormSession;
use App\Models\ContactMessage;
use App\Models\Lead;
use App\Support\ContactAttribution;
use App\Support\Locales;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use JsonException;
use Throwable;

class ContactController extends Controller
{
    public function show(Request $request): View
    {
        $serviceTopic = config('contact.service_topics.'.(string) $request->query('service'));
        $anniversaryPromo = app(\App\Support\AnniversaryPromotion::class)->current();

        $selectedTopic = in_array($serviceTopic, config('contact.topics', []), true) ? $serviceTopic : null;

        return view('contact', [
            'selectedTopic' => $selectedTopic,
            'formSessionId' => $this->formSessionFor($request, $selectedTopic),
            'contactContext' => Crypt::encryptString(json_encode([
                'issued_at' => now()->timestamp,
                'nonce' => Str::random(32),
            ], JSON_THROW_ON_ERROR)),
            'promoClaimed' => ! empty($anniversaryPromo['is_active'])
                && filled($request->query('promo'))
                && hash_equals((string) ($anniversaryPromo['code'] ?? ''), (string) $request->query('promo')),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $formSession = $this->openFormSession($request->input('form_session'));

        try {
            return $this->handleSubmission($request, $formSession);
        } catch (ValidationException $exception) {
            try {
                $formSession?->recordServerErrors(array_keys($exception->errors()));
            } catch (Throwable $trackingException) {
                report($trackingException);
            }

            throw $exception;
        }
    }

    private function handleSubmission(Request $request, ?ContactFormSession $formSession): JsonResponse|RedirectResponse
    {
        if ($request->filled('company_fax')) {
            return $this->successResponse($request);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'topic' => ['required', 'string', Rule::in(config('contact.topics', []))],
            'promo_code' => ['nullable', 'string', 'max:80'],
            'biggest_challenge' => ['required', 'string', 'min:10', 'max:5000'],
            'problem_duration' => ['required', 'string', 'max:255'],
            'previous_attempts' => ['required', 'string', 'max:5000'],
            'message' => ['nullable', 'string', 'max:5000'],
            'contact_context' => ['required', 'string', 'max:4096'],
            'company_fax' => ['nullable', 'string', 'max:0'],
            'cf-turnstile-response' => ['nullable', 'string', 'max:2048'],
        ]);

        $anniversaryPromo = app(\App\Support\AnniversaryPromotion::class)->current();
        $submittedPromoCode = trim((string) ($validated['promo_code'] ?? ''));

        if ($submittedPromoCode !== '') {
            if (empty($anniversaryPromo['is_active']) || ! hash_equals(
                strtoupper((string) ($anniversaryPromo['code'] ?? '')),
                strtoupper($submittedPromoCode),
            )) {
                throw ValidationException::withMessages([
                    'promo_code' => __('That promo code is not valid or the offer has ended.'),
                ]);
            }

            $validated['promo_code'] = strtoupper($submittedPromoCode);
            $validated['promo_discount_percent'] = $anniversaryPromo['discount_percent'];
        } else {
            $validated['promo_code'] = null;
            $validated['promo_discount_percent'] = null;
        }

        if (! $this->hasValidFormContext($validated['contact_context'])) {
            throw ValidationException::withMessages([
                'message' => __('Please refresh the page and try sending your enquiry again.'),
            ]);
        }

        if (! $this->passesTurnstile($request)) {
            throw ValidationException::withMessages([
                'cf-turnstile-response' => __('We could not verify this submission. Please try again.'),
            ]);
        }

        $deduplicationKey = 'contact-submission:'.hash('sha256', $validated['contact_context']);
        $deduplicationMinutes = max(1, (int) config('contact.security.deduplication_minutes', 15));

        if (! Cache::add($deduplicationKey, true, now()->addMinutes($deduplicationMinutes))) {
            return $this->successResponse($request);
        }

        unset(
            $validated['contact_context'],
            $validated['company_fax'],
            $validated['cf-turnstile-response'],
        );

        $messagePayload = [
            ...$validated,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 1000, ''),
        ];

        $storedInDatabase = false;

        try {
            $contactMessage = ContactMessage::create($messagePayload);
            $storedInDatabase = true;

            // Tracking and pipeline problems must never cost us the enquiry itself.
            try {
                $formSession?->forceFill([
                    'submitted_at' => now(),
                    'contact_message_id' => $contactMessage->id,
                    'started_at' => $formSession->started_at ?? now(),
                    'furthest_section' => 4,
                    'submit_attempts' => max(1, $formSession->submit_attempts),
                ])->save();
            } catch (Throwable $exception) {
                report($exception);
            }

            try {
                Lead::fromContactMessage($contactMessage);
            } catch (Throwable $exception) {
                report($exception);
            }
        } catch (Throwable $exception) {
            report($exception);

            $contactMessage = new ContactMessage($messagePayload);
            $contactMessage->created_at = now();
            $contactMessage->updated_at = now();
        }

        $recipientAddress = config('contact.recipient.address');
        $mailDelivered = false;

        if (config('contact.delivery.enabled') && filled($recipientAddress)) {
            try {
                $pendingMail = Mail::to(new Address(
                    (string) $recipientAddress,
                    (string) config('contact.recipient.name')
                ));

                $mail = new ContactMessageReceived($contactMessage);

                if ($storedInDatabase && config('contact.delivery.queue')) {
                    $pendingMail->queue(
                        $mail->onQueue((string) config('contact.delivery.queue_name', 'emails'))
                    );
                } else {
                    $pendingMail->send($mail);
                }

                $mailDelivered = true;
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        if (! $storedInDatabase && ! $mailDelivered) {
            Cache::forget($deduplicationKey);

            $errorMessage = __('We could not send your message right now. Please try again in a moment.');

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message' => $errorMessage,
                ], 503);
            }

            return back()
                ->withErrors(['message' => $errorMessage])
                ->withInput();
        }

        return $this->successResponse($request);
    }

    /**
     * The tracking row for this view of the form. A form shown again after a validation error
     * keeps its row, so one attempt is one session. Admins, bots and the thank-you view are skipped.
     */
    private function formSessionFor(Request $request, ?string $selectedTopic): ?string
    {
        if (session('contact_success') || session(config('luxury-quotes.admin.session_key', 'luxury_quote_admin_authenticated'))) {
            return null;
        }

        try {
            if ($existing = $this->openFormSession($request->old('form_session'))) {
                return $existing->uuid;
            }

            [$device, $isBot] = ContactAttribution::device($request->userAgent());

            if ($isBot) {
                return null;
            }

            $attribution = ContactAttribution::current($request);

            return ContactFormSession::query()->create([
                'uuid' => (string) Str::uuid(),
                'visitor_hash' => $this->visitorHash($request),
                ...$attribution,
                'entry_path' => ContactAttribution::previousPage($request),
                'preselected_topic' => $selectedTopic,
                'device' => $device,
                'is_bot' => false,
            ])->uuid;
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    private function openFormSession(mixed $uuid): ?ContactFormSession
    {
        if (! is_string($uuid) || ! Str::isUuid($uuid)) {
            return null;
        }

        try {
            return ContactFormSession::query()
                ->where('uuid', $uuid)
                ->whereNull('submitted_at')
                ->where('created_at', '>=', now()->subDay())
                ->first();
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    private function visitorHash(Request $request): ?string
    {
        return $request->hasSession()
            ? hash_hmac('sha256', $request->session()->getId(), (string) config('app.key'))
            : null;
    }

    private function successResponse(Request $request): JsonResponse|RedirectResponse
    {
        $successMessage = (string) Locales::config(
            'contact.success_message',
            'Thanks for reaching out. We have received your message and will get back to you shortly.'
        );

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => $successMessage,
            ]);
        }

        return redirect(Locales::route('contact.show'))
            ->with('contact_success', $successMessage);
    }

    private function hasValidFormContext(string $encryptedContext): bool
    {
        try {
            $context = json_decode(
                Crypt::decryptString($encryptedContext),
                true,
                flags: JSON_THROW_ON_ERROR,
            );
        } catch (DecryptException|JsonException) {
            return false;
        }

        if (! is_array($context) || ! isset($context['issued_at'], $context['nonce'])) {
            return false;
        }

        $issuedAt = filter_var($context['issued_at'], FILTER_VALIDATE_INT);

        if ($issuedAt === false || ! is_string($context['nonce']) || strlen($context['nonce']) < 20) {
            return false;
        }

        $age = now()->timestamp - (int) $issuedAt;
        $minimumAge = max(0, (int) config('contact.security.minimum_form_seconds', 2));
        $maximumAge = max($minimumAge + 1, (int) config('contact.security.maximum_form_age_seconds', 7200));

        return $age >= $minimumAge && $age <= $maximumAge;
    }

    private function passesTurnstile(Request $request): bool
    {
        if (! config('contact.turnstile.enabled')) {
            return true;
        }

        $token = trim((string) $request->input('cf-turnstile-response'));
        $secret = trim((string) config('contact.turnstile.secret_key'));

        if ($token === '' || $secret === '') {
            return false;
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout(5)
                ->post((string) config('contact.turnstile.verify_url'), [
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $request->ip(),
                    'idempotency_key' => (string) Str::uuid(),
                ]);
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }

        if (! $response->successful() || ! $response->json('success')) {
            return false;
        }

        $expectedHostname = trim((string) config('contact.turnstile.hostname'));
        $responseHostname = trim((string) $response->json('hostname'));

        return $expectedHostname === ''
            || ($responseHostname !== '' && hash_equals($expectedHostname, $responseHostname));
    }
}
