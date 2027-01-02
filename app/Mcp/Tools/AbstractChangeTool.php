<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\AiConnection\CurrentAiConnection;
use App\Shared\Types;
use App\Team\Actions\FindTeam;
use App\Ticket\Actions\FindTicket;
use App\Ticket\Exceptions\CouldNotFindTicket;
use App\User\UserEloquentModel;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request as HttpRequest;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Routing\Route;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A tool that changes something. An app only gets these when the person let it
 * make changes, and each goes through the form request the web app uses, so
 * the same access rules and checks apply.
 */
abstract class AbstractChangeTool extends AbstractTool
{
    /**
     * How tools take a ticket: by the number people quote, or by its id.
     *
     * @var array<string, list<string>>
     */
    private const array TICKET_RULES = [
        'number' => ['required_without:id', 'nullable', 'integer', 'min:1', 'max:2147483647'],
        'id' => ['required_without:number', 'nullable', 'uuid'],
    ];

    /**
     * Makes the change and says what it came to.
     *
     * @return array<string, mixed>
     */
    abstract protected function change(Request $request, UserEloquentModel $person): array;

    final public function shouldRegister(): bool
    {
        return CurrentAiConnection::of(request())->getCanWrite()->toBoolean();
    }

    final public function handle(Request $request): Response|ResponseFactory
    {
        $person = $this->person($request);

        if (FindTeam::byId((string) $person->current_team_id)->isSuspended()) {
            return Response::error(__('This workspace is suspended, so nothing in it can be changed.'));
        }

        try {
            return Response::structured($this->change($request, $person));
        } catch (NotFoundHttpException $exception) {
            return Response::error($exception->getMessage());
        }
    }

    /**
     * The form request of the web app, filled in with what the app sent and
     * past its access and validation checks, ready to save.
     *
     * @template TForm of FormRequest
     *
     * @param  class-string<TForm>  $form
     * @param  array<string, mixed>  $input
     * @param  array<string, string>  $parameters  What the page's address would hold, such as the ticket's id.
     * @return TForm
     */
    final protected static function filledIn(string $form, UserEloquentModel $person, array $input, array $parameters = []): FormRequest
    {
        // Made empty and then filled, as Laravel does: some forms have their own constructor.
        $request = $form::createFrom(HttpRequest::create(route('mcp'), 'POST', self::tidied($input)), new $form);
        $route = new Route('POST', 'mcp', []);
        $route->bind($request);

        foreach ($parameters as $name => $value) {
            $route->setParameter($name, $value);
        }

        $request->setContainer(app())
            ->setRedirector(redirect())
            ->setUserResolver(fn (): UserEloquentModel => $person)
            ->setRouteResolver(fn (): Route => $route);
        $request->validateResolved();

        return $request;
    }

    /**
     * What the app sent of these, under the names the form takes them by. One
     * it left out stays out, so a change leaves that field as it is.
     *
     * @param  array<string, string>  $fields  The form's name for each, by the tool's.
     * @return array<string, mixed>
     */
    final protected static function sent(Request $request, UserEloquentModel $person, array $fields): array
    {
        $input = [];

        foreach ($fields as $name => $field) {
            if (array_key_exists($name, $request->all())) {
                $value = $request->get($name);
                $input[$field] = $value === 'me' && in_array($name, ['assignee_id', 'owner_id'], true) ? $person->id : $value;
            }
        }

        return $input;
    }

    /**
     * @return array<string, Type>
     */
    final protected static function ticketSchema(JsonSchema $schema): array
    {
        return [
            'number' => $schema->integer()->min(1)->description('The ticket number, such as 123. Give this or `id`.'),
            'id' => $schema->string()->description('The ticket id. Give this or `number`.'),
        ];
    }

    /**
     * @throws CouldNotFindTicket
     */
    final protected static function ticketId(Request $request, UserEloquentModel $person): string
    {
        $request->validate(self::TICKET_RULES);

        return Types::nullableString($request->get('id'))
            ?? FindTicket::byNumberForTeam(Types::int($request->get('number')), (string) $person->current_team_id)->getId()->toNullableString()
            ?? throw CouldNotFindTicket::notFound();
    }

    /**
     * Text without spaces around it, and nothing for blank text, as the web
     * app does to everything it is sent.
     *
     * @param  array<array-key, mixed>  $input
     * @return array<array-key, mixed>
     */
    private static function tidied(array $input): array
    {
        return array_map(fn (mixed $value): mixed => match (true) {
            is_array($value) => self::tidied($value),
            is_string($value) => trim($value) === '' ? null : trim($value),
            default => $value,
        }, $input);
    }
}
