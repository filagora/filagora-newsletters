<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('filagora-newsletters::messages.page.'.($valid ? 'confirm_title' : 'invalid_title')) }}</title>
</head>
<body>
    <main>
        @if($valid)
            <h1>{{ __('filagora-newsletters::messages.page.confirm_title') }}</h1>
            <p>{{ __('filagora-newsletters::messages.page.confirm_text', ['name' => config('filagora-newsletters.name')]) }}</p>
            <form method="post" action="{{ $action }}">
                @csrf
                <button type="submit">{{ __('filagora-newsletters::messages.page.confirm_button') }}</button>
            </form>
        @else
            <h1>{{ __('filagora-newsletters::messages.page.invalid_title') }}</h1>
            <p>{{ __('filagora-newsletters::messages.page.invalid_text') }}</p>
            @if(app(\Filagora\Newsletters\Services\Subscribers::class)->signupsOpen())
                <p><a href="{{ route('newsletter.show') }}">{{ __('filagora-newsletters::messages.page.signup_again') }}</a></p>
            @endif
        @endif
    </main>
</body>
</html>
