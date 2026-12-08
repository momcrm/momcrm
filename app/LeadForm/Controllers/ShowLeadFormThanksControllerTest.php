<?php

declare(strict_types=1);

use App\LeadForm\LeadFormEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\get;

it("thanks whoever sent the form in the team's words, or plainly", function (?string $message, string $shown): void {
    $form = LeadFormEloquentModel::factory()->create(['thank_you_message' => $message]);

    get(route('lead-forms.thanks', $form->token))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('forms/lead')
            ->where('thankYou', $shown),
        );
})->with([
    "the team's" => ['Talk soon.', 'Talk soon.'],
    'plain' => [null, 'Thank you. We will be in touch soon.'],
]);

it('returns not found once the form is off', function (): void {
    $form = LeadFormEloquentModel::factory()->disabled()->create();

    get(route('lead-forms.thanks', $form->token))->assertNotFound();
});
