<?php

declare(strict_types=1);

namespace App\AiConnection\FormRequests;

use App\AiConnection\Actions\ConnectAiApp;
use App\AiConnection\AiConnection;
use App\AiConnection\ConnectAiAppPage;
use App\AiConnection\Properties\CanWrite;
use App\AiConnection\Properties\TeamId;
use App\Shared\Types;
use App\Team\Actions\FindTeam;
use App\Team\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Laravel\Passport\Exceptions\InvalidAuthTokenException;
use Laravel\Passport\Http\Controllers\ApproveAuthorizationController;
use Laravel\Passport\Passport;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets an AI app in: keeps the team it works in, then has Passport send the
 * person back to the app with what it needs to get in.
 */
final class ConnectAiAppFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            TeamId::getNameForValidation() => ['required', 'string', Rule::in($this->allowedTeamIds())],
            CanWrite::getNameForValidation() => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            TeamId::getNameForValidation().'.required' => __('Choose the team it works in.'),
            TeamId::getNameForValidation().'.in' => __('Choose one of your teams that allows AI apps.'),
        ];
    }

    public function process(): Response
    {
        // Together, so an answer Passport refuses leaves no connection behind.
        return DB::transaction(function (): Response {
            $client = Passport::client()->newQuery()->findOrFail(ConnectAiAppPage::answeredClientId($this) ?? throw InvalidAuthTokenException::different());

            ConnectAiApp::fromAiConnection(AiConnection::new()
                ->setUserId($this->user()?->id)
                ->setClientId($client->getKey())
                ->setName($client->name)
                ->setTeamId($this->validated(TeamId::getNameForValidation()))
                ->setCanWrite($this->boolean(CanWrite::getNameForValidation())));

            return resolve(ApproveAuthorizationController::class)->approve($this, resolve(ResponseInterface::class));
        });
    }

    /**
     * @return list<string>
     */
    private function allowedTeamIds(): array
    {
        return Types::stringList(FindTeam::allForMember((string) $this->user()?->id)
            ->filter(fn (Team $team): bool => $team->getAllowsAiApps()->toBoolean())
            ->map(fn (Team $team): string => $team->getId()->toString())
            ->values());
    }
}
