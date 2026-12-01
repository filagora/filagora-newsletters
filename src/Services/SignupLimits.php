<?php

declare(strict_types=1);

namespace Filagora\Newsletters\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

/**
 * How many confirmation mails the public signup form may send: to one address, and in all. The
 * limit on one client is the route's own (`newsletter-signup`).
 */
class SignupLimits
{
    private const HOUR = 3600;

    private const DAY = 86400;

    /**
     * Counts one confirmation to this address and answers whether it may be sent.
     */
    public function allowConfirmation(string $email): bool
    {
        $address = hash('sha256', $this->mailbox($email));

        // In this order, so that a request already refused for its address uses up nothing more.
        if (! $this->within("newsletter-confirm:hour:{$address}", 'per_address_hour', self::HOUR)
            || ! $this->within("newsletter-confirm:day:{$address}", 'per_address_day', self::DAY)) {
            return false;
        }

        if (! $this->within('newsletter-confirm:total', 'total_hour', self::HOUR)) {
            if (RateLimiter::attempt('newsletter-confirm:total-warned', 1, fn (): bool => true, self::HOUR)) {
                Log::warning('The newsletter signup form reached its hourly total of confirmation mails; further ones are not sent.');
            }

            return false;
        }

        return true;
    }

    private function within(string $key, string $limit, int $seconds): bool
    {
        $max = (int) config("filagora-newsletters.signup_limits.{$limit}");

        return $max <= 0 || RateLimiter::hit($key, $seconds) <= $max;
    }

    /**
     * The inbox an address reaches, as far as can be told: without a `+tag` in its first part.
     */
    private function mailbox(string $email): string
    {
        return (string) preg_replace('/\+[^@]*@/', '@', mb_strtolower(trim($email)));
    }
}
