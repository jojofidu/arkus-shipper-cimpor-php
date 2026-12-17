<div class="flex flex-col gap-6">
    <flux:heading size="xl" level="1">{{ __('Manage Users') }}</flux:heading>

    {{-- Filters: within one filter any value may match; across filters all must match. --}}
    <div class="grid items-start gap-4 rounded-xl border border-zinc-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6" data-test="user-filters">
        <x-filter-terms :label="__('Name')" filter="names" draft="nameDraft" :terms="$names" />
        <x-filter-terms :label="__('Email')" filter="emails" draft="emailDraft" :terms="$emails" />
        <x-filter-terms :label="__('Phone')" filter="phones" draft="phoneDraft" :terms="$phones" />

        <x-filter-choice
            :label="__('Status')"
            model="statuses"
            :selected="$statuses"
            :options="collect(\App\Enums\UserStatus::cases())->mapWithKeys(fn ($option) => [$option->value => $option->label()])->all()"
        />

        <x-filter-choice
            :label="__('Role')"
            model="roles"
            :selected="$roles"
            :options="collect(\App\Enums\UserRole::cases())->mapWithKeys(fn ($option) => [$option->value => $option->label()])->all()"
        />

        <x-filter-choice
            :label="__('Shipper company')"
            model="companies"
            :selected="$companies"
            :options="$this->companyOptions->pluck('name', 'id')->all()"
        />

        <x-filter-choice
            :label="__('Sign-in')"
            model="providers"
            :selected="$providers"
            :options="collect(\App\Enums\AuthProvider::cases())->mapWithKeys(fn ($option) => [$option->value => $option->label()])->all()"
        />

        <flux:input size="sm" type="datetime-local" wire:model.live="createdFrom" :label="__('Created from (UTC)')" />
        <flux:input size="sm" type="datetime-local" wire:model.live="createdTo" :label="__('Created until (UTC)')" />
        <flux:input size="sm" type="datetime-local" wire:model.live="lastLoginFrom" :label="__('Last login from (UTC)')" />
        <flux:input size="sm" type="datetime-local" wire:model.live="lastLoginTo" :label="__('Last login until (UTC)')" />

        @if ($this->hasFilters)
            <div class="flex items-end self-end">
                <flux:button size="sm" variant="subtle" icon="x-mark" wire:click="clearFilters">{{ __('Clear filters') }}</flux:button>
            </div>
        @endif
    </div>

    {{-- Bulk actions --}}
    <div class="flex flex-wrap items-center justify-end gap-3">
        <div class="flex gap-2">
            <flux:tooltip :content="__('Select pending users only')" :disabled="$this->canVerify">
                <div>
                    <flux:button size="sm" variant="primary" icon="check-badge" wire:click="startVerify" :disabled="! $this->canVerify" data-test="verify-button">
                        {{ __('Verify') }}
                    </flux:button>
                </div>
            </flux:tooltip>

            <flux:tooltip :content="__('Select only active users, or only blocked users')" :disabled="$this->blockAction !== null">
                <div>
                    @if ($this->blockAction === 'unblock')
                        <flux:button size="sm" icon="lock-open" wire:click="startBlockOrUnblock" data-test="block-button">
                            {{ __('Unblock') }}
                        </flux:button>
                    @else
                        <flux:button size="sm" variant="danger" icon="no-symbol" wire:click="startBlockOrUnblock" :disabled="$this->blockAction !== 'block'" data-test="block-button">
                            {{ __('Block') }}
                        </flux:button>
                    @endif
                </div>
            </flux:tooltip>

            <flux:button size="sm" variant="ghost" icon="arrow-path" wire:click="$refresh" data-test="refresh-button">{{ __('Refresh') }}</flux:button>
        </div>
    </div>

    {{-- User list --}}
    <div class="rounded-xl border border-zinc-200 bg-white px-4">
        <flux:checkbox.group wire:model.live="selected">
            <flux:table>
                <flux:table.columns>
                    <flux:table.column class="w-8">
                        <flux:checkbox.all :aria-label="__('Select all users on this page')" />
                    </flux:table.column>

                    {{-- A null column key means the column is not sortable. --}}
                    @foreach ([
                        ['name', __('Name')],
                        ['email', __('Email')],
                        [null, __('Phone')],
                        ['status', __('Status')],
                        ['role', __('Role')],
                        ['company', __('Shipper company')],
                        ['auth_provider', __('Sign-in')],
                        ['created_at', __('Created (UTC)')],
                        ['last_login_at', __('Last login (UTC)')],
                    ] as [$column, $label])
                        @if ($column)
                            <flux:table.column sortable :sorted="$sortBy === $column" :direction="$sortDirection" wire:click="sort('{{ $column }}')" class="whitespace-nowrap">{{ $label }}</flux:table.column>
                        @else
                            <flux:table.column>{{ $label }}</flux:table.column>
                        @endif
                    @endforeach
                </flux:table.columns>

                <flux:table.rows>
                    @forelse ($this->users as $user)
                        <flux:table.row :key="$user->id">
                            <flux:table.cell>
                                {{-- Administrators cannot act on their own account, so their own row has no checkbox. --}}
                                @unless ($user->is(auth()->user()))
                                    <flux:checkbox :value="(string) $user->id" :aria-label="__('Select :name', ['name' => $user->displayName()])" data-test="select-user" />
                                @endunless
                            </flux:table.cell>

                            <flux:table.cell variant="strong">
                                <div class="flex items-center gap-2">
                                    <span>{{ $user->name ?? '—' }}</span>
                                    @if ($user->is(auth()->user()))
                                        <flux:badge size="sm" color="zinc">{{ __('You') }}</flux:badge>
                                    @endif
                                </div>
                            </flux:table.cell>

                            <flux:table.cell>{{ $user->email ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $user->phone ?? '—' }}</flux:table.cell>

                            <flux:table.cell>
                                <flux:badge size="sm" :color="$user->status->color()">{{ $user->status->label() }}</flux:badge>
                            </flux:table.cell>

                            <flux:table.cell>{{ $user->userRole()?->label() ?? '—' }}</flux:table.cell>
                            <flux:table.cell>{{ $user->shipperCompany?->name ?? '—' }}</flux:table.cell>

                            <flux:table.cell class="whitespace-nowrap" data-test="sign-in-provider">
                                @if ($provider = $user->authProvider())
                                    <span class="inline-flex items-center gap-1.5">
                                        <x-provider-logo :provider="$provider" class="size-3.5" />
                                        {{ $provider->label() }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-zinc-500">
                                        <flux:icon.wrench-screwdriver variant="micro" />
                                        {{ __('Dev') }}
                                    </span>
                                @endif
                            </flux:table.cell>

                            <flux:table.cell class="whitespace-nowrap">{{ $user->created_at?->format('Y-m-d H:i') ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="whitespace-nowrap">{{ $user->last_login_at?->format('Y-m-d H:i') ?? __('Never') }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="10" class="py-10 text-center">{{ __('No users match the filters.') }}</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:checkbox.group>

        @php($users = $this->users)
        <div class="flex items-center justify-between gap-4 border-t border-zinc-200 py-3" data-test="pagination">
            <flux:text size="sm">
                {{ __('Page :page of :pages', ['page' => $users->currentPage(), 'pages' => max($users->lastPage(), 1)]) }}
            </flux:text>

            <div class="flex gap-1">
                <flux:button size="sm" variant="ghost" icon="chevron-left" wire:click="previousPage" :disabled="$users->onFirstPage()" :aria-label="__('Previous page')" />
                <flux:button size="sm" variant="ghost" icon="chevron-right" wire:click="nextPage" :disabled="! $users->hasMorePages()" :aria-label="__('Next page')" />
            </div>
        </div>
    </div>

    {{-- Verify dialog --}}
    <flux:modal name="verify-users" class="w-full max-w-lg">
        <form wire:submit="verify" class="flex flex-col gap-6">
            <div>
                <flux:heading size="lg">
                    {{ trans_choice('{1} Verify :count user|[2,*] Verify :count users', count($this->selectedUsers)) }}
                </flux:heading>
                <flux:text class="mt-1">{{ __('Verified users become active and can use Arkus with the role you choose.') }}</flux:text>
            </div>

            <x-selected-users :users="$this->selectedUsers" />

            <flux:radio.group wire:model.live="verifyRole" :label="__('Role')">
                @foreach (\App\Enums\UserRole::cases() as $roleOption)
                    <flux:radio :value="$roleOption->value" :label="$roleOption->label()" :description="$roleOption->description()" />
                @endforeach
            </flux:radio.group>

            @if ($verifyRole === \App\Enums\UserRole::ShipperAgent->value)
                <flux:select wire:model.live="verifyCompanyId" :label="__('Shipper company')" :placeholder="__('Choose a company...')">
                    @foreach ($this->assignableCompanies as $companyOption)
                        <flux:select.option :value="$companyOption->id" wire:key="company-option-{{ $companyOption->id }}">{{ $companyOption->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            @endif

            @if ($selectedRole = \App\Enums\UserRole::tryFrom($verifyRole))
                @php($selectedCompany = $this->assignableCompanies->firstWhere('id', (int) $verifyCompanyId))
                <flux:callout icon="information-circle" color="sky" data-test="verify-summary">
                    <flux:callout.text>
                        @if ($selectedRole->requiresShipperCompany())
                            {{ trans_choice(
                                '{1} The role :role and the company :company will be applied to the selected user.|[2,*] The role :role and the company :company will be applied to all :count selected users.',
                                count($this->selectedUsers),
                                ['role' => $selectedRole->label(), 'company' => $selectedCompany?->name ?? __('(not chosen yet)')],
                            ) }}
                        @else
                            {{ trans_choice(
                                '{1} The role :role will be applied to the selected user.|[2,*] The role :role will be applied to all :count selected users.',
                                count($this->selectedUsers),
                                ['role' => $selectedRole->label()],
                            ) }}
                        @endif
                    </flux:callout.text>
                </flux:callout>
            @endif

            <flux:error name="selection" />

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('Verify') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Block / Unblock dialog --}}
    <flux:modal name="block-users" class="w-full max-w-lg">
        @php($isUnblock = $this->blockAction === 'unblock')
        <form wire:submit="{{ $isUnblock ? 'unblock' : 'block' }}" class="flex flex-col gap-6">
            <div>
                <flux:heading size="lg">
                    @if ($isUnblock)
                        {{ trans_choice('{1} Unblock :count user|[2,*] Unblock :count users', count($this->selectedUsers)) }}
                    @else
                        {{ trans_choice('{1} Block :count user|[2,*] Block :count users', count($this->selectedUsers)) }}
                    @endif
                </flux:heading>
                <flux:text class="mt-1">
                    @if ($isUnblock)
                        {{ __('Unblocked users can use Arkus again, with the role they had before.') }}
                    @else
                        {{ __('Blocked users are signed out immediately and cannot use Arkus until they are unblocked.') }}
                    @endif
                </flux:text>
            </div>

            <x-selected-users :users="$this->selectedUsers" />

            <flux:textarea wire:model="remark" :label="__('Remark (optional)')" :placeholder="__('Why is this being done?')" rows="3" maxlength="{{ \App\Livewire\ManageUsers::REMARK_MAX_LENGTH }}" />

            @if (count($this->selectedUsers) > 1)
                <flux:callout icon="information-circle" color="sky">
                    <flux:callout.text>
                        {{ __('The same remark will be recorded for every one of the :count selected users.', ['count' => count($this->selectedUsers)]) }}
                    </flux:callout.text>
                </flux:callout>
            @endif

            <flux:error name="selection" />

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" :variant="$isUnblock ? 'primary' : 'danger'">
                    {{ $isUnblock ? __('Unblock') : __('Block') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
