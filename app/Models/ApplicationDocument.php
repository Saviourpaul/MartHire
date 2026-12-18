<?php

namespace App\Models;

use App\Enums\ApplicationDocumentType;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Scopes\OrganizationScope;
use Database\Factories\ApplicationDocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationDocument extends Model
{
    /** @use HasFactory<ApplicationDocumentFactory> */
    use BelongsToOrganization, HasFactory;

    public const PREVIEWABLE_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
    ];

    protected $fillable = [
        'organization_id',
        'application_form_id',
        'user_identification_document_id',
        'document_type',
        'document_name',
        'file_path',
        'original_name',
        'mime_type',
        'size',
        'issuing_country_code',
    ];

    protected function casts(): array
    {
        return [
            'document_type' => ApplicationDocumentType::class,
            // Government ID numbers are never stored in plain text.
            'document_number' => 'encrypted',
        ];
    }

    public function applicationForm(): BelongsTo
    {
        return $this->belongsTo(ApplicationForm::class);
    }

    protected function parentOrganizationId(): ?int
    {
        return ApplicationForm::withoutGlobalScope(OrganizationScope::class)
            ->whereKey($this->application_form_id)->value('organization_id');
    }

    public function identificationDocument(): BelongsTo
    {
        return $this->belongsTo(UserIdentificationDocument::class, 'user_identification_document_id');
    }

    public function downloadUrl(): string
    {
        return route('application-documents.download', $this);
    }

    public function previewUrl(): string
    {
        return route('application-documents.preview', $this);
    }

    /** Organization-facing names come from the submitted type, never its filename. */
    public function displayLabel(): string
    {
        $type = ApplicationDocumentType::tryFrom((string) ($this->getAttributes()['document_type'] ?? ''));

        return match ($type) {
            ApplicationDocumentType::Education => __('Education certificate'),
            ApplicationDocumentType::LegacyIdentity => __('Identity document'),
            default => $type ? __($type->label()) : __('Document'),
        };
    }

    public function canPreviewInline(): bool
    {
        return self::mimeTypeCanPreview($this->mime_type);
    }

    public static function mimeTypeCanPreview(?string $mimeType): bool
    {
        if (! $mimeType) {
            return false;
        }

        $mimeType = strtolower(trim(explode(';', $mimeType, 2)[0]));

        return in_array($mimeType, self::PREVIEWABLE_MIME_TYPES, true);
    }
}
