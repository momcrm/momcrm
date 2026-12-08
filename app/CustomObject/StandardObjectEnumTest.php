<?php

declare(strict_types=1);

use App\Article\ArticleClassificationEnum;
use App\Article\ArticleEloquentModel;
use App\Asset\AssetEloquentModel;
use App\Contact\ContactEloquentModel;
use App\Contract\ContractEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomObject\StandardObjectEnum;
use App\Deal\DealEloquentModel;
use App\Invoice\InvoiceEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Location\LocationEloquentModel;
use App\Milestone\MilestoneEloquentModel;
use App\Project\ProjectEloquentModel;
use App\Service\ServiceEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Database\Eloquent\Model;

/**
 * One record of each built-in kind, in the owner's team, with what it should
 * be titled and where it should link.
 *
 * @return array{0: Model, 1: string, 2: string}
 */
function standardRecord(StandardObjectEnum $object, string $teamId): array
{
    $team = ['team_id' => $teamId];
    $customer = fn () => CustomerEloquentModel::factory()->create([...$team, 'name' => 'Acme']);

    return match ($object) {
        StandardObjectEnum::Ticket => [$record = TicketEloquentModel::factory()->create([...$team, 'number' => 12, 'title' => 'Printer offline']), '#12 Printer offline', route('tickets.show', $record->id)],
        StandardObjectEnum::Customer => [$record = $customer(), 'Acme', route('customers.show', $record->id)],
        StandardObjectEnum::Contact => [$record = ContactEloquentModel::factory()->create([...$team, 'customer_id' => $customer()->id, 'first_name' => 'Sam', 'last_name' => 'Lee']), 'Sam Lee', route('contacts.edit', $record->id)],
        StandardObjectEnum::Project => [$record = ProjectEloquentModel::factory()->create([...$team, 'name' => 'Refit']), 'Refit', route('projects.show', $record->id)],
        StandardObjectEnum::Asset => [$record = AssetEloquentModel::factory()->create([...$team, 'customer_id' => $customer()->id, 'name' => 'Reception PC']), 'Reception PC', route('assets.edit', $record->id)],
        StandardObjectEnum::Location => [$record = LocationEloquentModel::factory()->create([...$team, 'customer_id' => $customer()->id, 'name' => 'Head office']), 'Head office', route('locations.edit', $record->id)],
        StandardObjectEnum::Contract => [$record = ContractEloquentModel::factory()->create([...$team, 'customer_id' => $customerId = $customer()->id, 'title' => 'Managed services']), 'Managed services', route('customers.contracts', ['customer' => $customerId, 'contract' => $record->id])],
        StandardObjectEnum::Invoice => [$record = InvoiceEloquentModel::factory()->create([...$team, 'customer_id' => $customer()->id, 'number' => 42]), 'INV-0042', route('invoices.show', $record->id)],
        StandardObjectEnum::Milestone => [$record = MilestoneEloquentModel::factory()->create([...$team, 'project_id' => $projectId = ProjectEloquentModel::factory()->create($team)->id, 'name' => 'Go live']), 'Go live', route('projects.show', $projectId)],
        StandardObjectEnum::Service => [$record = ServiceEloquentModel::factory()->create([...$team, 'customer_id' => $customer()->id, 'name' => 'Managed IT']), 'Managed IT', route('services.show', $record->id)],
        StandardObjectEnum::Article => [$record = ArticleEloquentModel::factory()->create([...$team, 'title' => 'Reset a router']), 'Reset a router', route('articles.show', $record->id)],
        StandardObjectEnum::Lead => [$record = LeadEloquentModel::factory()->create([...$team, 'first_name' => 'Ada', 'last_name' => 'Byrne']), 'Ada Byrne', route('leads.show', $record->id)],
        StandardObjectEnum::Deal => [$record = DealEloquentModel::factory()->create([...$team, 'name' => 'Northwind website']), 'Northwind website', route('deals.show', $record->id)],
    };
}

it("finds, titles and links the team's records of every built-in kind, and names the kind", function (StandardObjectEnum $object): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    [$record, $title, $url] = standardRecord($object, $owner->current_team_id);
    [$foreign] = standardRecord($object, UserEloquentModel::factory()->withPersonalTeam()->create()->current_team_id);

    $found = $object->visibleQuery($owner->current_team_id, $owner->id)->whereKey($record->id)->sole();

    expect($object->title($found))->toBe($title)
        ->and($object->url($found))->toBe($url)
        ->and($object->visibleQuery($owner->current_team_id, $owner->id)->whereKey($foreign->id)->count())->toBe(0)
        ->and($object->label())->not->toBe('')
        ->and($object->labelSingular())->not->toBe('');
})->with(StandardObjectEnum::cases());

it('hides projects, and tickets and milestones in them, from someone who is not in a members-only project', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $outsider = UserEloquentModel::factory()->inTeam($teamId)->create();
    $insider = UserEloquentModel::factory()->inTeam($teamId)->create();
    $secret = ProjectEloquentModel::factory()->create(['team_id' => $teamId, 'visibility' => 'restricted']);
    $secret->members()->attach($insider->id);
    TicketEloquentModel::factory()->create(['team_id' => $teamId, 'project_id' => $secret->id]);
    MilestoneEloquentModel::factory()->create(['team_id' => $teamId, 'project_id' => $secret->id]);

    expect(StandardObjectEnum::Project->visibleQuery($teamId, $outsider->id)->count())->toBe(0)
        ->and(StandardObjectEnum::Milestone->visibleQuery($teamId, $outsider->id)->count())->toBe(0)
        ->and(StandardObjectEnum::Milestone->visibleQuery($teamId, $insider->id)->count())->toBe(1)
        ->and(StandardObjectEnum::Ticket->visibleQuery($teamId, $outsider->id)->count())->toBe(0)
        ->and(StandardObjectEnum::Project->visibleQuery($teamId, $insider->id)->count())->toBe(1)
        ->and(StandardObjectEnum::Ticket->visibleQuery($teamId, $insider->id)->count())->toBe(1);
});

it("hides articles above someone's role, and every article from someone outside the team", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $admin = UserEloquentModel::factory()->inTeam($teamId, TeamRoleEnum::Admin)->create();
    $member = UserEloquentModel::factory()->inTeam($teamId)->create();
    $stranger = UserEloquentModel::factory()->withPersonalTeam()->create();
    ArticleEloquentModel::factory()->create(['team_id' => $teamId]);
    ArticleEloquentModel::factory()->classified(ArticleClassificationEnum::Confidential)->create(['team_id' => $teamId]);
    ArticleEloquentModel::factory()->classified(ArticleClassificationEnum::StrictlyConfidential)->create(['team_id' => $teamId]);

    expect(StandardObjectEnum::Article->visibleQuery($teamId, $owner->id)->count())->toBe(3)
        ->and(StandardObjectEnum::Article->visibleQuery($teamId, $admin->id)->count())->toBe(2)
        ->and(StandardObjectEnum::Article->visibleQuery($teamId, $member->id)->count())->toBe(1)
        ->and(StandardObjectEnum::Article->visibleQuery($teamId, $stranger->id)->count())->toBe(0);
});

it('gives every built-in kind an icon and a list of its own fields', function (StandardObjectEnum $object): void {
    expect($object->icon())->not->toBe('')
        ->and($object->fields())->not->toBeEmpty()
        ->and($object->fields()[0])->toHaveKeys(['name', 'type']);
})->with(StandardObjectEnum::cases());
