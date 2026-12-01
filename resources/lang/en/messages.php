<?php

declare(strict_types=1);

return [
    'consent' => 'I agree to receive the :name by email.',

    'confirm' => [
        'subject' => 'Confirm your :name subscription',
        'intro' => 'Please confirm that you want to receive the :name by email.',
        'action' => 'Confirm Newsletter Subscription',
        'ignore' => 'If you did not request this, you can ignore this email: nothing is sent unless you confirm.',
    ],

    'signup' => [
        'sent' => 'If that email can be subscribed, a confirmation link has been sent.',
    ],

    'page' => [
        'title' => 'Newsletter',
        'name' => 'Name',
        'email' => 'Email',
        'send_link' => 'Send Confirmation Link',
        'subscribed' => 'You are subscribed.',
        'not_subscribed' => 'You are not subscribed.',
        'confirm_title' => 'Confirm your subscription',
        'confirm_text' => 'Press the button to receive the :name by email.',
        'confirm_button' => 'Confirm subscription',
        'invalid_title' => 'This link is no longer valid',
        'invalid_text' => 'It may have been used already or replaced by a newer one, or the subscription has changed since. You can sign up again.',
        'confirmed_title' => 'Subscription confirmed.',
        'confirmed_text' => 'You are now subscribed to the :name.',
        'unsubscribed_title' => 'You are unsubscribed.',
        'unsubscribed_text' => 'This email address will no longer receive the :name.',
        'signup_again' => 'Newsletter Signup',
    ],

    'mail' => [
        'preview_subject' => '[Preview] ',
        'preview_notice' => 'Preview test send. This message has not been sent to newsletter subscribers.',
        'preview_text' => '[Preview test send]',
    ],

    'navigation_groups' => [
        'newsletters' => 'Newsletters',
    ],

    'subscribers' => [
        'navigation_label' => 'Subscribers',
    ],

    'blocks' => [
        'navigation_label' => 'Blocks',
    ],

    'newsletters' => [
        'navigation_label' => 'Newsletters',
    ],

    'settings' => [
        'navigation_label' => 'Settings',
        'title' => 'Newsletter Settings',
        'save' => 'Save settings',
        'asset_unavailable' => 'Selected asset preview is unavailable.',
    ],
];
