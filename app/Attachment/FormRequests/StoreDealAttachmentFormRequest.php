<?php

declare(strict_types=1);

namespace App\Attachment\FormRequests;

use App\Attachment\Actions\CreateAttachment;
use App\Attachment\Attachment;
use App\Attachment\AttachmentValidationRules;
use App\Deal\Actions\FindDeal;
use App\Deal\Deal;
use App\Deal\DealEloquentModel;
use App\Deal\Exceptions\CouldNotFindDeal;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

/**
 * Attaches files to a deal.
 */
final class StoreDealAttachmentFormRequest extends FormRequest
{
    public Deal $deal;

    public function __construct()
    {
        parent::__construct();

        $this->deal = Deal::new();
    }

    /**
     * @throws CouldNotFindDeal
     */
    public function authorize(): Response
    {
        $this->deal = FindDeal::byIdForTeam((string) $this->route('deal'), $this->user()?->current_team_id);

        if ($this->deal->isNull()) {
            throw CouldNotFindDeal::notFound();
        }

        return Gate::authorize('create', Attachment::class);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return AttachmentValidationRules::rules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return AttachmentValidationRules::messages();
    }

    public function process(): RedirectResponse
    {
        /** @var array<int, UploadedFile> $files */
        $files = $this->file(AttachmentValidationRules::FILES, []);
        $deal = DealEloquentModel::query()->withoutGlobalScopes()->findOrFail($this->deal->getId()->toString());

        foreach ($files as $file) {
            CreateAttachment::for($file, $deal, (string) $this->user()?->id);
        }

        return back();
    }
}
