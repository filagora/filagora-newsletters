<?php

declare(strict_types=1);

use Filagora\Newsletters\Enums\NewsletterSubscriberStatus;
use Filagora\Newsletters\Models\NewsletterSubscriber;
use Filagora\Newsletters\Notifications\ConfirmSubscription;
use Filagora\Newsletters\Privacy\NewslettersDataContributor;
use Filagora\Newsletters\Services\Subscribers;
use Filagora\Newsletters\Tests\Support\TestUser;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

/**
 * Fills in the public form and returns the confirmation link that was mailed, and where to.
 *
 * @return array{0: string, 1: string}
 */
function requestLink(string $email, array $fields = []): array
{
    Notification::fake();
    test()->post(route('newsletter.store'), ['email' => $email, 'newsletter_consent' => '1', ...$fields])->assertRedirect();

    $link = $to = null;

    Notification::assertSentOnDemand(ConfirmSubscription::class, function (ConfirmSubscription $notification, array $channels, AnonymousNotifiable $notifiable) use (&$link, &$to): bool {
        $link = $notification->toMail($notifiable)->actionUrl;
        $to = $notifiable->routes['mail'];

        return true;
    });

    // The next request for the same address is allowed again.
    test()->travel(2)->hours();

    return [$link, $to];
}

function unsubscribedSubscriber(array $attributes = []): NewsletterSubscriber
{
    return NewsletterSubscriber::create([
        'email' => 'gone@example.test',
        'normalized_email' => 'gone@example.test',
        'suppression_hash' => app(Subscribers::class)->suppressionHash('gone@example.test'),
        'name' => 'Kept Name',
        'status' => NewsletterSubscriberStatus::Unsubscribed,
        'source' => 'profile',
        'unsubscribed_at' => now()->subYear(),
        'unsubscribe_reason' => 'signed_link',
        'consent_text' => 'Old words',
        'consent_version' => 'old-v1',
        'consent_ip' => '198.51.100.1',
        ...$attributes,
    ]);
}

it('changes nothing on an existing subscription until the request is confirmed', function () {
    $subscriber = unsubscribedSubscriber();
    $before = $subscriber->refresh()->getAttributes();

    [, $to] = requestLink('GONE@example.test', ['name' => 'Someone Else']);

    $after = $subscriber->refresh()->getAttributes();

    expect($to)->toBe('GONE@example.test')
        ->and(collect($after)->except(['metadata', 'updated_at'])->all())->toBe(collect($before)->except(['metadata', 'updated_at'])->all());
});

it('shows a button for the link and subscribes only when it is pressed', function () {
    $subscriber = unsubscribedSubscriber();
    [$link] = requestLink('gone@example.test', ['name' => 'New Name']);

    $this->get($link)->assertOk()->assertSee('method="post"', false)->assertSee('Confirm subscription');
    expect($subscriber->refresh()->status)->toBe(NewsletterSubscriberStatus::Unsubscribed);

    $this->post($link)->assertOk()->assertSee('Subscription confirmed.');
    $subscriber->refresh();

    expect($subscriber->status)->toBe(NewsletterSubscriberStatus::Subscribed)
        ->and($subscriber->suppression_hash)->toBeNull()
        ->and($subscriber->name)->toBe('New Name')
        ->and($subscriber->source)->toBe('public_signup')
        ->and($subscriber->consent_version)->toBe('public-v1')
        ->and($subscriber->consent_ip)->toBe('127.0.0.1')
        ->and($subscriber->confirmed_at)->not->toBeNull()
        ->and($subscriber->unsubscribed_at)->toBeNull()
        ->and($subscriber->unsubscribe_reason)->toBeNull();
});

it('refuses the button without the signature', function () {
    $subscriber = unsubscribedSubscriber();
    requestLink('gone@example.test');

    $this->post(route('newsletter.confirm.store', $subscriber))->assertForbidden();
});

it('works once', function () {
    $subscriber = unsubscribedSubscriber();
    [$link] = requestLink('gone@example.test');

    $this->post($link)->assertOk();
    app(Subscribers::class)->unsubscribe($subscriber->refresh());

    $this->get($link)->assertOk()->assertDontSee('method="post"', false)->assertSee('no longer valid');
    $this->post($link)->assertOk()->assertSee('no longer valid');

    expect($subscriber->refresh()->status)->toBe(NewsletterSubscriberStatus::Unsubscribed);
});

it('stops working after the person unsubscribes', function () {
    $subscriber = unsubscribedSubscriber();
    [$link] = requestLink('gone@example.test');

    $this->get(app(Subscribers::class)->signedUnsubscribeUrl($subscriber->refresh()))->assertOk();
    $this->post($link)->assertSee('no longer valid');

    expect($subscriber->refresh()->status)->toBe(NewsletterSubscriberStatus::Unsubscribed);
});

it('stops working after a bounce or a complaint', function (string $event) {
    [$link] = requestLink('new@example.test');
    $subscriber = NewsletterSubscriber::where('normalized_email', 'new@example.test')->firstOrFail();
    $subscriber->update(['status' => $event === 'bounce' ? NewsletterSubscriberStatus::Bounced : NewsletterSubscriberStatus::Complained]);

    $this->post($link)->assertSee('no longer valid');

    expect($subscriber->refresh()->isSendable())->toBeFalse();
})->with(['bounce', 'complaint']);

it('replaces the earlier link when a new one is sent', function () {
    unsubscribedSubscriber();
    [$first] = requestLink('gone@example.test');
    [$second] = requestLink('gone@example.test');

    $this->post($first)->assertSee('no longer valid');
    $this->post($second)->assertSee('Subscription confirmed.');
});

it('brings an erased address back only on confirmation', function () {
    $user = TestUser::make('Reader');
    app(Subscribers::class)->subscribeFromProfile($user);
    app(Subscribers::class)->anonymizeForErasure($user);
    $subscriber = NewsletterSubscriber::firstOrFail();

    [$link, $to] = requestLink($user->email);

    expect($to)->toBe($user->email)
        ->and($subscriber->refresh()->email)->toBe("erased-subscriber-{$subscriber->id}@anonymized.invalid")
        ->and($subscriber->suppression_hash)->not->toBeNull()
        ->and(app(Subscribers::class)->allFor($user)->modelKeys())->toBe([$subscriber->id]);

    $this->post($link)->assertSee('Subscription confirmed.');

    expect($subscriber->refresh()->email)->toBe($user->email)
        ->and($subscriber->suppression_hash)->toBeNull()
        ->and($subscriber->isSendable())->toBeTrue()
        ->and(NewsletterSubscriber::count())->toBe(1);
});

it('keeps the hash of an erased address when that address is erased again', function () {
    $user = TestUser::make('Reader');
    app(Subscribers::class)->subscribeFromProfile($user);
    app(Subscribers::class)->anonymizeForErasure($user);
    $hash = NewsletterSubscriber::firstOrFail()->suppression_hash;
    requestLink($user->email);

    app(Subscribers::class)->anonymizeForErasure($user);
    $subscriber = NewsletterSubscriber::firstOrFail();

    expect($subscriber->suppression_hash)->toBe($hash)
        ->and($subscriber->metadata)->toBeNull()
        ->and($subscriber->isSendable())->toBeFalse();
});

it('leaves no pending request behind after erasure, and keeps its code out of an export', function () {
    $user = TestUser::make('Reader');
    requestLink($user->email);

    $export = app(NewslettersDataContributor::class)->export($user);

    expect(data_get($export, 'subscriptions.0.metadata.signup'))->toBeArray()
        ->not->toHaveKey('nonce');

    app(Subscribers::class)->anonymizeForErasure($user);

    expect(NewsletterSubscriber::firstOrFail()->metadata)->toBeNull();
});

it('still confirms a pending subscriber from a link sent before requests were numbered', function () {
    $subscriber = NewsletterSubscriber::create(['email' => 'p@example.test', 'normalized_email' => 'p@example.test', 'status' => NewsletterSubscriberStatus::Pending, 'source' => 'public_signup']);
    $link = app(Subscribers::class)->signedConfirmationUrl($subscriber);

    $this->post($link)->assertSee('Subscription confirmed.');

    expect($subscriber->refresh()->isSendable())->toBeTrue();
});

it('offers no unsubscribe link in the confirmation, so opening every link cancels nothing', function () {
    Notification::fake();
    $this->post(route('newsletter.store'), ['email' => 'new@example.test', 'newsletter_consent' => '1']);

    Notification::assertSentOnDemand(ConfirmSubscription::class, function (ConfirmSubscription $notification, array $channels, object $notifiable): bool {
        $mail = $notification->toMail($notifiable);

        return ! str_contains((string) $mail->render(), '/unsubscribe/');
    });
});
