<?php

namespace App\Models;

use App\Support\OnboardingDocuments;
use Database\Factories\TeamMemberFactory;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Crypt;

/**
 * @property array<int, string>|null $credentials
 * @property array<int, string>|null $specializations
 * @property array<int, int>|null $client
 * @property array<int, array<string, mixed>>|null $availability
 * @property array<int, array<string, mixed>>|null $documents
 * @property array<int, string>|null $required_documents
 */
#[Fillable([
    'user_id', 'position', 'resident_status', 'department', 'employment_status', 'hire_date',
    'hourly_rate', 'maximum_caseload', 'credentials', 'specializations', 'emergency_contact_name',
    'emergency_contact_phone', 'can_access_finance', 'can_manage_team', 'can_manage_clients',
    'additional_notes', 'title', 'description', 'photo', 'client', 'application_id', 'phone',
    'office_phone', 'street_address', 'address_line_2', 'city', 'province', 'zip_code',
    'availability', 'documents', 'secondary_email', 'birthdate', 'required_documents',
    'sin_number', 'license_number', 'years_of_experience',
])]
#[Hidden(['sin_number'])]
class TeamMember extends Model
{
    /** @use HasFactory<TeamMemberFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'hire_date' => 'date',
            'hourly_rate' => 'decimal:2',
            'maximum_caseload' => 'integer',
            'credentials' => 'array',
            'specializations' => 'array',
            'can_access_finance' => 'boolean',
            'can_manage_team' => 'boolean',
            'can_manage_clients' => 'boolean',
            'client' => 'array',
            'availability' => 'array',
            'documents' => 'array',
            'birthdate' => 'date',
            'required_documents' => 'array',
        ];
    }

    /**
     * The SIN is stored encrypted with the app key, so admins can read it
     * back for payroll. Only the nine digits are kept: "123 456 789" and
     * "123-456-789" are both stored as "123456789".
     *
     * It is hidden from serialization, so a page only gets it when its
     * controller asks for it with makeVisible().
     *
     * @return Attribute<string|null, string|null>
     */
    protected function sinNumber(): Attribute
    {
        return Attribute::make(
            get: function (?string $value): ?string {
                if (blank($value)) {
                    return null;
                }

                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException) {
                    return null;
                }
            },
            set: fn (?string $value): ?string => blank($value)
                ? null
                : Crypt::encryptString(preg_replace('/\D/', '', $value) ?? $value),
        );
    }

    /** The SIN grouped for reading, e.g. "123 456 789". */
    public function formattedSin(): ?string
    {
        $sin = $this->sin_number;

        return $sin === null ? null : trim(chunk_split($sin, 3, ' '));
    }

    /** Whether a SIN is on file. Onboarding cannot finish without one. */
    public function hasSin(): bool
    {
        return filled($this->sin_number);
    }

    /**
     * Whether this team member holds an aide position.
     *
     * An aide does not bill line-by-line: their record of work is the FSCD
     * time sheet, so they get Hours and Timesheets where a therapist gets
     * Billing and Invoices.
     *
     * Matched on the title's suffix rather than an exact string — the clinic
     * runs both "Behavioural & Developmental Aide" and "Behaviour Aide", and
     * a third would otherwise need a code change. "Behavioural
     * Consultant/Therapist (BC)" is deliberately not caught.
     */
    public function isAide(): bool
    {
        return OnboardingDocuments::isAidePosition($this->position);
    }

    /**
     * The onboarding documents this team member must hand in: the standard
     * set for their role plus anything their position (Admin → Positions)
     * asks for on top.
     *
     * @return array<int, string>
     */
    public function requiredDocuments(): array
    {
        $career = Career::query()->where('position', $this->position)->first();

        return OnboardingDocuments::forPosition($this->position, $career->required_documents ?? []);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Application, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    /**
     * The rate-card lines this team member bills at their own rate.
     *
     * The pivot carries the override itself; a null pivot rate means the line
     * falls back to the published rate on `invoice_services`.
     *
     * @return BelongsToMany<InvoiceService, $this, TeamMemberInvoiceServiceRate>
     */
    public function invoiceServiceRates(): BelongsToMany
    {
        return $this->belongsToMany(InvoiceService::class, 'team_member_invoice_service_rates')
            ->using(TeamMemberInvoiceServiceRate::class)
            ->withPivot(['rate_fscd', 'rate_private'])
            ->withTimestamps();
    }

    /**
     * The rate this team member bills a line at, by funding stream, falling
     * back to the rate card when they have no override.
     */
    public function rateFor(InvoiceService $invoiceService, string $fundingSource): ?string
    {
        $override = $this->invoiceServiceRates->firstWhere('id', $invoiceService->id);
        $column = $fundingSource === 'private' ? 'rate_private' : 'rate_fscd';

        return $override?->pivot->{$column} ?? $invoiceService->rateFor($fundingSource);
    }
}
