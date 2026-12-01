<?php

declare(strict_types=1);

use Filagora\Newsletters\Enums\NewsletterSubscriberStatus;
use Filagora\Newsletters\Filament\Resources\NewsletterBlocks\Pages\CreateNewsletterBlock;
use Filagora\Newsletters\Filament\Resources\Newsletters\NewsletterResource;
use Filagora\Newsletters\Filament\Resources\Newsletters\Pages\CreateNewsletter;
use Filagora\Newsletters\Filament\Resources\NewsletterSubscribers\Pages\ListNewsletterSubscribers;
use Filagora\Newsletters\Mail\CampaignMail;
use Filagora\Newsletters\Models\Newsletter;
use Filagora\Newsletters\Models\NewsletterBlock;
use Filagora\Newsletters\Models\NewsletterSubscriber;
use Filagora\Newsletters\Services\ContentRenderer;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

const UNWANTED = '<p>Safe words</p><img src="https://example.test/a.png" onerror="alert(1)"><script>alert(2)</script>'
    .'<a href="javascript:alert(3)">bad link</a><iframe src="https://example.test/frame"></iframe><form action="https://example.test"><input name="x"></form>';

function assertCleaned(string $html): void
{
    expect($html)->toContain('Safe words');
    assertNothingUnwanted($html);
}

/** Some versions of the editor drop such a node whole, words and all. */
function assertNothingUnwanted(string $html): void
{
    expect($html)->not->toContain('onerror')
        ->not->toContain('<script')
        ->not->toContain('javascript:')
        ->not->toContain('<iframe')
        ->not->toContain('<form')
        ->not->toContain('<input');
}

/** An editor document carrying markup as is. */
function editorDocument(string $html): array
{
    return ['type' => 'doc', 'content' => [['type' => 'rawHtmlMergeTag', 'html' => $html]]];
}

it('keeps only email markup in a campaign saved from the editor', function () {
    newsletterManager();

    $component = Livewire::test(CreateNewsletter::class)->fillForm([
        'title' => 'T', 'subject' => 'S', 'content_blocks' => [['type' => 'text', 'heading' => 'H', 'body_html' => '<p>start</p>']],
    ]);
    $key = array_key_first($component->get('data.content_blocks'));
    $component->set("data.content_blocks.{$key}.body_html", editorDocument(UNWANTED))->call('create')->assertHasNoFormErrors();

    $newsletter = Newsletter::firstOrFail();

    assertNothingUnwanted((string) collect($newsletter->content_blocks)->firstWhere('type', 'text')['body_html']);
    assertNothingUnwanted($newsletter->body_html);
});

it('keeps only email markup in a library block saved from the editor', function () {
    newsletterManager();

    $component = Livewire::test(CreateNewsletterBlock::class)->fillForm(['name' => 'B', 'key' => 'b', 'type' => 'text', 'content' => ['body_html' => '<p>start</p>']]);
    $component->set('data.content.body_html', editorDocument(UNWANTED))->call('create')->assertHasNoFormErrors();

    assertNothingUnwanted((string) NewsletterBlock::where('key', 'b')->firstOrFail()->content['body_html']);
});

it('cleans what was already stored when it renders it', function () {
    newsletterManager();
    $block = NewsletterBlock::create(['name' => 'B', 'key' => 'b', 'type' => 'text', 'content' => [], 'is_active' => true]);
    $newsletter = Newsletter::create(['title' => 'T', 'subject' => 'S', 'body_html' => '', 'content_blocks' => [
        ['type' => 'text', 'body_html' => '<p>x</p>'],
        ['type' => 'reusable', 'newsletter_block_id' => $block->id],
        ['type' => 'button', 'button_label' => 'Go', 'button_url' => 'javascript:alert(4)'],
    ]]);
    // Written around the model, as rows from before this check are.
    DB::table($newsletter->getTable())->where('id', $newsletter->id)->update(['content_blocks' => json_encode([
        ['type' => 'text', 'body_html' => UNWANTED],
        ['type' => 'reusable', 'newsletter_block_id' => $block->id],
        ['type' => 'button', 'button_label' => 'Go', 'button_url' => 'javascript:alert(4)'],
    ])]);
    DB::table($block->getTable())->where('id', $block->id)->update(['content' => json_encode(['body_html' => UNWANTED])]);

    $renderer = app(ContentRenderer::class);

    assertCleaned($renderer->htmlFromBlocks($newsletter->refresh()->content_blocks));
    assertCleaned($renderer->renderHtml($newsletter));
    assertCleaned((new CampaignMail($newsletter, 'https://example.test/u'))->render());
});

it('keeps the formatting the editor offers', function () {
    $html = '<h2 style="text-align: center">Title</h2>'
        .'<p><strong>b</strong> <em>i</em> <u>u</u> <s>s</s> <mark>m</mark> <small>sm</small> x<sup>2</sup><sub>1</sub></p>'
        .'<p><span data-color="red" class="color" style="--color: #c00">red</span></p>'
        .'<ul><li><p>one</p></li></ul><ol start="3"><li><p>two</p></li></ol><blockquote><p>q</p></blockquote><pre><code>c</code></pre><hr><p>a<br>b</p>'
        .'<table><tbody><tr><th colspan="2" rowspan="1"><p>h</p></th></tr><tr><td><p>d</p></td></tr></tbody></table>'
        .'<p><a href="https://example.test/page?a=1&amp;b=2" target="_blank" rel="noopener">link</a> <a href="mailto:team@example.test">mail</a> <a href="/relative">rel</a></p>'
        .'<p><a class="nl-tracked-link nl-tracked-link-id--0f8fad5b-d9cb-469f-a165-70867728950e nl-tracked-link--button" href="https://example.test/t">tracked</a></p>'
        .'<img src="https://example.test/a.png" alt="pic" width="200" height="100" style="max-width: 50%" data-id="abc">';

    $rendered = app(ContentRenderer::class)->htmlFromBlocks([['type' => 'text', 'body_html' => $html]]);

    foreach ([
        'style="text-align: center"', '<strong>b</strong>', '<em>i</em>', '<u>u</u>', '<s>s</s>', '<mark>m</mark>', '<small>sm</small>', '<sup>2</sup>', '<sub>1</sub>',
        'data-color="red"', '--color: #c00', '<ol start="3">', '<blockquote>', '<pre><code>c</code></pre>', '<hr', 'colspan="2"',
        'href="https://example.test/page?a=1&amp;b=2"', 'target="_blank"', 'href="mailto:', 'href="/relative"',
        'nl-tracked-link-id--0f8fad5b-d9cb-469f-a165-70867728950e', 'nl-tracked-link--button',
        'src="https://example.test/a.png"', 'width="200"', 'data-id="abc"', 'max-width: 50%',
    ] as $kept) {
        expect($rendered)->toContain($kept);
    }
});

it('keeps long text whole', function () {
    $rendered = app(ContentRenderer::class)->htmlFromBlocks([['type' => 'text', 'body_html' => '<p>'.str_repeat('word ', 20000).'the end</p>']]);

    expect($rendered)->toContain('the end');
});

it('writes readable text for the plain version of the mail', function () {
    $newsletter = Newsletter::create(['title' => 'T', 'subject' => 'S', 'body_html' => '', 'content_blocks' => [
        ['type' => 'text', 'heading' => "Kim's news", 'body_html' => '<p>Write to team@example.test, it\'s "free" &amp; open: a+b=c</p>'],
    ]]);

    $mail = new CampaignMail($newsletter, 'https://example.test/u');
    $mail->assertSeeInText("Kim's news");
    $mail->assertSeeInText('Write to team@example.test, it\'s "free" & open: a+b=c');
});

it('shows the preview in a sandbox', function () {
    newsletterManager();
    $newsletter = Newsletter::create(['title' => 'T', 'subject' => 'S', 'body_html' => '', 'content_blocks' => []]);

    $response = $this->get(route('newsletters.preview', $newsletter))->assertOk();

    expect($response->headers->get('Content-Security-Policy'))->toContain('sandbox')->toContain("script-src 'none'")
        ->not->toContain('allow-scripts')
        ->not->toContain('allow-same-origin');

    foreach (['edit', 'view'] as $page) {
        $html = $this->get(NewsletterResource::getUrl($page, ['record' => $newsletter]))->assertOk()->getContent();

        // The frame's markup reaches the page as HTML or inside the component's data, escaped.
        preg_match_all('/<iframe\b.*?<\\\\?\/iframe>/s', stripcslashes(html_entity_decode((string) $html)), $frames);
        expect($frames[0])->not->toBeEmpty();

        foreach ($frames[0] as $frame) {
            expect($frame)->toContain('sandbox')->not->toContain('allow-scripts');
        }
    }
});

/** @return list<list<string|null>> */
function csvRows(string $content): array
{
    $handle = fopen('php://memory', 'w+');
    fwrite($handle, $content);
    rewind($handle);
    $rows = [];

    while (($row = fgetcsv($handle, escape: '')) !== false) {
        $rows[] = $row;
    }

    return $rows;
}

dataset('formulas', [
    '=HYPERLINK("https://example.test","x")',
    '+1+1',
    '-2+3',
    '@SUM(A1)',
    "\t=1",
    "\r=1",
    'a\\",=1+1,\\"b',
]);

it('exports no cell a spreadsheet would run', function (string $name) {
    newsletterManager();
    $subscriber = NewsletterSubscriber::create(['email' => '=x@example.test', 'normalized_email' => '=x@example.test', 'name' => $name, 'status' => NewsletterSubscriberStatus::Subscribed, 'source' => 'public_signup']);

    $response = Livewire::test(ListNewsletterSubscribers::class)->selectTableRecords([$subscriber->id])->callAction(TestAction::make('bulk_export')->table()->bulk());
    $screen = base64_decode((string) data_get($response->effects, 'download.content'));

    $path = tempnam(sys_get_temp_dir(), 'nl');
    $this->artisan('filagora:newsletters:export-subscribers', ['path' => $path])->assertSuccessful();

    foreach ([csvRows($screen), csvRows((string) file_get_contents($path))] as $rows) {
        expect($rows)->toHaveCount(2)
            ->and(count($rows[1]))->toBe(count($rows[0]));

        foreach ($rows[1] as $cell) {
            expect((string) $cell)->not->toMatch('/^[=+\-@\t\r\n]/');
        }
    }

    unlink($path);
})->with('formulas');
