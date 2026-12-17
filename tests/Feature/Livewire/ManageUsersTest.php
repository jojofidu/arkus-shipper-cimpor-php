<?php

use App\Enums\UserAuditAction;
use App\Enums\UserListColumn;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Livewire\ManageUsers;
use App\Models\AuditUser;
use App\Models\ShipperCompany;
use App\Models\TableLayout;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/**
 * Open the Manage Users page as a new administrator (or the given one).
 */
function manageUsersAs(?User $admin = null): Testable
{
    return Livewire::actingAs($admin ?? User::factory()->admin()->create())->test(ManageUsers::class);
}

describe('access', function () {
    test('administrators can open the page', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('users.index'))
            ->assertOk()
            ->assertSeeLivewire(ManageUsers::class);
    });

    test('non-administrators get 403', function (User $user) {
        $this->actingAs($user)
            ->get(route('users.index'))
            ->assertForbidden();
    })->with([
        'viewer' => fn () => User::factory()->create(),
        'shipper agent' => fn () => User::factory()->shipperAgent()->create(),
    ]);

    test('the sidebar shows Manage Users to administrators only', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('my-account'))
            ->assertSee(route('users.index'));

        $this->actingAs(User::factory()->create())
            ->get(route('my-account'))
            ->assertDontSee(route('users.index'));
    });

    test('an administrator blocked while the page is open can no longer act', function () {
        $admin = User::factory()->admin()->create();
        $pending = User::factory()->pending()->create();
        $component = manageUsersAs($admin);

        $admin->forceFill(['status' => UserStatus::Blocked])->save();

        $component->set('selected', [(string) $pending->id])
            ->set('verifyRole', 'VIEWER')
            ->call('verify')
            ->assertForbidden();

        expect($pending->fresh()->status)->toBe(UserStatus::Pending);
    });
});

describe('list', function () {
    test('lists users with their status, role and company', function () {
        $company = ShipperCompany::factory()->create(['name' => 'Tagus Agency']);
        User::factory()->shipperAgent($company)->create(['name' => 'Ana Silva', 'phone' => '+351912222222']);

        manageUsersAs()
            ->assertSee('Ana Silva')
            ->assertSee('+351912222222')
            ->assertSee('Active')
            ->assertSee('Shipper Agent')
            ->assertSee('Tagus Agency');
    });

    test('escapes user-provided names', function () {
        User::factory()->create(['name' => '<script>alert("x")</script>']);

        manageUsersAs()
            ->assertSee('&lt;script&gt;', escape: false)
            ->assertDontSee('<script>alert("x")</script>', escape: false);
    });

    test('filters users', function (string $property, string|array $value, array $matching, array $other) {
        User::factory()->create(['name' => 'Matching User', ...$matching]);
        User::factory()->create(['name' => 'Other User', ...$other]);

        manageUsersAs()
            ->set($property, $value)
            ->assertSee('Matching User')
            ->assertDontSee('Other User');
    })->with([
        'name' => ['names', ['match'], [], []],
        'name being typed' => ['nameDraft', 'match', [], []],
        'email' => ['emails', ['agency.pt'], ['email' => 'ana@agency.pt'], ['email' => 'rui@example.com']],
        'phone' => ['phones', ['912'], ['phone' => '+351912000000'], ['phone' => '+351933000000']],
        'status' => ['statuses', ['BLOCKED'], ['status' => UserStatus::Blocked], []],
        'sign-in provider' => ['providers', ['microsoft'], ['auth_provider' => 'microsoft'], ['auth_provider' => 'google']],
        'created from' => ['createdFrom', '2026-03-01T14:30', ['created_at' => '2026-03-01 14:30:00'], ['created_at' => '2026-03-01 14:29:59']],
        'created until' => ['createdTo', '2026-03-01T14:30', ['created_at' => '2026-03-01 14:30:59'], ['created_at' => '2026-03-01 14:31:00']],
        'last login from' => ['lastLoginFrom', '2026-03-01T14:30', ['last_login_at' => '2026-03-01 14:30:00'], ['last_login_at' => '2026-03-01 14:29:59']],
        'last login until' => ['lastLoginTo', '2026-03-01T14:30', ['last_login_at' => '2026-03-01 14:30:59'], ['last_login_at' => '2026-03-01 14:31:00']],
    ]);

    test('matches any of several terms in a text filter', function () {
        User::factory()->create(['name' => 'Ana Silva']);
        User::factory()->create(['name' => 'Rui Costa']);
        User::factory()->create(['name' => 'Other User']);

        manageUsersAs()
            ->set('names', ['ana', 'rui'])
            ->assertSee('Ana Silva')
            ->assertSee('Rui Costa')
            ->assertDontSee('Other User');
    });

    test('matches any of the chosen statuses', function () {
        User::factory()->pending()->create(['name' => 'Pending User']);
        User::factory()->blocked()->create(['name' => 'Blocked User']);
        User::factory()->create(['name' => 'Active User']);

        manageUsersAs()
            ->set('statuses', ['PENDING', 'BLOCKED'])
            ->assertSee('Pending User')
            ->assertSee('Blocked User')
            ->assertDontSee('Active User');
    });

    test('matches any of the chosen roles', function () {
        User::factory()->shipperAgent()->create(['name' => 'Agent User']);
        User::factory()->create(['name' => 'Viewer User']);

        manageUsersAs(User::factory()->admin()->create(['name' => 'Acting Admin']))
            ->set('roles', ['ADMIN', 'SHIPPER_AGENT'])
            ->assertSee('Agent User')
            ->assertSee('Acting Admin')
            ->assertDontSee('Viewer User');
    });

    test('matches any of the chosen shipper companies', function () {
        $first = ShipperCompany::factory()->create();
        $second = ShipperCompany::factory()->create();
        User::factory()->shipperAgent($first)->create(['name' => 'First Agent']);
        User::factory()->shipperAgent($second)->create(['name' => 'Second Agent']);
        User::factory()->shipperAgent()->create(['name' => 'Other Agent']);

        manageUsersAs()
            ->set('companies', [(string) $first->id, (string) $second->id])
            ->assertSee('First Agent')
            ->assertSee('Second Agent')
            ->assertDontSee('Other Agent');
    });

    test('requires every filter to match', function () {
        User::factory()->blocked()->create(['name' => 'Ana Blocked']);
        User::factory()->create(['name' => 'Ana Active']);

        manageUsersAs()
            ->set('names', ['ana'])
            ->set('statuses', ['BLOCKED'])
            ->assertSee('Ana Blocked')
            ->assertDontSee('Ana Active');
    });

    test('ignores unknown values in choice filters', function () {
        User::factory()->create(['name' => 'Ana Silva']);

        manageUsersAs()
            ->set('statuses', ['SUPERUSER'])
            ->set('companies', ['not-an-id'])
            ->assertSee('Ana Silva');
    });

    test('adds what is typed as a chip, once', function () {
        manageUsersAs()
            ->set('nameDraft', '  Ana  ')
            ->call('addTerm', 'names')
            ->assertSet('names', ['Ana'])
            ->assertSet('nameDraft', '')
            ->set('nameDraft', 'ana')
            ->call('addTerm', 'names')
            ->assertSet('names', ['Ana']);
    });

    test('removes a single chip', function () {
        manageUsersAs()
            ->set('emails', ['ana@agency.pt', 'rui@agency.pt'])
            ->call('removeTerm', 'emails', 0)
            ->assertSet('emails', ['rui@agency.pt']);
    });

    test('ignores chip actions on anything but a text filter', function () {
        $user = User::factory()->create();

        manageUsersAs()
            ->set('selected', [(string) $user->id])
            ->call('addTerm', 'selected')
            ->call('removeTerm', 'selected', 0)
            ->assertSet('selected', [(string) $user->id]);
    });

    test('clears every filter', function () {
        User::factory()->create(['name' => 'Ana Silva']);

        manageUsersAs()
            ->set('names', ['nobody'])
            ->set('statuses', ['BLOCKED'])
            ->assertDontSee('Ana Silva')
            ->call('clearFilters')
            ->assertSet('names', [])
            ->assertSet('statuses', [])
            ->assertSee('Ana Silva');
    });

    test('ignores an invalid date-time filter', function () {
        User::factory()->create(['name' => 'Ana Silva']);

        manageUsersAs()
            ->set('createdFrom', '2026-02-31T10:00')
            ->assertSee('Ana Silva');
    });

    test('cycles a column through ascending, descending and the default order', function () {
        User::factory()->create(['name' => 'Older Login', 'last_login_at' => '2026-03-01 10:00:00', 'created_at' => '2026-02-02 10:00:00']);
        User::factory()->create(['name' => 'Recent Login', 'last_login_at' => '2026-03-02 10:00:00', 'created_at' => '2026-02-01 10:00:00']);

        manageUsersAs(User::factory()->admin()->create(['created_at' => '2026-01-01 00:00:00']))
            ->call('sort', 'last_login_at')
            ->assertSet('sortDirection', 'asc')
            ->assertSeeInOrder(['Older Login', 'Recent Login'])
            ->call('sort', 'last_login_at')
            ->assertSet('sortDirection', 'desc')
            ->assertSeeInOrder(['Recent Login', 'Older Login'])
            ->call('sort', 'last_login_at')
            ->assertSet('sortBy', '')
            ->assertSeeInOrder(['Older Login', 'Recent Login']);
    });

    test('sorting another column starts it ascending', function () {
        manageUsersAs()
            ->call('sort', 'name')
            ->call('sort', 'name')
            ->call('sort', 'email')
            ->assertSet('sortBy', 'email')
            ->assertSet('sortDirection', 'asc');
    });

    test('sorts by status, role, company and sign-in provider', function (string $column, Closure $createFirst, Closure $createSecond) {
        $createFirst()->update(['name' => 'First User']);
        $createSecond()->update(['name' => 'Second User']);

        manageUsersAs(User::factory()->admin()->create(['name' => 'Acting Admin']))
            ->call('sort', $column)
            ->assertSeeInOrder(['First User', 'Second User'])
            ->call('sort', $column)
            ->assertSeeInOrder(['Second User', 'First User']);
    })->with([
        'status' => ['status', fn () => User::factory()->create(), fn () => User::factory()->blocked()->create()],
        'role' => ['role', fn () => User::factory()->shipperAgent()->create(), fn () => User::factory()->create()],
        'company' => [
            'company',
            fn () => User::factory()->shipperAgent(ShipperCompany::factory()->create(['name' => 'Alpha Agency']))->create(),
            fn () => User::factory()->shipperAgent(ShipperCompany::factory()->create(['name' => 'Beta Agency']))->create(),
        ],
        'sign-in provider' => [
            'provider',
            fn () => User::factory()->create(['auth_provider' => 'google']),
            fn () => User::factory()->create(['auth_provider' => 'microsoft']),
        ],
    ]);

    test('labels local development users in the sign-in column', function () {
        manageUsersAs(User::factory()->admin()->create(['auth_provider' => 'dev']))
            ->assertSee('Dev');
    });

    test('sorts by newest first by default', function () {
        User::factory()->create(['name' => 'Older User', 'created_at' => '2026-03-01 10:00:00']);
        User::factory()->create(['name' => 'Newer User', 'created_at' => '2026-03-02 10:00:00']);

        manageUsersAs(User::factory()->admin()->create(['created_at' => '2026-01-01 00:00:00']))
            ->assertSeeInOrder(['Newer User', 'Older User']);
    });

    test('ignores a sort column that is not allowed', function () {
        User::factory()->create(['name' => 'Ana Silva']);

        manageUsersAs()
            ->set('sortBy', 'auth_provider_identity_id; drop table users')
            ->set('sortDirection', 'sideways')
            ->assertOk()
            ->assertSee('Ana Silva');
    });

    test('shows the current page and the number of pages', function () {
        User::factory()->count(ManageUsers::PER_PAGE)->create();

        manageUsersAs()
            ->assertSee('Page 1 of 2')
            ->call('nextPage')
            ->assertSee('Page 2 of 2');
    });

    test('clears the selection when a filter changes', function () {
        $user = User::factory()->create();

        manageUsersAs()
            ->set('selected', [(string) $user->id])
            ->set('nameDraft', 'someone')
            ->assertSet('selected', []);
    });
});

describe('available actions', function () {
    test('offers Verify only when every selected user is pending', function (array $statuses, bool $canVerify) {
        $ids = collect($statuses)->map(fn (UserStatus $status) => (string) User::factory()->create(['status' => $status])->id);

        expect(manageUsersAs()->set('selected', $ids->all())->instance()->canVerify)->toBe($canVerify);
    })->with([
        'nothing selected' => [[], false],
        'all pending' => [[UserStatus::Pending, UserStatus::Pending], true],
        'pending and active' => [[UserStatus::Pending, UserStatus::Active], false],
    ]);

    test('offers Block or Unblock only for a selection with one status', function (array $statuses, ?string $action) {
        $ids = collect($statuses)->map(fn (UserStatus $status) => (string) User::factory()->create(['status' => $status])->id);

        expect(manageUsersAs()->set('selected', $ids->all())->instance()->blockAction)->toBe($action);
    })->with([
        'nothing selected' => [[], null],
        'all active' => [[UserStatus::Active, UserStatus::Active], 'block'],
        'all blocked' => [[UserStatus::Blocked, UserStatus::Blocked], 'unblock'],
        'active and blocked' => [[UserStatus::Active, UserStatus::Blocked], null],
        'with a pending user' => [[UserStatus::Pending], null],
    ]);
});

describe('verify', function () {
    test('activates every selected user with the chosen role and audits each one', function () {
        $admin = User::factory()->admin()->create();
        $users = User::factory()->pending()->count(2)->create();

        manageUsersAs($admin)
            ->set('selected', $users->map(fn (User $user) => (string) $user->id)->all())
            ->set('verifyRole', 'VIEWER')
            ->call('verify')
            ->assertHasNoErrors()
            ->assertSet('selected', []);

        $users->each(function (User $user) use ($admin) {
            $user->refresh();

            expect($user->status)->toBe(UserStatus::Active)
                ->and($user->userRole())->toBe(UserRole::Viewer)
                ->and($user->shipperAgentProfile)->toBeNull()
                ->and($user->auditEntries()->sole())
                ->action->toBe(UserAuditAction::Activated)
                ->performed_by_user_id->toBe($admin->id);
        });
    });

    test('assigns the chosen company to shipper agents', function () {
        $company = ShipperCompany::factory()->create();
        $user = User::factory()->pending()->create();

        manageUsersAs()
            ->set('selected', [(string) $user->id])
            ->set('verifyRole', 'SHIPPER_AGENT')
            ->set('verifyCompanyId', (string) $company->id)
            ->call('verify')
            ->assertHasNoErrors();

        expect($user->fresh()->userRole())->toBe(UserRole::ShipperAgent)
            ->and($user->fresh()->shipperCompany?->id)->toBe($company->id);
    });

    test('requires a role', function () {
        $user = User::factory()->pending()->create();

        manageUsersAs()
            ->set('selected', [(string) $user->id])
            ->call('verify')
            ->assertHasErrors(['verifyRole' => 'The role field is required.']);

        expect($user->fresh()->status)->toBe(UserStatus::Pending);
    });

    test('requires a company for shipper agents', function () {
        $user = User::factory()->pending()->create();

        manageUsersAs()
            ->set('selected', [(string) $user->id])
            ->set('verifyRole', 'SHIPPER_AGENT')
            ->call('verify')
            ->assertHasErrors(['verifyCompanyId' => 'The shipper company field is required.']);

        expect($user->fresh()->status)->toBe(UserStatus::Pending);
    });

    test('rejects an inactive company', function () {
        $company = ShipperCompany::factory()->inactive()->create();
        $user = User::factory()->pending()->create();

        manageUsersAs()
            ->set('selected', [(string) $user->id])
            ->set('verifyRole', 'SHIPPER_AGENT')
            ->set('verifyCompanyId', (string) $company->id)
            ->call('verify')
            ->assertHasErrors(['verifyCompanyId' => 'The selected shipper company is invalid.']);
    });

    test('changes nothing when any selected user is no longer pending', function () {
        $pending = User::factory()->pending()->create();
        $alreadyActive = User::factory()->create();

        manageUsersAs()
            ->set('selected', [(string) $pending->id, (string) $alreadyActive->id])
            ->set('verifyRole', 'ADMIN')
            ->call('verify')
            ->assertHasErrors(['selection']);

        expect($pending->fresh()->status)->toBe(UserStatus::Pending)
            ->and($alreadyActive->fresh()->userRole())->toBe(UserRole::Viewer)
            ->and(AuditUser::query()->count())->toBe(0);
    });

    test('requires a selection', function () {
        manageUsersAs()
            ->set('verifyRole', 'VIEWER')
            ->call('verify')
            ->assertHasErrors(['selection' => 'Select at least one user.']);
    });
});

describe('block and unblock', function () {
    test('blocks every selected user, records the remark and signs them out', function () {
        $admin = User::factory()->admin()->create();
        $users = User::factory()->count(2)->create();
        $users->each(fn (User $user) => DB::table('sessions')->insert([
            'id' => "session-{$user->id}", 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp,
        ]));
        DB::table('sessions')->insert(['id' => 'admin-session', 'user_id' => $admin->id, 'payload' => '', 'last_activity' => now()->timestamp]);

        manageUsersAs($admin)
            ->set('selected', $users->map(fn (User $user) => (string) $user->id)->all())
            ->set('remark', 'Left the agency')
            ->call('block')
            ->assertHasNoErrors();

        $users->each(function (User $user) use ($admin) {
            expect($user->fresh()->status)->toBe(UserStatus::Blocked)
                ->and($user->auditEntries()->sole())
                ->action->toBe(UserAuditAction::Blocked)
                ->remark->toBe('Left the agency')
                ->performed_by_user_id->toBe($admin->id);
        });
        expect(DB::table('sessions')->pluck('id')->all())->toBe(['admin-session']);
    });

    test('unblocks every selected user with the role they had', function () {
        $user = User::factory()->shipperAgent()->blocked()->create();

        manageUsersAs()
            ->set('selected', [(string) $user->id])
            ->set('remark', 'Back at the agency')
            ->call('unblock')
            ->assertHasNoErrors();

        expect($user->fresh()->status)->toBe(UserStatus::Active)
            ->and($user->fresh()->userRole())->toBe(UserRole::ShipperAgent)
            ->and($user->auditEntries()->sole())
            ->action->toBe(UserAuditAction::Unblocked)
            ->remark->toBe('Back at the agency');
    });

    test('records no remark when none is given', function (string $action) {
        $user = User::factory()->create(['status' => $action === 'block' ? UserStatus::Active : UserStatus::Blocked]);

        manageUsersAs()
            ->set('selected', [(string) $user->id])
            ->set('remark', '   ')
            ->call($action)
            ->assertHasNoErrors();

        expect($user->auditEntries()->sole()->remark)->toBeNull();
    })->with(['block', 'unblock']);

    test('rejects a remark that is too long', function () {
        $user = User::factory()->create();

        manageUsersAs()
            ->set('selected', [(string) $user->id])
            ->set('remark', str_repeat('a', ManageUsers::REMARK_MAX_LENGTH + 1))
            ->call('block')
            ->assertHasErrors(['remark' => 'The remark field must not be greater than 1000 characters.']);
    });

    test('changes nothing when the selection mixes statuses', function (string $action) {
        $active = User::factory()->create();
        $blocked = User::factory()->blocked()->create();

        manageUsersAs()
            ->set('selected', [(string) $active->id, (string) $blocked->id])
            ->set('remark', 'Some reason')
            ->call($action)
            ->assertHasErrors(['selection']);

        expect($active->fresh()->status)->toBe(UserStatus::Active)
            ->and($blocked->fresh()->status)->toBe(UserStatus::Blocked)
            ->and(AuditUser::query()->count())->toBe(0);
    })->with(['block', 'unblock']);
});

describe('own account', function () {
    test('administrators cannot select their own row', function () {
        $admin = User::factory()->admin()->create();
        User::factory()->create();

        manageUsersAs($admin)
            ->assertSeeHtml('value="'.User::query()->whereKeyNot($admin->id)->sole()->id.'"')
            ->assertDontSeeHtml('value="'.$admin->id.'"');
    });

    test('administrators cannot act on their own account', function (string $action, UserStatus $otherStatus) {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->create(['status' => $otherStatus]);

        manageUsersAs($admin)
            ->set('selected', [(string) $admin->id, (string) $other->id])
            ->set('verifyRole', 'VIEWER')
            ->call($action)
            ->assertHasErrors(['selection' => 'You cannot change your own account.']);

        expect($admin->fresh()->isAdmin())->toBeTrue()
            ->and($other->fresh()->status)->toBe($otherStatus)
            ->and(AuditUser::query()->count())->toBe(0);
    })->with([
        'verify' => ['verify', UserStatus::Pending],
        'block' => ['block', UserStatus::Active],
        'unblock' => ['unblock', UserStatus::Blocked],
    ]);
});

describe('filter pills', function () {
    test('adds a pill that opens right away, and only once', function () {
        manageUsersAs()
            ->call('addFilter', 'status')
            ->call('addFilter', 'status')
            ->assertSet('openFilters', ['status'])
            ->assertSet('lastAddedFilter', 'status');
    });

    test('removing a pill clears what it filters on', function () {
        User::factory()->blocked()->create(['name' => 'Blocked User']);
        User::factory()->create(['name' => 'Active User']);

        manageUsersAs()
            ->call('addFilter', 'name')
            ->set('names', ['user'])
            ->set('nameDraft', 'active')
            ->call('addFilter', 'status')
            ->set('statuses', ['BLOCKED'])
            ->assertDontSee('Active User')
            ->call('removeFilter', 'status')
            ->assertSet('statuses', [])
            ->assertSet('openFilters', ['name'])
            ->assertSee('Active User');
    });

    test('ignores unknown pills', function () {
        manageUsersAs()
            ->call('addFilter', 'selected')
            ->call('removeFilter', 'selected')
            ->assertSet('openFilters', []);
    });

    test('shows a pill for each filter that comes from the URL', function () {
        Livewire::withQueryParams(['statuses' => ['BLOCKED'], 'createdFrom' => '2026-03-01T10:00'])
            ->actingAs(User::factory()->admin()->create())
            ->test(ManageUsers::class)
            ->assertSet('openFilters', ['status', 'created']);
    });

    test('summarises each pill', function (string $pill, array $values, ?string $summary) {
        $component = manageUsersAs();

        foreach ($values as $property => $value) {
            $component->set($property, $value);
        }

        expect($component->instance()->filterSummary($pill))->toBe($summary);
    })->with([
        'empty' => ['status', [], null],
        'two values' => ['status', ['statuses' => ['ACTIVE', 'BLOCKED']], 'Active, Blocked'],
        'many values' => ['name', ['names' => ['ana', 'rui', 'joão']], 'ana and 2 more'],
        'range' => ['created', ['createdFrom' => '2026-03-01T10:00', 'createdTo' => '2026-03-05T18:30'], '2026-03-01 10:00 – 2026-03-05 18:30'],
        'open-ended range' => ['lastLogin', ['lastLoginTo' => '2026-03-05T18:30'], 'until 2026-03-05 18:30'],
    ]);
});

describe('columns', function () {
    /**
     * The column keys of a component's layout, in order.
     *
     * @return list<string>
     */
    function columnKeys(Testable $component, bool $visibleOnly = false): array
    {
        return collect($component->get('columnLayout'))
            ->when($visibleOnly, fn ($layout) => $layout->where('visible', true))
            ->pluck('key')
            ->values()
            ->all();
    }

    test('starts with every column in the default order', function () {
        expect(columnKeys(manageUsersAs()))->toBe(array_column(UserListColumn::cases(), 'value'));
    });

    test('hides a column and remembers it for that administrator only', function () {
        $admin = User::factory()->admin()->create();

        manageUsersAs($admin)->call('toggleColumn', 'phone');

        expect(columnKeys(manageUsersAs($admin), visibleOnly: true))->not->toContain('phone')
            ->and(columnKeys(manageUsersAs(), visibleOnly: true))->toContain('phone');
    });

    test('keeps at least one column visible', function () {
        $component = manageUsersAs();

        foreach (UserListColumn::cases() as $column) {
            $component->call('toggleColumn', $column->value);
        }

        expect(columnKeys($component, visibleOnly: true))->toBe(['last_login_at']);
    });

    test('moves a column in the Columns menu', function () {
        $component = manageUsersAs()->call('moveColumn', 'status', 0);

        expect(columnKeys($component))->toBe(['status', 'name', 'email', 'phone', 'role', 'company', 'provider', 'created_at', 'last_login_at']);
    });

    test('moves a dragged header among the visible columns, keeping hidden ones in place', function () {
        $component = manageUsersAs()
            ->call('toggleColumn', 'email')
            ->call('toggleColumn', 'phone')
            ->call('moveVisibleColumn', 'role', 1);

        expect(columnKeys($component, visibleOnly: true))->toBe(['name', 'role', 'status', 'company', 'provider', 'created_at', 'last_login_at'])
            ->and(columnKeys($component))->toBe(['name', 'email', 'phone', 'role', 'status', 'company', 'provider', 'created_at', 'last_login_at']);
    });

    test('moves a dragged header to the end', function () {
        $component = manageUsersAs()->call('moveVisibleColumn', 'name', 8);

        expect(columnKeys($component))->toBe(['email', 'phone', 'status', 'role', 'company', 'provider', 'created_at', 'last_login_at', 'name']);
    });

    test('resizes a column within bounds and resets it', function () {
        $admin = User::factory()->admin()->create();
        $widthOf = fn (string $key): int => collect(manageUsersAs($admin)->get('columnLayout'))->firstWhere('key', $key)['width'];

        manageUsersAs($admin)->call('resizeColumn', 'email', 999);
        expect($widthOf('email'))->toBe(UserListColumn::MAX_WIDTH);

        manageUsersAs($admin)->call('resizeColumn', 'email', 10);
        expect($widthOf('email'))->toBe(UserListColumn::MIN_WIDTH);

        manageUsersAs($admin)->call('resetColumnWidth', 'email');
        expect($widthOf('email'))->toBe(UserListColumn::Email->defaultWidth());
    });

    test('fits several columns at once, within bounds, ignoring unknown columns and bad widths', function () {
        $admin = User::factory()->admin()->create();

        manageUsersAs($admin)->call('resizeColumns', ['name' => 133, 'email' => 9999, 'phone' => 'wide', 'password' => 200]);

        $widths = collect(manageUsersAs($admin)->get('columnLayout'))->pluck('width', 'key');

        expect($widths['name'])->toBe(133)
            ->and($widths['email'])->toBe(UserListColumn::MAX_WIDTH)
            ->and($widths['phone'])->toBe(UserListColumn::Phone->defaultWidth())
            ->and($widths)->not->toHaveKey('password');
    });

    test('resets every column', function () {
        $admin = User::factory()->admin()->create();
        manageUsersAs($admin)->call('toggleColumn', 'phone')->call('moveColumn', 'status', 0);

        manageUsersAs($admin)->call('resetColumns');

        expect(columnKeys(manageUsersAs($admin)))->toBe(array_column(UserListColumn::cases(), 'value'))
            ->and(TableLayout::query()->count())->toBe(0);
    });

    test('repairs a saved layout with unknown, repeated or missing columns', function () {
        $admin = User::factory()->admin()->create();
        TableLayout::query()->create(['user_id' => $admin->id, 'table_name' => 'manage-users', 'columns' => [
            ['key' => 'email', 'visible' => true, 'width' => 5000],
            ['key' => 'email', 'visible' => false, 'width' => 100],
            ['key' => 'password', 'visible' => true, 'width' => 100],
        ]]);

        $layout = manageUsersAs($admin)->get('columnLayout');

        expect($layout[0])->toBe(['key' => 'email', 'visible' => true, 'width' => UserListColumn::MAX_WIDTH])
            ->and(array_column($layout, 'key'))->toHaveCount(count(UserListColumn::cases()))
            ->not->toContain('password');
    });

    test('ignores unknown columns', function () {
        $component = manageUsersAs()
            ->call('toggleColumn', 'password')
            ->call('moveColumn', 'password', 0)
            ->call('resizeColumn', 'password', 200);

        expect(columnKeys($component))->toBe(array_column(UserListColumn::cases(), 'value'));
    });

    test('hides the header and cells of a hidden column', function () {
        User::factory()->create(['phone' => '+351912222222']);

        manageUsersAs()
            ->assertSee('+351912222222')
            ->call('toggleColumn', 'phone')
            ->assertDontSee('+351912222222');
    });
});

describe('dialogs', function () {
    test('list the selected users, putting those past the fourth behind a toggle', function () {
        $users = collect(['Ana', 'Bruno', 'Carla', 'Duarte', 'Eva', 'Filipa'])
            ->map(fn (string $name) => User::factory()->pending()->create(['name' => $name, 'email' => strtolower($name).'@example.com']));

        manageUsersAs()
            ->set('selected', $users->map(fn (User $user) => (string) $user->id)->all())
            ->assertSee(['Verify Users', 'Show 2 more'])
            ->assertSee($users->pluck('email')->all());
    });

    test('list up to four selected users without a toggle', function () {
        $users = User::factory()->pending()->count(4)->create();

        manageUsersAs()
            ->set('selected', $users->map(fn (User $user) => (string) $user->id)->all())
            ->assertSee($users->pluck('email')->all())
            ->assertDontSee('more');
    });

    test('title the dialogs for a single user', function () {
        $user = User::factory()->pending()->create();

        manageUsersAs()
            ->set('selected', [(string) $user->id])
            ->assertSee('Verify User')
            ->assertDontSee('Verify Users');
    });
});
