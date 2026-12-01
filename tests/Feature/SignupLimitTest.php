<?php

declare(strict_types=1);

use Filagora\Newsletters\Models\NewsletterSubscriber;
use Filagora\Newsletters\Notifications\ConfirmSubscription;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

use function Pest\Laravel\withServerVariables;

function signUpFrom(string $email, string $ip = '203.0.113.1'): TestResponse
{
    return withServerVariables(['REMOTE_ADDR' => $ip])
        ->post(route('newsletter.store'), ['email' => $email, 'newsletter_consent' => '1']);
}

beforeEach(function () {
    Notification::fake();
});

it('sends one confirmation an hour to an address, wherever the request comes from, and answers the same', function () {
    signUpFrom('reader@example.test')->assertRedirect(route('newsletter.show'));

    signUpFrom(' READER@example.test ', '203.0.113.2')
        ->assertRedirect(route('newsletter.show'))
        ->assertSessionHas('newsletter_status', 'If that email can be subscribed, a confirmation link has been sent.');

    Notification::assertSentOnDemandTimes(ConfirmSubscription::class, 1);

    $this->travel(61)->minutes();
    signUpFrom('reader@example.test', '203.0.113.3');

    Notification::assertSentOnDemandTimes(ConfirmSubscription::class, 2);
});

it('counts a tagged form of an address as that address', function () {
    signUpFrom('reader@example.test');
    signUpFrom('reader+one@example.test', '203.0.113.2');
    signUpFrom('Reader+two@example.test', '203.0.113.3');

    Notification::assertSentOnDemandTimes(ConfirmSubscription::class, 1);
    expect(NewsletterSubscriber::count())->toBe(1);
});

it('sends an address no more than three confirmations a day', function () {
    foreach (range(1, 5) as $i) {
        signUpFrom('reader@example.test', "203.0.113.{$i}");
        $this->travel(61)->minutes();
    }

    Notification::assertSentOnDemandTimes(ConfirmSubscription::class, 3);
});

it('limits how many requests one client makes in an hour', function () {
    config(['filagora-newsletters.signup_limits.per_client_hour' => 3]);

    foreach (range(1, 3) as $i) {
        signUpFrom("r{$i}@example.test")->assertRedirect();
        $this->travel(2)->minutes();
    }

    signUpFrom('r4@example.test')->assertStatus(429);
    signUpFrom('r5@example.test', '203.0.113.2')->assertRedirect();
});

it('treats the addresses of one IPv6 network as one client', function () {
    config(['filagora-newsletters.signup_limits.per_client_hour' => 2]);

    signUpFrom('r1@example.test', '2001:db8:1:1::1')->assertRedirect();
    signUpFrom('r2@example.test', '2001:db8:1:1::2')->assertRedirect();
    signUpFrom('r3@example.test', '2001:db8:1:1:ffff::3')->assertStatus(429);
    signUpFrom('r4@example.test', '2001:db8:1:2::1')->assertRedirect();
});

it('stops sending and storing once the whole form has reached its hourly total, and answers the same', function () {
    config(['filagora-newsletters.signup_limits.total_hour' => 2]);

    foreach (range(1, 3) as $i) {
        signUpFrom("r{$i}@example.test", "203.0.113.{$i}")
            ->assertRedirect(route('newsletter.show'))
            ->assertSessionHas('newsletter_status', 'If that email can be subscribed, a confirmation link has been sent.');
    }

    Notification::assertSentOnDemandTimes(ConfirmSubscription::class, 2);
    expect(NewsletterSubscriber::count())->toBe(2);

    $this->travel(61)->minutes();
    signUpFrom('r3@example.test', '203.0.113.4');

    Notification::assertSentOnDemandTimes(ConfirmSubscription::class, 3);
});

it('lets a limit be turned off', function () {
    config(['filagora-newsletters.signup_limits.per_address_hour' => 0, 'filagora-newsletters.signup_limits.per_address_day' => 0]);

    foreach (range(1, 4) as $i) {
        signUpFrom('reader@example.test', "203.0.113.{$i}");
    }

    Notification::assertSentOnDemandTimes(ConfirmSubscription::class, 4);
});
