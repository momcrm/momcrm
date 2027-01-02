<?php

declare(strict_types=1);

use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\ListContactsTool;
use App\User\UserEloquentModel;

it('narrows by the filters, with the company of each', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $company = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Harbour Dental']);
    $main = ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $company->id, 'first_name' => 'Mia', 'last_name' => 'Wong', 'is_primary' => true]);
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $company->id, 'is_primary' => false]);
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => CustomerEloquentModel::factory()->create(['team_id' => $teamId])->id, 'is_primary' => true]);

    MomCrmServer::actingAs($user)->tool(ListContactsTool::class, ['company_id' => $company->id, 'is_primary' => true])
        ->assertOk()
        ->assertStructuredContentPaths([
            'total' => 1,
            'contacts.0.id' => $main->id,
            'contacts.0.name' => 'Mia Wong',
            'contacts.0.company' => ['id' => $company->id, 'name' => 'Harbour Dental'],
        ]);
});
