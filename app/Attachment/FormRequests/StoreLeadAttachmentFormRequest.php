<?php

declare(strict_types=1);

namespace App\Attachment\FormRequests;

use App\Attachment\Actions\CreateAttachment;
use App\Attachment\Attachment;
use App\Attachment\AttachmentValidationRules;
use App\Lead\Actions\FindLead;
use App\Lead\Exceptions\CouldNotFindLead;
use App\Lead\Lead;
use App\Lead\LeadEloquentModel;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

/**
 * Attaches files to a lead.
 */
final class StoreLeadAttachmentFormRequest extends FormRequest
{
    public Lead $lead;

    public function __construct()
    {
        parent::__construct();

        $this->lead = Lead::new();
    }

    /**
     * @throws CouldNotFindLead
     */
    public function authorize(): Response
    {
        $this->lead = FindLead::byIdForTeam((string) $this->route('lead'), $this->user()?->current_team_id);

        if ($this->lead->isNull()) {
            throw CouldNotFindLead::notFound();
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
        $lead = LeadEloquentModel::query()->withoutGlobalScopes()->findOrFail($this->lead->getId()->toString());

        foreach ($files as $file) {
            CreateAttachment::for($file, $lead, (string) $this->user()?->id);
        }

        return back();
    }
}
