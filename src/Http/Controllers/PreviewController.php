<?php

declare(strict_types=1);

namespace Filagora\Newsletters\Http\Controllers;

use Filagora\Newsletters\Mail\CampaignMail;
use Filagora\Newsletters\Services\DeliveryTransport;
use Filagora\Newsletters\Support\Gates;
use Filagora\Newsletters\Support\Models;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;

/**
 * Shows a campaign as the email will look, to staff who manage newsletters.
 */
class PreviewController extends Controller
{
    public function __invoke(string $newsletter, DeliveryTransport $transport): Response
    {
        abort_unless(Gate::allows(Gates::MANAGE), 403);

        $newsletter = Models::class('newsletter')::query()->findOrFail($newsletter);

        $html = (new CampaignMail(
            newsletter: $newsletter,
            unsubscribeUrl: route('newsletter.show'),
            preview: true,
            deliveryProvider: $transport->provider(),
        ))->render();

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            // The preview is the mail's own HTML on the staff's origin: show it, run nothing in it.
            'Content-Security-Policy' => "sandbox allow-popups allow-popups-to-escape-sandbox; script-src 'none'; object-src 'none'; base-uri 'none'",
        ]);
    }
}
