<?php

declare(strict_types=1);

use Filagora\Newsletters\Events\MailgunEvents;
use Filagora\Newsletters\Events\MailtrapEvents;
use Filagora\Newsletters\Models\Newsletter;
use Filagora\Newsletters\Models\NewsletterBlock;
use Filagora\Newsletters\Models\NewsletterEvent;
use Filagora\Newsletters\Models\NewsletterLinkClick;
use Filagora\Newsletters\Models\NewsletterSend;
use Filagora\Newsletters\Models\NewsletterSubscriber;

return [

    /*
    |--------------------------------------------------------------------------
    | Models
    |--------------------------------------------------------------------------
    |
    | The model classes the package uses. Point a key at a subclass of your own to swap it;
    | every relation and query follows.
    |
    */
    'models' => [
        'newsletter' => Newsletter::class,
        'block' => NewsletterBlock::class,
        'event' => NewsletterEvent::class,
        'link_click' => NewsletterLinkClick::class,
        'send' => NewsletterSend::class,
        'subscriber' => NewsletterSubscriber::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Name
    |--------------------------------------------------------------------------
    |
    | What the newsletter is called in the mail and the pages the package sends and shows
    | ("Confirm your :name subscription"). Hosts set their own, for example "Zen Cart newsletter".
    |
    */
    'name' => env('FILAGORA_NEWSLETTERS_NAME', 'newsletter'),

    /*
    |--------------------------------------------------------------------------
    | Consent
    |--------------------------------------------------------------------------
    |
    | The words a person agrees to are stored with their subscription, with a version label.
    | A null text uses the packaged sentence with the name above. Change the version whenever
    | the wording changes, so each subscriber's record says what they agreed to.
    |
    */
    'consent' => [
        'profile_text' => null,
        'profile_version' => 'profile-v1',
        'public_text' => null,
        'public_version' => 'public-v1',
    ],

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    |
    | The public signup page, the signed confirm and unsubscribe links. Off by default: turn it on
    | to have the package serve them (named newsletter.show, .store, .confirm and .unsubscribe),
    | or leave it off and serve your own. `views` name the pages, so a host can point them at its
    | own layout (`confirm` shows the button a confirmation link leads to). `signup_per_minute` limits the signup form per address.
    |
    | `signup` says whether new signups are taken, on the public page and from a member's profile.
    | Turn it off while no newsletter is being sent: the public page then sends the visitor to
    | `closed_redirect`, the form takes nothing, and a host should offer no opt-in of its own
    | (`Subscribers::signupsOpen()` answers it). The confirm, unsubscribe and click links stay, so
    | mail already sent keeps working, and people can still leave.
    |
    */
    'routes' => [
        'enabled' => false,
        'signup' => true,
        'closed_redirect' => '/',
        'prefix' => 'newsletter',
        'middleware' => ['web'],
        'signup_per_minute' => 5,
        'views' => [
            'show' => 'filagora-newsletters::show',
            'confirm' => 'filagora-newsletters::confirm',
            'confirmed' => 'filagora-newsletters::confirmed',
            'unsubscribed' => 'filagora-newsletters::unsubscribed',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Signup limits
    |--------------------------------------------------------------------------
    |
    | What the public signup form may do, so it cannot be used to fill someone's inbox: the
    | confirmation mails to one address (a `+tag` counts as the same address), the requests from
    | one client (an IPv6 /64 network counts as one), and the confirmation mails in all. A request
    | over an address limit or the total gets the same answer and sends nothing; one over the
    | client limit is refused (429). 0 turns a limit off. The counts are kept in the rate limiter's
    | cache.
    |
    */
    'signup_limits' => [
        'per_address_hour' => 1,
        'per_address_day' => 3,
        'per_client_hour' => 20,
        'total_hour' => (int) env('FILAGORA_NEWSLETTERS_SIGNUP_TOTAL_HOUR', 100),
    ],

    /*
    |--------------------------------------------------------------------------
    | Delivery
    |--------------------------------------------------------------------------
    |
    | `provider` names the Laravel mailer (config/mail.php) campaign mail goes through, and decides
    | which outbound tagging (Mailgun or Mailtrap variables) is attached so delivery events can be
    | matched to a send. Null uses the application's default mailer. It must name a mailer that
    | exists in config/mail.php. `campaign_daily_limit` caps how many recipient jobs are released per
    | day (the rest wait for tomorrow); zero or less releases none. `queue` names the queue the
    | recipient jobs use (null: the default queue).
    |
    */
    'delivery' => [
        'provider' => env('FILAGORA_NEWSLETTERS_DELIVERY_PROVIDER'),
        'campaign_daily_limit' => (int) env('FILAGORA_NEWSLETTERS_DAILY_LIMIT', 90),
        'queue' => env('FILAGORA_NEWSLETTERS_QUEUE'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Delivery events
    |--------------------------------------------------------------------------
    |
    | The class that reads each mail provider's webhook events, by provider name. The host serves
    | the webhook (and checks its signature) and passes the decoded event to
    | `DeliveryEvents::handle($provider, $event)`. Add a provider by naming a class that implements
    | `Contracts\EventHandler`.
    |
    */
    'events' => [
        'handlers' => [
            'mailgun' => MailgunEvents::class,
            'mailtrap' => MailtrapEvents::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Schedule
    |--------------------------------------------------------------------------
    |
    | When on, the package adds `filagora:newsletters:queue-scheduled` to the scheduler every
    | minute: it queues campaigns whose time has come and releases queued recipients up to the
    | daily limit. Turn it off if your application schedules the command itself.
    |
    */
    'schedule' => [
        'enabled' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Branding defaults
    |--------------------------------------------------------------------------
    |
    | What the shared header and footer say until an editor saves their own in the newsletter
    | settings (those are stored as settings and win over these).
    |
    */
    'branding' => [
        'brand_name' => 'Newsletter',
        'header_eyebrow' => 'Newsletter',
        'logo_alt' => '',
        'footer_text' => 'You are receiving this because you subscribed to the newsletter.',
        'manage_link_label' => 'Unsubscribe or manage newsletter signup',
    ],

    /*
    |--------------------------------------------------------------------------
    | Access
    |--------------------------------------------------------------------------
    |
    | The one ability behind every newsletter screen (campaigns, blocks, subscribers and
    | settings), and the access key it asks for. Remap the key to your own; the ability keeps its
    | name.
    |
    */
    'gates' => [
        'filagora.newsletters.manage' => 'filagora.newsletters.manage',
    ],

    /*
    |--------------------------------------------------------------------------
    | Campaign preview
    |--------------------------------------------------------------------------
    |
    | The page the campaign screens show in a frame and open in a new tab: the campaign as the email
    | will look (route newsletters.preview). It asks for the newsletter ability.
    |
    */
    'preview' => [
        'enabled' => true,
        'prefix' => 'staff/newsletters',
        'middleware' => ['web', 'auth'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Rich-text editor
    |--------------------------------------------------------------------------
    |
    | The editors for campaign text and text blocks always have the tracked-link button. A host
    | adds its own: `plugins` are classes implementing Filament's RichContentPlugin, and
    | `toolbar_buttons` the names of the buttons they provide.
    |
    */
    'editor' => [
        'plugins' => [],
        'toolbar_buttons' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Navigation group
    |--------------------------------------------------------------------------
    |
    | The Filament navigation group this package's resources are placed in.
    | `env()` is only ever used in config files, and config holds no closures.
    |
    */
    'navigation_group' => env('FILAGORA_NEWSLETTERS_NAVIGATION_GROUP', 'Newsletters'),

];
