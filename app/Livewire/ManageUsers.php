<?php

namespace App\Livewire;

use App\Enums\AuthProvider;
use App\Enums\UserAuditAction;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AuditUser;
use App\Models\Role;
use App\Models\ShipperAgentProfile;
use App\Models\ShipperCompany;
use App\Models\User;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The "Manage Users" page (administrators only): a filterable, sortable list of users with
 * bulk actions to verify pending users and to block or unblock active/blocked users.
 *
 * Every bulk action is all-or-nothing: the selection is re-checked inside a database transaction,
 * and if any selected user is not in the expected status, nothing changes. Each affected user gets
 * an audit entry in the same transaction.
 *
 * @property-read LengthAwarePaginator<int, User> $users
 * @property-read Collection<int, User> $selectedUsers
 * @property-read bool $canVerify
 * @property-read string|null $blockAction
 * @property-read Collection<int, ShipperCompany> $assignableCompanies
 * @property-read Collection<int, ShipperCompany> $companyOptions
 * @property-read bool $hasFilters
 */
class ManageUsers extends Component
{
    use WithPagination;

    /**
     * How many users are shown per page.
     */
    public const PER_PAGE = 100;

    /**
     * The columns the list can be sorted by.
     */
    public const SORTABLE_COLUMNS = ['name', 'email', 'status', 'role', 'company', 'auth_provider', 'created_at', 'last_login_at'];

    /**
     * The longest remark accepted when blocking or unblocking.
     */
    public const REMARK_MAX_LENGTH = 1000;

    /**
     * Text filters: each holds the terms added as chips. A user matches when any term of a filter matches.
     *
     * @var array<int, mixed>
     */
    #[Url(except: [])]
    public array $names = [];

    /** @var array<int, mixed> */
    #[Url(except: [])]
    public array $emails = [];

    /** @var array<int, mixed> */
    #[Url(except: [])]
    public array $phones = [];

    /**
     * What is being typed in each text filter. It already filters the list before it is added as a chip.
     */
    public string $nameDraft = '';

    public string $emailDraft = '';

    public string $phoneDraft = '';

    /**
     * Choice filters: a user matches when they have any of the chosen values.
     *
     * @var array<int, mixed>
     */
    #[Url(except: [])]
    public array $statuses = [];

    /** @var array<int, mixed> */
    #[Url(except: [])]
    public array $roles = [];

    /** @var array<int, mixed> */
    #[Url(except: [])]
    public array $companies = [];

    /** @var array<int, mixed> */
    #[Url(except: [])]
    public array $providers = [];

    #[Url(except: '')]
    public string $createdFrom = '';

    #[Url(except: '')]
    public string $createdTo = '';

    #[Url(except: '')]
    public string $lastLoginFrom = '';

    #[Url(except: '')]
    public string $lastLoginTo = '';

    #[Url(except: 'created_at')]
    public string $sortBy = 'created_at';

    #[Url(except: 'desc')]
    public string $sortDirection = 'desc';

    /**
     * The IDs of the selected users. They come from the browser (checkbox values arrive as strings),
     * so they are only trusted after selectedIds() has cleaned them.
     *
     * @var array<int, mixed>
     */
    public array $selected = [];

    /**
     * The role chosen in the Verify dialog.
     */
    public string $verifyRole = '';

    /**
     * The shipper company chosen in the Verify dialog (only for shipper agents).
     */
    public string $verifyCompanyId = '';

    /**
     * The remark typed in the Block / Unblock dialog.
     */
    public string $remark = '';

    /**
     * The text filters, each with the property holding what is being typed in it.
     *
     * @var array<string, string>
     */
    private const TEXT_FILTERS = ['names' => 'nameDraft', 'emails' => 'emailDraft', 'phones' => 'phoneDraft'];

    /**
     * The filter properties: changing any of them goes back to page 1 and clears the selection.
     *
     * @var list<string>
     */
    private const FILTERS = [
        'names', 'emails', 'phones', 'nameDraft', 'emailDraft', 'phoneDraft',
        'statuses', 'roles', 'companies', 'providers',
        'createdFrom', 'createdTo', 'lastLoginFrom', 'lastLoginTo',
    ];

    /**
     * Only administrators may open the page (the route checks this too).
     */
    public function mount(): void
    {
        $this->authorize('manage-users');
    }

    /**
     * Go back to page 1 and clear the selection when a filter changes, so no hidden user stays selected.
     */
    public function updated(string $property): void
    {
        if (in_array(Str::before($property, '.'), self::FILTERS, true)) {
            $this->filtersChanged();
        }
    }

    /**
     * The selection only covers the visible page.
     */
    public function updatedPage(): void
    {
        $this->selected = [];
    }

    /**
     * Turn what is typed in a text filter into a chip (unless it is empty or already there).
     */
    public function addTerm(string $filter): void
    {
        $draftProperty = self::TEXT_FILTERS[$filter] ?? null;

        if ($draftProperty === null) {
            return;
        }

        $term = trim($this->{$draftProperty});
        $terms = $this->textTerms($filter, includeDraft: false);

        if ($term !== '' && ! in_array(mb_strtolower($term), array_map(mb_strtolower(...), $terms), true)) {
            $this->{$filter} = [...$terms, $term];
        }

        $this->{$draftProperty} = '';
        $this->filtersChanged();
    }

    /**
     * Remove one chip from a text filter.
     */
    public function removeTerm(string $filter, int $index): void
    {
        if (! array_key_exists($filter, self::TEXT_FILTERS)) {
            return;
        }

        $terms = $this->textTerms($filter, includeDraft: false);
        unset($terms[$index]);

        $this->{$filter} = array_values($terms);
        $this->filtersChanged();
    }

    /**
     * Sort by the given column, toggling the direction when it is already the sort column.
     */
    public function sort(string $column): void
    {
        if (! in_array($column, self::SORTABLE_COLUMNS, true)) {
            return;
        }

        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = in_array($column, ['created_at', 'last_login_at'], true) ? 'desc' : 'asc';
        }

        $this->resetPage();
    }

    /**
     * Remove every filter.
     */
    public function clearFilters(): void
    {
        $this->reset(self::FILTERS);
        $this->filtersChanged();
    }

    /**
     * The page of users matching the filters.
     *
     * @return LengthAwarePaginator<int, User>
     */
    #[Computed]
    public function users(): LengthAwarePaginator
    {
        $sortBy = in_array($this->sortBy, self::SORTABLE_COLUMNS, true) ? $this->sortBy : 'created_at';
        $sortDirection = $this->sortDirection === 'asc' ? 'asc' : 'desc';

        $statuses = $this->chosenEnums($this->statuses, UserStatus::class);
        $roles = $this->chosenEnums($this->roles, UserRole::class);
        $providers = $this->chosenEnums($this->providers, AuthProvider::class);
        $companyIds = $this->chosenIds($this->companies);

        return User::query()
            ->with(['role', 'shipperCompany'])
            ->when($this->textTerms('names'), fn (Builder $query, array $terms) => $this->whereContainsAny($query, 'name', $terms))
            ->when($this->textTerms('emails'), fn (Builder $query, array $terms) => $this->whereContainsAny($query, 'email', $terms))
            ->when($this->textTerms('phones'), fn (Builder $query, array $terms) => $this->whereContainsAny($query, 'phone', $terms))
            ->when($statuses, fn (Builder $query) => $query->whereIn('status', $statuses))
            ->when($roles, fn (Builder $query) => $query->whereHas('role', fn (Builder $query) => $query->whereIn('code', $roles)))
            ->when($companyIds, fn (Builder $query) => $query->whereHas('shipperAgentProfile', fn (Builder $query) => $query->whereIn('company_id', $companyIds)))
            ->when($providers, fn (Builder $query) => $query->whereIn('auth_provider', $providers))
            ->when($this->parseDateTime($this->createdFrom), fn (Builder $query, CarbonImmutable $date) => $query->where('created_at', '>=', $date))
            ->when($this->parseDateTime($this->createdTo), fn (Builder $query, CarbonImmutable $date) => $query->where('created_at', '<=', $date->endOfMinute()))
            ->when($this->parseDateTime($this->lastLoginFrom), fn (Builder $query, CarbonImmutable $date) => $query->where('last_login_at', '>=', $date))
            ->when($this->parseDateTime($this->lastLoginTo), fn (Builder $query, CarbonImmutable $date) => $query->where('last_login_at', '<=', $date->endOfMinute()))
            ->orderBy($this->sortExpression($sortBy), $sortDirection)
            ->orderBy('id', $sortDirection)
            ->paginate(self::PER_PAGE);
    }

    /**
     * Whether any filter is set (for the "Clear filters" button).
     */
    #[Computed]
    public function hasFilters(): bool
    {
        return collect(self::FILTERS)->contains(fn (string $property): bool => filled($this->{$property}));
    }

    /**
     * The selected users.
     *
     * @return Collection<int, User>
     */
    #[Computed]
    public function selectedUsers(): Collection
    {
        return User::query()->whereKey($this->selectedIds())->orderBy('name')->get();
    }

    /**
     * Whether Verify is allowed: there is a selection and every selected user is pending.
     */
    #[Computed]
    public function canVerify(): bool
    {
        return $this->selectionHasOnly(UserStatus::Pending);
    }

    /**
     * "block" when every selected user is active, "unblock" when every one is blocked, otherwise null.
     */
    #[Computed]
    public function blockAction(): ?string
    {
        return match (true) {
            $this->selectionHasOnly(UserStatus::Active) => 'block',
            $this->selectionHasOnly(UserStatus::Blocked) => 'unblock',
            default => null,
        };
    }

    /**
     * The companies a shipper agent can be assigned to.
     *
     * @return Collection<int, ShipperCompany>
     */
    #[Computed]
    public function assignableCompanies(): Collection
    {
        return ShipperCompany::query()->active()->orderBy('name')->get();
    }

    /**
     * All companies, for the company filter.
     *
     * @return Collection<int, ShipperCompany>
     */
    #[Computed]
    public function companyOptions(): Collection
    {
        return ShipperCompany::query()->orderBy('name')->get();
    }

    /**
     * Open the Verify dialog with an empty form.
     */
    public function startVerify(): void
    {
        $this->reset('verifyRole', 'verifyCompanyId');
        $this->resetErrorBag();

        Flux::modal('verify-users')->show();
    }

    /**
     * Open the Block / Unblock dialog with an empty remark.
     */
    public function startBlockOrUnblock(): void
    {
        $this->reset('remark');
        $this->resetErrorBag();

        Flux::modal('block-users')->show();
    }

    /**
     * Activate every selected pending user with the chosen role (and company, for shipper agents).
     */
    public function verify(): void
    {
        $this->authorize('manage-users');

        $this->validate(
            [
                'verifyRole' => ['required', Rule::enum(UserRole::class)],
                'verifyCompanyId' => [
                    Rule::requiredIf($this->verifyRole === UserRole::ShipperAgent->value),
                    'nullable',
                    Rule::exists('shipper_companies', 'id')->where('is_active', true),
                ],
            ],
            attributes: ['verifyRole' => __('role'), 'verifyCompanyId' => __('shipper company')],
        );

        $role = UserRole::from($this->verifyRole);
        $roleId = Role::for($role)->id;
        $companyId = $role->requiresShipperCompany() ? (int) $this->verifyCompanyId : null;

        $count = $this->applyToSelection(UserStatus::Pending, function (User $user) use ($roleId, $companyId): void {
            $user->forceFill(['status' => UserStatus::Active, 'role_id' => $roleId])->save();

            if ($companyId !== null) {
                ShipperAgentProfile::query()->updateOrCreate(['user_id' => $user->id], ['company_id' => $companyId]);
            }

            $this->audit($user, UserAuditAction::Activated);
        });

        Flux::modal('verify-users')->close();
        Flux::toast(trans_choice('{1} :count user verified.|[2,*] :count users verified.', $count), variant: 'success');
    }

    /**
     * Block every selected active user, record the remark and sign them out everywhere.
     */
    public function block(): void
    {
        $this->authorize('manage-users');
        $this->validateRemark();

        $count = $this->applyToSelection(UserStatus::Active, function (User $user): void {
            $user->forceFill(['status' => UserStatus::Blocked])->save();

            $this->audit($user, UserAuditAction::Blocked, $this->remarkOrNull());
        }, afterAll: function (array $userIds): void {
            DB::table(config()->string('session.table'))->whereIn('user_id', $userIds)->delete();
        });

        Flux::modal('block-users')->close();
        Flux::toast(trans_choice('{1} :count user blocked.|[2,*] :count users blocked.', $count), variant: 'success');
    }

    /**
     * Reactivate every selected blocked user (with the role they had) and record the remark.
     */
    public function unblock(): void
    {
        $this->authorize('manage-users');
        $this->validateRemark();

        $count = $this->applyToSelection(UserStatus::Blocked, function (User $user): void {
            $user->forceFill(['status' => UserStatus::Active])->save();

            $this->audit($user, UserAuditAction::Unblocked, $this->remarkOrNull());
        });

        Flux::modal('block-users')->close();
        Flux::toast(trans_choice('{1} :count user unblocked.|[2,*] :count users unblocked.', $count), variant: 'success');
    }

    /**
     * Render the page.
     */
    public function render(): View
    {
        return view('livewire.manage-users')->title(__('Manage Users'));
    }

    /**
     * Run the change on every selected user inside one transaction, after checking that every selected
     * user still exists and has the expected status. If anything is wrong, nothing is changed.
     * Clears the selection on success.
     *
     * @param  callable(User): void  $change
     * @param  (callable(list<int>): void)|null  $afterAll  Runs inside the transaction with every changed user ID.
     * @return int The number of users changed.
     *
     * @throws ValidationException
     */
    private function applyToSelection(UserStatus $expectedStatus, callable $change, ?callable $afterAll = null): int
    {
        $userIds = $this->selectedIds();

        if ($userIds === []) {
            throw ValidationException::withMessages(['selection' => __('Select at least one user.')]);
        }

        if (in_array(Auth::id(), $userIds, true)) {
            throw ValidationException::withMessages(['selection' => __('You cannot change your own account.')]);
        }

        DB::transaction(function () use ($userIds, $expectedStatus, $change, $afterAll): void {
            $users = User::query()->whereKey($userIds)->lockForUpdate()->get();

            if ($users->count() !== count($userIds) || $users->contains(fn (User $user): bool => $user->status !== $expectedStatus)) {
                throw ValidationException::withMessages([
                    'selection' => __('Some of the selected users changed in the meantime. Nothing was saved: refresh the list and try again.'),
                ]);
            }

            $users->each($change);

            if ($afterAll !== null) {
                $afterAll($userIds);
            }
        });

        $this->selected = [];
        unset($this->users, $this->selectedUsers);

        return count($userIds);
    }

    /**
     * Record an administrative action on a user, performed by the signed-in administrator.
     */
    private function audit(User $user, UserAuditAction $action, ?string $remark = null): void
    {
        AuditUser::query()->create([
            'user_id' => $user->id,
            'performed_by_user_id' => Auth::id(),
            'action' => $action,
            'remark' => $remark,
        ]);
    }

    /**
     * The block / unblock remark is optional, but limited in length.
     *
     * @throws ValidationException
     */
    private function validateRemark(): void
    {
        $this->validate(
            ['remark' => ['nullable', 'string', 'max:'.self::REMARK_MAX_LENGTH]],
            attributes: ['remark' => __('remark')],
        );
    }

    /**
     * The trimmed remark, or null when none was typed.
     */
    private function remarkOrNull(): ?string
    {
        $remark = trim($this->remark);

        return $remark === '' ? null : $remark;
    }

    /**
     * After a filter change: back to page 1, and clear the selection so no hidden user stays selected.
     */
    private function filtersChanged(): void
    {
        $this->resetPage();
        $this->selected = [];
    }

    /**
     * The terms of a text filter (its chips, plus what is being typed unless excluded), cleaned up.
     *
     * @return list<string>
     */
    private function textTerms(string $filter, bool $includeDraft = true): array
    {
        [$values, $draft] = match ($filter) {
            'names' => [$this->names, $this->nameDraft],
            'emails' => [$this->emails, $this->emailDraft],
            'phones' => [$this->phones, $this->phoneDraft],
            default => [[], ''],
        };

        if ($includeDraft) {
            $values[] = $draft;
        }

        $terms = collect($values)
            ->filter(fn (mixed $value): bool => is_string($value) && trim($value) !== '')
            ->map(fn (string $value): string => trim($value))
            ->all();

        return array_values($terms);
    }

    /**
     * Keep users whose column contains any of the terms.
     *
     * @param  Builder<User>  $query
     * @param  list<string>  $terms
     */
    private function whereContainsAny(Builder $query, string $column, array $terms): void
    {
        $query->where(function (Builder $query) use ($column, $terms): void {
            foreach ($terms as $term) {
                $query->orWhereLike($column, "%{$term}%");
            }
        });
    }

    /**
     * The valid values chosen in a choice filter (anything unknown from the browser is ignored).
     *
     * @template TEnum of \BackedEnum
     *
     * @param  array<int, mixed>  $values
     * @param  class-string<TEnum>  $enum
     * @return list<string>
     */
    private function chosenEnums(array $values, string $enum): array
    {
        $chosen = collect($values)
            ->filter(fn (mixed $value): bool => is_string($value) && $enum::tryFrom($value) !== null)
            ->unique()
            ->all();

        return array_values($chosen);
    }

    /**
     * The valid IDs chosen in a choice filter.
     *
     * @param  array<int, mixed>  $values
     * @return list<int>
     */
    private function chosenIds(array $values): array
    {
        $ids = collect($values)
            ->filter(fn (mixed $value): bool => is_int($value) || (is_string($value) && ctype_digit($value)))
            ->map(fn (int|string $value): int => (int) $value)
            ->unique()
            ->all();

        return array_values($ids);
    }

    /**
     * What to order by for a sortable column: the column itself, or a subquery for related values.
     * Users without a role or company (pending users, non-agents) sort as empty values.
     *
     * @return string|Builder<Role>|Builder<ShipperCompany>
     */
    private function sortExpression(string $column): string|Builder
    {
        return match ($column) {
            'role' => Role::query()->select('code')->whereColumn('roles.id', 'users.role_id'),
            'company' => ShipperCompany::query()
                ->select('shipper_companies.name')
                ->join('shipper_agent_profiles', 'shipper_agent_profiles.company_id', '=', 'shipper_companies.id')
                ->whereColumn('shipper_agent_profiles.user_id', 'users.id'),
            default => $column,
        };
    }

    /**
     * Whether there is a selection and every selected user has the given status.
     */
    private function selectionHasOnly(UserStatus $status): bool
    {
        return $this->selectedUsers->isNotEmpty()
            && $this->selectedUsers->every(fn (User $user): bool => $user->status === $status);
    }

    /**
     * The selected user IDs as integers, ignoring anything that is not an ID.
     *
     * @return list<int>
     */
    private function selectedIds(): array
    {
        return $this->chosenIds($this->selected);
    }

    /**
     * A UTC date and time from a filter field (YYYY-MM-DDTHH:MM, as sent by a datetime-local input),
     * or null when it is empty or not a valid date and time.
     */
    private function parseDateTime(string $value): ?CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $value) !== 1) {
            return null;
        }

        $dateTime = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $value, 'UTC');

        return $dateTime !== null && $dateTime->format('Y-m-d\TH:i') === $value ? $dateTime : null;
    }
}
