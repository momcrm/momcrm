<?php

declare(strict_types=1);

use App\Activity\ActivityEloquentModel;
use App\Activity\ActivityTypeEnum;
use App\Attachment\AttachmentEloquentModel;
use App\Deal\DealEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

it('stores a file on a deal in the team folder, and records it', function (): void {
    Storage::fake('local');
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create(['onboarded_at' => now()]);
    $deal = DealEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'name' => 'Northwind website']);

    actingAs($owner)
        ->post(route('deals.attachments.store', $deal), ['files' => [UploadedFile::fake()->create('brief.pdf', 120, 'application/pdf')]])
        ->assertSessionHasNoErrors();

    $attachment = AttachmentEloquentModel::query()->sole();

    expect($attachment)
        ->name->toBe('brief.pdf')
        ->attachable_type->toBe('deal')
        ->attachable_id->toBe($deal->id)
        ->uploaded_by_id->toBe($owner->id)
        ->and($attachment->path)->toStartWith("attachments/{$owner->current_team_id}/")
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::AttachmentAdded->value)->sole())
        ->subject_type->toBe('deal')
        ->subject_id->toBe($deal->id);
    Storage::disk('local')->assertExists($attachment->path);
});

it('rejects files of other types', function (): void {
    Storage::fake('local');
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create(['onboarded_at' => now()]);
    $deal = DealEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($owner)
        ->post(route('deals.attachments.store', $deal), ['files' => [UploadedFile::fake()->create('run.exe', 10, 'application/x-msdownload')]])
        ->assertSessionHasErrors(['files.0' => 'Upload images, PDFs, Office documents, text, CSV or zip files.']);
});

it('finds no deal to attach to in another team', function (): void {
    Storage::fake('local');
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create(['onboarded_at' => now()]);
    $foreign = DealEloquentModel::factory()->create();

    actingAs($owner)
        ->post(route('deals.attachments.store', $foreign), ['files' => [UploadedFile::fake()->create('brief.pdf', 120, 'application/pdf')]])
        ->assertNotFound();

    expect(AttachmentEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
});
