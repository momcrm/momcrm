<?php

declare(strict_types=1);

use App\TeamInvitation\Notifications\TeamInvitationNotification;
use Illuminate\Notifications\AnonymousNotifiable;

it('shows a team or inviter name as typed, so it cannot add a link to the email', function (): void {
    $notification = new TeamInvitationNotification(
        teamName: '[Your account is locked](https://evil.example/login)',
        inviterName: '![x](https://evil.example/pixel.png)',
        acceptUrl: 'https://momcrm.test/invitations/token',
    );

    $html = (string) $notification->toMail(new AnonymousNotifiable)->render();

    expect($html)
        ->not->toContain('href="https://evil.example/login"')
        ->not->toContain('src="https://evil.example/pixel.png"')
        ->toContain('[Your account is locked](https://evil.example/login)')
        ->toContain('href="https://momcrm.test/invitations/token"');
});
