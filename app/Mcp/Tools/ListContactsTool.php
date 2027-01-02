<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Choice\ChoiceListEnum;
use App\Contact\Actions\FindContact;
use App\Contact\Contact;
use App\Mcp\WorkspaceNames;
use App\Shared\Types;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_contacts')]
#[Description('List the people at the team\'s companies, 25 at a time, by name unless told otherwise. Every filter is optional and they narrow each other.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class ListContactsTool extends AbstractTool
{
    /**
     * @var list<string>
     */
    private const array SORTS = ['name', 'created_at', 'updated_at'];

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->max(200)->description('Part of their name or email address, or of their company\'s name.'),
            'company_id' => $schema->string(),
            'role_id' => $schema->string()->description('A contact role id.'),
            'is_primary' => $schema->boolean()->description('Only main contacts, or only the others.'),
            'sort' => $schema->string()->enum(self::SORTS)->description('Defaults to name.'),
            'direction' => $schema->string()->enum(['asc', 'desc'])->description('Defaults to asc.'),
            'page' => $schema->integer()->min(1),
        ];
    }

    public function handle(Request $request): ResponseFactory
    {
        $request->validate([
            'query' => ['nullable', 'string', 'max:200'],
            'company_id' => ['nullable', 'uuid'],
            'role_id' => ['nullable', 'uuid'],
            'is_primary' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(self::SORTS)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'page' => self::PAGE_RULES,
        ]);

        $teamId = (string) $this->person($request)->current_team_id;
        $isPrimary = $request->get('is_primary');
        $contacts = FindContact::paginateForTeam(
            $teamId,
            search: Types::nullableString($request->get('query')),
            perPage: self::PER_PAGE,
            roleId: Types::nullableString($request->get('role_id')),
            isPrimary: $isPrimary === null ? null : (bool) $isPrimary,
            sort: Types::nullableString($request->get('sort')) ?? 'name',
            direction: self::directionAskedFor($request, 'asc'),
            customerId: Types::nullableString($request->get('company_id')),
            page: self::pageAskedFor($request),
        );
        $names = WorkspaceNames::forTeam($teamId, ChoiceListEnum::ContactRole);

        return self::listing('contacts', $contacts, fn (Contact $contact): array => self::item($contact, $contact->getCustomer()->toNullableData()?->getName()->toString(), $names));
    }

    /**
     * @return array<string, mixed>
     */
    public static function item(Contact $contact, ?string $companyName, WorkspaceNames $names): array
    {
        return [
            'id' => $contact->getId()->toString(),
            'name' => $contact->getFullName(),
            'email' => $contact->getEmail()->toNullableString(),
            'work_phone' => $contact->getWorkPhone()->toNullableString(),
            'mobile_phone' => $contact->getMobilePhone()->toNullableString(),
            'position' => $contact->getPosition()->toNullableString(),
            'is_primary' => $contact->getIsPrimary()->toBoolean(),
            'role' => $names->named($contact->getContactRoleId()->toNullableString()),
            'company' => self::linked($contact->getCustomerId()->toNullableString(), $companyName),
            'url' => route('contacts.edit', $contact->getId()->toString()),
        ];
    }
}
