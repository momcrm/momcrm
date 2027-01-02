<?php

declare(strict_types=1);

namespace App\Comment\FormRequests;

use App\Comment\Actions\CreateComment;
use App\Comment\Comment;
use App\Comment\CommentVisibilityEnum;
use App\Comment\Notifications\TicketReplyInPortalNotification;
use App\Comment\Properties\Body;
use App\Comment\Properties\Mentions;
use App\Comment\Properties\Visibility;
use App\MailboxMessage\Actions\QueueCommentEmail;
use App\MailboxMessage\TicketReplyRoute;
use App\Portal\Actions\FindPortalReplyRecipient;
use App\Shared\Table;
use App\Shared\Types;
use App\Team\Actions\FindTeam;
use App\Ticket\Actions\FindTicket;
use App\Ticket\Exceptions\CouldNotFindTicket;
use App\Ticket\Ticket;
use Closure;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class StoreCommentFormRequest extends FormRequest
{
    public Ticket $ticket;

    public function __construct()
    {
        parent::__construct();

        $this->ticket = Ticket::new();
    }

    /**
     * @throws CouldNotFindTicket
     */
    public function authorize(): Response
    {
        $this->ticket = FindTicket::byIdForTeam((string) $this->route('ticket'), $this->user()?->current_team_id);

        if ($this->ticket->isNull()) {
            throw CouldNotFindTicket::notFound();
        }

        return Gate::authorize('create', Comment::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            Body::getNameForValidation() => Body::getValidationRulesForCreate($this),
            Mentions::getNameForValidation() => ['sometimes', 'array', 'max:20'],
            Mentions::getNameForValidation().'.*' => ['uuid', Rule::exists(Table::TeamUser->value, 'user_id')->where('team_id', $this->user()?->current_team_id)],
            Visibility::getNameForValidation() => Visibility::getValidationRulesForCreate($this),
            'to' => ['sometimes', 'array', 'max:10'],
            'to.*' => ['required', 'string', 'email', 'max:255'],
            'cc' => ['sometimes', 'array', 'max:10'],
            'cc.*' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    /**
     * A reply to the customer needs someone to send it to and a mailbox to
     * send it from, unless the ticket's contact uses the customer portal: then
     * they are emailed a link to the reply there instead. A reply to
     * addresses someone typed, or copied to anyone, is always emailed, so it
     * needs a mailbox.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || ! $this->isReply()) {
                return;
            }

            $route = $this->replyRoute();

            if ($route->mailbox->isNull() && ! $this->hasTypedAddresses() && FindPortalReplyRecipient::forTicket($this->ticket)->isNotNull()) {
                return;
            }

            if ($route->recipients === []) {
                $validator->errors()->add(Visibility::getNameForValidation(), __('This ticket has no email address to reply to.'));
            } elseif ($route->mailbox->isNull()) {
                $validator->errors()->add(Visibility::getNameForValidation(), __('Connect a mailbox in Settings → Email before replying to customers.'));
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            Body::getNameForValidation().'.required' => __('Write a comment first.'),
            Mentions::getNameForValidation().'.*.exists' => __('You can only mention people in your team.'),
            'to.max' => __('Send a reply to at most 10 addresses.'),
            'to.*.email' => __(':input is not an email address.'),
            'cc.max' => __('Copy a reply to at most 10 addresses.'),
            'cc.*.email' => __(':input is not an email address.'),
        ];
    }

    public function process(): RedirectResponse
    {
        $this->save();

        return back();
    }

    /**
     * Saves the comment. A reply to the customer is also lined up to be
     * emailed, in the same step, so there is never one without the other.
     */
    public function save(): Comment
    {
        $mentions = array_values(array_unique(Types::stringList($this->validated()[Mentions::getNameForValidation()] ?? [])));

        return DB::transaction(function () use ($mentions): Comment {
            $comment = CreateComment::fromComment(Comment::new()
                ->setTeamId($this->ticket->getTeamId())
                ->setTicketId($this->ticket->getId())
                ->setUserId((string) $this->user()?->id)
                ->setBody(trim($this->string(Body::getNameForValidation())->toString()))
                ->setMentions($mentions === [] ? null : $mentions)
                ->setVisibility($this->isReply() ? CommentVisibilityEnum::Public : CommentVisibilityEnum::Internal));

            if (! $this->isReply()) {
                return $comment;
            }

            $route = $this->replyRoute();

            if ($route->mailbox->isNotNull()) {
                QueueCommentEmail::forComment($comment, $route);

                return $comment;
            }

            $contact = FindPortalReplyRecipient::forTicket($this->ticket);
            $team = FindTeam::byId($this->ticket->getTeamId()->toString());

            Notification::route('mail', $contact->getEmail()->toString())->notify(new TicketReplyInPortalNotification(
                ticketId: $this->ticket->getId()->toString(),
                number: $this->ticket->getNumber()->toInteger(),
                title: $this->ticket->getTitle()->toString(),
                teamName: $team->getName()->toString(),
                authorName: (string) $this->user()?->name,
                body: $comment->getBody()->toString(),
                teamLogoUrl: $team->getLogoUrl(),
                teamId: $team->getId()->toString(),
            ));

            return $comment;
        });
    }

    private function isReply(): bool
    {
        return $this->input(Visibility::getNameForValidation()) === CommentVisibilityEnum::Public->value;
    }

    /**
     * Who the reply goes to: the addresses typed in the reply box, or else
     * the ticket's own, and who it is copied to.
     */
    private function replyRoute(): TicketReplyRoute
    {
        $route = TicketReplyRoute::forTicket($this->ticket);
        $to = $this->typedAddresses('to');

        return ($to === [] ? $route : $route->sendingTo($to))->copying($this->typedAddresses('cc'));
    }

    private function hasTypedAddresses(): bool
    {
        return $this->typedAddresses('to') !== [] || $this->typedAddresses('cc') !== [];
    }

    /**
     * The addresses typed in the reply's To or Cc field.
     *
     * @return list<string>
     */
    private function typedAddresses(string $field): array
    {
        return Types::stringList($this->input($field, []));
    }
}
