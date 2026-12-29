<?php

declare(strict_types=1);

use App\Shared\BrandedMailMessage;
use Illuminate\Mail\Markdown;

it("carries the app's logo and name when no team sends it", function (): void {
    $html = (string) new BrandedMailMessage()->line('Welcome.')->render();

    expect($html)
        ->toContain(asset('apple-touch-icon.png'))
        ->toContain('© '.date('Y').' <a href="'.config('app.url').'"')
        ->not->toContain('Sent by');
});

it("puts the team's name in the header, footer and sign-off when a team sends it", function (): void {
    $html = (string) new BrandedMailMessage()->sentBy('Acme Support')->line('Your invoice is attached.')->render();

    expect($html)
        ->not->toContain(asset('apple-touch-icon.png'))
        ->toContain('Acme Support</td>')
        ->toContain('Sent by Acme Support with '.config('app.name'))
        ->toContain('Acme Support</p>');
});

it('shows the highlighted value under the greeting, in the HTML and the plain text', function (): void {
    $mail = new BrandedMailMessage()
        ->greeting('Your statement')
        ->highlight('Balance owing', 'A$875.00', '1 Oct 2026 to 25 Nov 2026')
        ->line('The statement is attached.');

    $text = (string) app(Markdown::class)->renderText('notifications::email', $mail->data());

    expect((string) $mail->render())
        ->toMatch('/Your statement<\/h1>\s*<table class="highlight"/')
        ->toContain('A$875.00</div>')
        ->toContain('1 Oct 2026 to 25 Nov 2026</div>')
        ->and($text)->toContain("Balance owing: A$875.00\n1 Oct 2026 to 25 Nov 2026");
});

it("shows a team's name as it was typed, so the name cannot put a link of its own in the email", function (): void {
    $html = (string) new BrandedMailMessage()->sentBy('Acme [Sign in again](https://evil.example)')->line('Your invoice is attached.')->render();

    expect($html)
        ->not->toContain('href="https://evil.example"')
        ->toContain('Sent by Acme [Sign in again](https://evil.example) with '.config('app.name'))
        ->toContain('Acme [Sign in again](https://evil.example)</p>');
});

it("shows the team's logo in place of its first letter when it has one", function (): void {
    $with = (string) new BrandedMailMessage()->sentBy('Acme Support', 'https://crm.test/team-logos/1?v=a')->line('Hello.')->render();
    $without = (string) new BrandedMailMessage()->sentBy('Acme Support')->line('Hello.')->render();

    expect($with)->toContain('src="https://crm.test/team-logos/1?v=a"')->toContain('Acme Support</td>')->not->toContain('class="monogram"')
        ->and($without)->toContain('class="monogram"')->not->toContain('class="team-logo"');
});

it("comes from the team by name, at the app's own address, when a team sends it", function (): void {
    config(['mail.from' => ['address' => 'hello@crm.test', 'name' => 'MomCRM']]);

    expect(new BrandedMailMessage()->sentBy('Acme Support')->from)->toBe(['hello@crm.test', 'Acme Support'])
        ->and(new BrandedMailMessage()->line('Welcome.')->from)->toBe([]);
});

it("puts the team's logo on white, so a dark one shows in a dark mail program", function (): void {
    $html = (string) new BrandedMailMessage()->sentBy('Acme Support', 'https://crm.test/team-logos/1?v=a')->line('Hello.')->render();

    expect($html)
        ->toMatch('/<img src="https:\/\/crm\.test\/team-logos\/1\?v=a"[^>]*style="[^"]*background-color: #ffffff/')
        ->toMatch('/prefers-color-scheme: dark.*\.team-logo \{\s*background-color: #ffffff !important;/s');
});
