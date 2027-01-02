<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Mcp\WorkspaceNames;
use App\Note\Actions\FindNote;
use App\Note\Note;
use App\Shared\MorphMapKeyEnum;
use App\Shared\Types;
use App\Task\Actions\FindTask;
use App\Task\Task;
use App\User\UserEloquentModel;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;

abstract class AbstractTool extends Tool
{
    /**
     * How many records a list gives at a time.
     */
    protected const int PER_PAGE = 25;

    /**
     * A long-running record can have hundreds, more than an app can take in.
     */
    private const int COMMENTS = 50;

    /**
     * What to check a page number with.
     *
     * @var list<string>
     */
    protected const array PAGE_RULES = ['nullable', 'integer', 'min:1', 'max:100000'];

    /**
     * Who the app is working for. Their current team is the one the app was
     * connected to.
     *
     * @throws AuthenticationException
     */
    final protected function person(Request $request): UserEloquentModel
    {
        $user = $request->user();

        return $user instanceof UserEloquentModel ? $user : throw new AuthenticationException(guards: ['api']);
    }

    /**
     * A page of records, with how many there are in all.
     *
     * @template TRecord
     *
     * @param  LengthAwarePaginator<int, TRecord>  $records
     * @param  callable(TRecord): array<string, mixed>  $item
     */
    final protected static function listing(string $name, LengthAwarePaginator $records, callable $item): ResponseFactory
    {
        return Response::structured([
            $name => array_map($item, array_values($records->items())),
            'total' => $records->total(),
            'page' => $records->currentPage(),
            'last_page' => $records->lastPage(),
        ]);
    }

    final protected static function pageAskedFor(Request $request): int
    {
        return Types::int($request->get('page') ?? 1);
    }

    /**
     * @param  'asc'|'desc'  $default
     * @return 'asc'|'desc'
     */
    final protected static function directionAskedFor(Request $request, string $default): string
    {
        return match ($request->get('direction')) {
            'asc' => 'asc',
            'desc' => 'desc',
            default => $default,
        };
    }

    /**
     * The rule for an id, or one of the words that can stand for one.
     */
    final protected static function idOr(string ...$words): string
    {
        return 'regex:/^('.implode('|', $words).'|[0-9a-fA-F]{8}(-[0-9a-fA-F]{4}){3}-[0-9a-fA-F]{12})$/';
    }

    /**
     * The parts of a record an app needs. What it is given goes to the
     * company that runs it, so tools name each one they give.
     *
     * @param  array<string, mixed>  $record
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    final protected static function only(array $record, array $keys): array
    {
        return Types::stringKeyed(Arr::only($record, $keys));
    }

    /**
     * Another record this one belongs to. Without a name it is something the
     * person can't see.
     *
     * @return array{id: string, name: string}|null
     */
    final protected static function linked(?string $id, ?string $name): ?array
    {
        return $id === null || $name === null ? null : ['id' => $id, 'name' => $name];
    }

    /**
     * @return list<array<string, mixed>>
     */
    final protected static function rows(mixed $value): array
    {
        return array_values(array_map(Types::stringKeyed(...), array_filter(is_array($value) ? $value : [], is_array(...))));
    }

    /**
     * The newest comments on a record, oldest first.
     *
     * @return array{comments: list<array<string, mixed>>, earlier_comments_left_out: int}
     */
    final protected static function comments(mixed $value): array
    {
        $comments = self::rows($value);

        return [
            'comments' => array_map(
                fn (array $comment): array => self::only($comment, ['id', 'author_name', 'visibility', 'body', 'from_gmail', 'created_at']),
                array_slice($comments, -self::COMMENTS),
            ),
            'earlier_comments_left_out' => max(0, count($comments) - self::COMMENTS),
        ];
    }

    /**
     * What is to be done about a lead or deal, and what was noted on it.
     *
     * @return array{tasks: list<array<string, mixed>>, notes: list<array<string, mixed>>}
     */
    final protected static function tasksAndNotes(MorphMapKeyEnum $type, string $id, string $teamId, WorkspaceNames $names): array
    {
        return [
            'tasks' => array_values(FindTask::forSubject($type, $id, $teamId)->map(fn (Task $task): array => [
                ...self::only($task->toListItem(), ['id', 'title', 'description', 'status', 'priority', 'due_on', 'completed_at']),
                'assignee' => $names->named($task->getAssigneeId()->toNullableString()),
            ])->all()),
            'notes' => array_values(FindNote::forSubject($type, $id, $teamId)->map(fn (Note $note): array => [
                ...self::only($note->toListItem(), ['id', 'title', 'body', 'created_at']),
                'author' => $names->named($note->getUserId()->toNullableString()),
            ])->all()),
        ];
    }
}
