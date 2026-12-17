@php
    use App\Enums\AuthProvider;
    use App\Enums\UserListColumn;
    use App\Enums\UserRole;
    use App\Enums\UserStatus;
    use App\Livewire\ManageUsers;

    $users = $this->users;
    $visibleColumns = $this->visibleColumns;
    $checkboxColumnWidth = 44;
    $tableWidth = $checkboxColumnWidth + array_sum(array_column($visibleColumns, 'width'));
    $selectedIds = collect($selected)->filter(fn ($id) => is_scalar($id))->map(fn ($id) => (string) $id)->all();
@endphp

<div class="flex flex-col gap-6">
    <flux:heading size="xl" level="1">{{ __('Manage Users') }}</flux:heading>

    <div class="rounded-xl border border-zinc-200 bg-white shadow-xs">
        {{-- Toolbar: filters on the left, actions on the right. --}}
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-zinc-200 px-3 py-2.5">
            <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2" data-test="user-filters">
                <flux:dropdown position="bottom" align="start">
                    <flux:button size="sm" icon="funnel" data-test="add-filter">{{ __('Filter') }}</flux:button>

                    <flux:menu>
                        @foreach (array_keys(ManageUsers::FILTER_PILLS) as $pill)
                            <flux:menu.item wire:click="addFilter('{{ $pill }}')" :disabled="in_array($pill, $openFilters, true)">
                                {{ $this->filterLabel($pill) }}
                            </flux:menu.item>
                        @endforeach
                    </flux:menu>
                </flux:dropdown>

                @foreach ($openFilters as $pill)
                    @php $summary = $this->filterSummary($pill); @endphp

                    <x-popover wire:key="filter-pill-{{ $pill }}" :open="$lastAddedFilter === $pill" data-test="filter-pill-{{ $pill }}">
                        <x-slot:trigger>
                            <div @class([
                                'inline-flex h-8 max-w-80 items-center overflow-hidden rounded-lg border text-sm shadow-xs',
                                'border-navy-700/30 bg-navy-700/5' => $summary !== null,
                                'border-dashed border-zinc-300 bg-white' => $summary === null,
                            ])>
                                <button type="button" class="flex min-w-0 cursor-pointer items-center gap-1.5 ps-2.5 pe-2">
                                    <span class="shrink-0 text-zinc-500">{{ $this->filterLabel($pill) }}</span>
                                    @if ($summary !== null)
                                        <span class="truncate font-medium text-ink">{{ $summary }}</span>
                                    @else
                                        <span class="text-zinc-400 italic">{{ __('any') }}</span>
                                    @endif
                                </button>
                                <button
                                    type="button"
                                    wire:click.stop="removeFilter('{{ $pill }}')"
                                    class="flex h-full cursor-pointer items-center border-s border-inherit px-1.5 text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700"
                                    aria-label="{{ __('Remove the :filter filter', ['filter' => $this->filterLabel($pill)]) }}"
                                >
                                    <flux:icon.x-mark variant="micro" />
                                </button>
                            </div>
                        </x-slot:trigger>

                        @switch($pill)
                            @case('name')
                                <x-filter-terms filter="names" draft="nameDraft" :terms="$names" />
                                @break
                            @case('email')
                                <x-filter-terms filter="emails" draft="emailDraft" :terms="$emails" />
                                @break
                            @case('phone')
                                <x-filter-terms filter="phones" draft="phoneDraft" :terms="$phones" />
                                @break
                            @case('created')
                            @case('lastLogin')
                                <div class="flex flex-col gap-3">
                                    <flux:input size="sm" type="datetime-local" wire:model.live="{{ $pill }}From" :label="__('From (UTC)')" />
                                    <flux:input size="sm" type="datetime-local" wire:model.live="{{ $pill }}To" :label="__('Until (UTC)')" />
                                </div>
                                @break
                            @default
                                @php
                                    [$model, $options] = match ($pill) {
                                        'status' => ['statuses', collect(UserStatus::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])],
                                        'role' => ['roles', collect(UserRole::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])],
                                        'provider' => ['providers', collect(AuthProvider::cases())->mapWithKeys(fn ($case) => [$case->value => $case->label()])],
                                        'company' => ['companies', $this->companyOptions->pluck('name', 'id')],
                                    };
                                @endphp
                                <flux:checkbox.group wire:model.live="{{ $model }}" class="max-h-64 overflow-y-auto">
                                    @forelse ($options as $value => $optionLabel)
                                        <flux:checkbox value="{{ $value }}" :label="$optionLabel" wire:key="{{ $model }}-option-{{ $value }}" />
                                    @empty
                                        <flux:text size="sm">{{ __('Nothing to choose from yet.') }}</flux:text>
                                    @endforelse
                                </flux:checkbox.group>
                        @endswitch
                    </x-popover>
                @endforeach

                @if ($this->hasFilters)
                    <flux:button size="sm" variant="subtle" wire:click="clearFilters" data-test="clear-filters">{{ __('Clear all') }}</flux:button>
                @endif
            </div>

            <div class="flex items-center gap-2">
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
                            <flux:button size="sm" icon="lock-open" wire:click="startBlockOrUnblock" data-test="block-button">{{ __('Unblock') }}</flux:button>
                        @else
                            <flux:button size="sm" variant="danger" icon="no-symbol" wire:click="startBlockOrUnblock" :disabled="$this->blockAction !== 'block'" data-test="block-button">
                                {{ __('Block') }}
                            </flux:button>
                        @endif
                    </div>
                </flux:tooltip>

                <flux:tooltip :content="__('Refresh')">
                    <flux:button size="sm" variant="ghost" icon="arrow-path" wire:click="$refresh" :aria-label="__('Refresh')" data-test="refresh-button" />
                </flux:tooltip>

                <flux:separator vertical class="mx-1 my-1.5" />

                <x-popover align="end" panel-class="w-64 p-2" data-test="columns-menu">
                    <x-slot:trigger>
                        <flux:button size="sm" variant="ghost" icon="view-columns">{{ __('Columns') }}</flux:button>
                    </x-slot:trigger>

                    <flux:text size="sm" class="px-2 pt-1 pb-2">{{ __('Drag to reorder, tick to show.') }}</flux:text>

                    <ul wire:sort="moveColumn" class="flex flex-col">
                        @foreach ($columnLayout as $entry)
                            @php $column = UserListColumn::from($entry['key']); @endphp
                            <li wire:key="column-option-{{ $column->value }}" wire:sort:item="{{ $column->value }}" class="group/option flex items-center gap-2 rounded-md px-1.5 py-1 hover:bg-zinc-50">
                                <span wire:sort:handle class="cursor-grab text-zinc-400 opacity-0 group-hover/option:opacity-100 hover:text-zinc-600" aria-hidden="true">
                                    <flux:icon.bars-2 variant="micro" />
                                </span>
                                <flux:checkbox
                                    wire:sort:ignore
                                    :checked="$entry['visible']"
                                    :disabled="$entry['visible'] && count($visibleColumns) === 1"
                                    wire:click="toggleColumn('{{ $column->value }}')"
                                    :label="$column->label()"
                                />
                            </li>
                        @endforeach
                    </ul>

                    <flux:separator class="my-2" />

                    <div class="flex flex-col gap-0.5">
                        <flux:button size="sm" variant="subtle" icon="arrows-right-left" class="w-full justify-start!" x-on:click="$dispatch('fit-columns')" data-test="fit-columns">
                            {{ __('Fit all columns to content') }}
                        </flux:button>
                        <flux:button size="sm" variant="subtle" icon="arrow-uturn-left" class="w-full justify-start!" wire:click="resetColumns">{{ __('Reset columns') }}</flux:button>
                    </div>
                </x-popover>
            </div>
        </div>

        {{-- The table. Columns can be reordered by dragging their header and resized from its right edge. --}}
        <div class="overflow-x-auto transition-opacity" wire:loading.class="opacity-60">
            <flux:checkbox.group wire:model.live="selected">
                {{--
                    Fitting to content: lay the table out naturally for a moment (auto layout, no set widths),
                    read each header's width, put the fixed layout back and save the measured widths.
                    Only the rows on this page are measured.
                --}}
                <table
                    class="table-fixed border-separate border-spacing-0 text-sm"
                    style="width: {{ $tableWidth }}px; min-width: 100%"
                    x-data="{
                        measure() {
                            const table = this.$el
                            const cols = [...table.querySelectorAll('col[data-column]')]
                            const saved = { layout: table.style.tableLayout, width: table.style.width, minWidth: table.style.minWidth, cols: cols.map((col) => col.style.width) }

                            cols.forEach((col) => col.style.width = '')
                            Object.assign(table.style, { tableLayout: 'auto', width: 'max-content', minWidth: '0' })

                            const widths = {}
                            table.querySelectorAll('thead th[data-column]').forEach((th) => widths[th.dataset.column] = Math.ceil(th.getBoundingClientRect().width) + 4)

                            Object.assign(table.style, { tableLayout: saved.layout, width: saved.width, minWidth: saved.minWidth })
                            cols.forEach((col, index) => col.style.width = saved.cols[index])

                            return widths
                        },
                        fit(key) {
                            const widths = this.measure()
                            key ? $wire.resizeColumn(key, widths[key]) : $wire.resizeColumns(widths)
                        },
                    }"
                    x-on:fit-column.window="fit($event.detail.key)"
                    x-on:fit-columns.window="fit(null)"
                >
                    <colgroup>
                        <col style="width: {{ $checkboxColumnWidth }}px" />
                        @foreach ($visibleColumns as ['column' => $column, 'width' => $width])
                            <col data-column="{{ $column->value }}" style="width: {{ $width }}px" wire:key="col-{{ $column->value }}" />
                        @endforeach
                    </colgroup>

                    <thead>
                        <tr wire:sort="moveVisibleColumn">
                            <th class="border-b border-zinc-200 bg-zinc-50 px-3 py-2.5 text-start">
                                <flux:checkbox.all :aria-label="__('Select all users on this page')" />
                            </th>

                            @foreach ($visibleColumns as ['column' => $column])
                                @php $isSorted = $sortBy === $column->value; @endphp
                                {{-- Click the header to sort (ascending, descending, off); drag it to move the column. --}}
                                <th
                                    wire:key="header-{{ $column->value }}"
                                    data-column="{{ $column->value }}"
                                    wire:sort:item="{{ $column->value }}"
                                    @if ($column->isSortable())
                                        wire:click="sort('{{ $column->value }}')"
                                        aria-sort="{{ $isSorted ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}"
                                    @endif
                                    @class([
                                        'group relative border-b border-zinc-200 bg-zinc-50 px-3 py-2.5 text-start text-xs font-medium tracking-wide uppercase select-none',
                                        'cursor-pointer hover:bg-zinc-100' => $column->isSortable(),
                                        'text-ink' => $isSorted,
                                        'text-zinc-500' => ! $isSorted,
                                    ])
                                >
                                    <div class="flex min-w-0 items-center gap-1">
                                        <span class="truncate">{{ $column->label() }}</span>
                                        @if ($isSorted)
                                            <flux:icon :icon="$sortDirection === 'asc' ? 'arrow-up' : 'arrow-down'" variant="micro" class="shrink-0" />
                                        @elseif ($column->isSortable())
                                            <flux:icon.arrows-up-down variant="micro" class="shrink-0 opacity-0 group-hover:opacity-50" />
                                        @endif
                                    </div>

                                    <x-column-resizer :key="$column->value" />
                                </th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($users as $user)
                            @php $isOwnAccount = $user->is(auth()->user()); @endphp
                            @php $isSelected = in_array((string) $user->id, $selectedIds, true); @endphp

                            <tr wire:key="user-{{ $user->id }}" @class(['bg-sky-50' => $isSelected, 'hover:bg-zinc-50' => ! $isSelected])>
                                <td class="border-b border-zinc-100 px-3 py-2">
                                    {{-- Administrators cannot act on their own account, so their own row has no checkbox. --}}
                                    @unless ($isOwnAccount)
                                        <flux:checkbox :value="(string) $user->id" :aria-label="__('Select :name', ['name' => $user->displayName()])" data-test="select-user" />
                                    @endunless
                                </td>

                                @foreach ($visibleColumns as ['column' => $column])
                                    <td class="truncate border-b border-zinc-100 px-3 py-2 text-zinc-700" wire:key="cell-{{ $user->id }}-{{ $column->value }}">
                                        @switch($column)
                                            @case(UserListColumn::Name)
                                                <div class="flex min-w-0 items-center gap-2">
                                                    <span class="truncate font-medium text-ink" title="{{ $user->name }}">{{ $user->name ?? '—' }}</span>
                                                    @if ($isOwnAccount)
                                                        <flux:badge size="sm" color="zinc">{{ __('You') }}</flux:badge>
                                                    @endif
                                                </div>
                                                @break
                                            @case(UserListColumn::Email)
                                                <span title="{{ $user->email }}">{{ $user->email ?? '—' }}</span>
                                                @break
                                            @case(UserListColumn::Phone)
                                                {{ $user->phone ?? '—' }}
                                                @break
                                            @case(UserListColumn::Status)
                                                <flux:badge size="sm" :color="$user->status->color()">{{ $user->status->label() }}</flux:badge>
                                                @break
                                            @case(UserListColumn::Role)
                                                {{ $user->userRole()?->label() ?? '—' }}
                                                @break
                                            @case(UserListColumn::Company)
                                                <span title="{{ $user->shipperCompany?->name }}">{{ $user->shipperCompany?->name ?? '—' }}</span>
                                                @break
                                            @case(UserListColumn::Provider)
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
                                                @break
                                            @case(UserListColumn::CreatedAt)
                                                {{ $user->created_at?->format('Y-m-d H:i') ?? '—' }}
                                                @break
                                            @case(UserListColumn::LastLoginAt)
                                                @if ($user->last_login_at)
                                                    {{ $user->last_login_at->format('Y-m-d H:i') }}
                                                @else
                                                    <span class="text-zinc-400">{{ __('Never') }}</span>
                                                @endif
                                                @break
                                        @endswitch
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($visibleColumns) + 1 }}" class="px-3 py-14 text-center">
                                    <div class="flex flex-col items-center gap-2">
                                        <flux:icon.users class="size-6 text-zinc-300" />
                                        <flux:text>{{ __('No users match these filters.') }}</flux:text>
                                        @if ($this->hasFilters)
                                            <flux:button size="sm" variant="subtle" wire:click="clearFilters">{{ __('Clear all filters') }}</flux:button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </flux:checkbox.group>
        </div>

        <div class="flex items-center justify-between gap-4 px-3 py-2" data-test="pagination">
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
    <flux:modal name="verify-users" class="w-full max-w-[31rem]">
        <form wire:submit="verify" class="flex flex-col">
            <div class="flex flex-col">
                <flux:heading size="lg">{{ trans_choice('{1} Verify User|[2,*] Verify Users', count($this->selectedUsers)) }}</flux:heading>
                <div class="mx-auto mt-2.5 mb-6 h-px w-[calc(100%-1.5rem)] bg-zinc-200"></div>
            </div>

            {{-- The body is inset from the dialog edges so it sits centred under the title. --}}
            <div class="flex flex-col gap-4 px-6">
                <x-selected-users :users="$this->selectedUsers" class="py-4"/>

                <flux:radio.group wire:model.live="verifyRole" :label="__('Role')" variant="segmented" size="sm">
                    @foreach (UserRole::cases() as $roleOption)
                        <flux:radio :value="$roleOption->value" :label="$roleOption->label()" />
                    @endforeach
                </flux:radio.group>

                @if ($verifyRole === UserRole::ShipperAgent->value)
                    <flux:select wire:model.live="verifyCompanyId" :label="__('Shipper company')" :placeholder="__('Choose a company...')">
                        @foreach ($this->assignableCompanies as $companyOption)
                            <flux:select.option :value="$companyOption->id" wire:key="company-option-{{ $companyOption->id }}">{{ $companyOption->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                @endif

                <flux:error name="selection" />
            </div>

            <div class="-me-2 -mb-2 mt-6 flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button size="sm" variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button size="sm" type="submit" variant="primary">{{ __('Verify') }}</flux:button>
            </div>
        </form>
    </flux:modal>

    {{-- Block / Unblock dialog --}}
    <flux:modal name="block-users" class="w-full max-w-[31rem]">
        @php $isUnblock = $this->blockAction === 'unblock'; @endphp
        <form wire:submit="{{ $isUnblock ? 'unblock' : 'block' }}" class="flex flex-col">
            <div class="flex flex-col">
                <flux:heading size="lg" class="flex items-center gap-1.5">
                    @if ($isUnblock)
                        {{ trans_choice('{1} Unblock User|[2,*] Unblock Users', count($this->selectedUsers)) }}
                    @else
                        {{ trans_choice('{1} Block User|[2,*] Block Users', count($this->selectedUsers)) }}
                        <flux:tooltip :content="__('They will be signed out immediately.')" position="right">
                            <flux:icon.information-circle variant="mini" class="cursor-help text-zinc-400 hover:text-zinc-600" tabindex="0" />
                        </flux:tooltip>
                    @endif
                </flux:heading>
                <div class="mx-auto mt-2.5 mb-6 h-px w-[calc(100%-1.5rem)] bg-zinc-200"></div>
            </div>

            <div class="flex flex-col gap-4 px-6">
                <x-selected-users :users="$this->selectedUsers" class="py-4"/>

                <flux:textarea
                    wire:model="remark"
                    :label="__('Remark')"
                    :badge="__('Optional')"
                    rows="3"
                    maxlength="{{ ManageUsers::REMARK_MAX_LENGTH }}"
                />

                <flux:error name="selection" />
            </div>

            <div class="-me-2 -mb-2 mt-6 flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button size="sm" variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button size="sm" type="submit" :variant="$isUnblock ? 'primary' : 'danger'">
                    {{ $isUnblock ? __('Unblock') : __('Block') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>
</div>
