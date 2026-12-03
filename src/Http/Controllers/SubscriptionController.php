<?php

declare(strict_types=1);

namespace Filagora\Newsletters\Http\Controllers;

use Filagora\Newsletters\Enums\NewsletterSubscriberStatus;
use Filagora\Newsletters\Models\NewsletterSubscriber;
use Filagora\Newsletters\Notifications\ConfirmSubscription;
use Filagora\Newsletters\Services\SignupLimits;
use Filagora\Newsletters\Services\Subscribers;
use Filagora\Newsletters\Support\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

/**
 * The public signup page and the signed confirm and unsubscribe links. A confirmation link only
 * shows a button; pressing it subscribes, so that something which opens links in mail does not.
 */
class SubscriptionController extends Controller
{
    public function __construct(private readonly Subscribers $subscribers) {}

    public function show(Request $request): View|RedirectResponse
    {
        if (! $this->subscribers->signupsOpen()) {
            return $this->closed();
        }

        $user = $request->user();

        return view((string) config('filagora-newsletters.routes.views.show'), [
            'newsletterSubscriber' => $user instanceof Model ? $this->subscribers->forUser($user) : null,
        ]);
    }

    public function store(Request $request, SignupLimits $limits): RedirectResponse
    {
        if (! $this->subscribers->signupsOpen()) {
            return $this->closed();
        }

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'newsletter_consent' => ['accepted'],
            'website' => ['nullable', 'prohibited'],
        ]);

        $email = trim((string) $validated['email']);

        // The answer is the same whether or not anything is sent.
        if ($this->subscribers->forEmail($email)?->status !== NewsletterSubscriberStatus::Subscribed && $limits->allowConfirmation($email)) {
            $subscriber = $this->subscribers->requestPublicSubscription(
                $email,
                isset($validated['name']) ? (string) $validated['name'] : null,
                $request->ip(),
                (string) $request->userAgent(),
            );

            Notification::route('mail', $email)->notify(new ConfirmSubscription($subscriber));
        }

        return redirect()->route('newsletter.show')
            ->with('newsletter_status', __('filagora-newsletters::messages.signup.sent'));
    }

    private function closed(): RedirectResponse
    {
        return redirect((string) config('filagora-newsletters.routes.closed_redirect', '/'));
    }

    public function confirm(Request $request, string $subscriber): View
    {
        $subscriber = $this->find($subscriber);

        return $this->confirmPage($request, $subscriber, $this->subscribers->canConfirm($subscriber, $this->requestCode($request)));
    }

    public function confirmStore(Request $request, string $subscriber): View
    {
        $subscriber = $this->find($subscriber);
        $confirmed = $this->subscribers->confirmRequest($subscriber, $this->requestCode($request));

        if ($confirmed === null) {
            return $this->confirmPage($request, $subscriber, false);
        }

        return view((string) config('filagora-newsletters.routes.views.confirmed'), ['subscriber' => $confirmed]);
    }

    public function unsubscribe(string $subscriber): View
    {
        $subscriber = $this->find($subscriber);
        $this->subscribers->unsubscribe($subscriber);

        return view((string) config('filagora-newsletters.routes.views.unsubscribed'), ['subscriber' => $subscriber]);
    }

    private function confirmPage(Request $request, NewsletterSubscriber $subscriber, bool $valid): View
    {
        // A host that lists its own views from before this page existed gets the packaged one.
        return view((string) config('filagora-newsletters.routes.views.confirm', 'filagora-newsletters::confirm'), [
            'subscriber' => $subscriber,
            'valid' => $valid,
            'action' => $request->fullUrl(),
        ]);
    }

    private function requestCode(Request $request): ?string
    {
        $code = $request->query('request');

        return is_string($code) ? $code : null;
    }

    /**
     * Resolved through the configured model class, so a swapped subscriber model is followed.
     */
    private function find(string $key): NewsletterSubscriber
    {
        /** @var NewsletterSubscriber */
        return Models::class('subscriber')::query()->findOrFail($key);
    }
}
