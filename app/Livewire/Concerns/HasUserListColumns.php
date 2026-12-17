<?php

namespace App\Livewire\Concerns;

use App\Enums\UserListColumn;
use App\Models\TableLayout;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;

/**
 * Lets each user arrange the columns of the users table (show/hide, reorder, resize).
 * The arrangement is saved per user in the table_layouts table.
 *
 * @property-read list<array{column: UserListColumn, width: int}> $visibleColumns
 */
trait HasUserListColumns
{
    /**
     * Every column, in display order, with its visibility and width. Only changed through the actions below.
     *
     * @var list<array{key: string, visible: bool, width: int}>
     */
    #[Locked]
    public array $columnLayout = [];

    /**
     * Load the user's saved arrangement (Livewire calls this on mount).
     */
    public function mountHasUserListColumns(): void
    {
        $saved = TableLayout::query()
            ->where('user_id', Auth::id())
            ->where('table_name', $this->columnLayoutTableName())
            ->value('columns');

        $this->columnLayout = $this->normalizedColumnLayout(is_array($saved) ? $saved : []);
    }

    /**
     * The columns currently shown, in order, with their widths.
     *
     * @return list<array{column: UserListColumn, width: int}>
     */
    #[Computed]
    public function visibleColumns(): array
    {
        $columns = [];

        foreach ($this->columnLayout as $entry) {
            if ($entry['visible']) {
                $columns[] = ['column' => UserListColumn::from($entry['key']), 'width' => $entry['width']];
            }
        }

        return $columns;
    }

    /**
     * Show or hide a column. The last visible column cannot be hidden.
     */
    public function toggleColumn(string $key): void
    {
        $index = $this->columnIndex($key);

        if ($index === null) {
            return;
        }

        $isLastVisible = $this->columnLayout[$index]['visible'] && count($this->visibleColumns) === 1;

        if (! $isLastVisible) {
            $this->columnLayout[$index]['visible'] = ! $this->columnLayout[$index]['visible'];
            $this->saveColumnLayout();
        }
    }

    /**
     * Move a column to a position among all columns (the Columns menu lists every column).
     */
    public function moveColumn(string $key, int $position): void
    {
        $index = $this->columnIndex($key);

        if ($index === null) {
            return;
        }

        $layout = $this->columnLayout;
        $entry = $layout[$index];
        array_splice($layout, $index, 1);
        array_splice($layout, max(0, min($position, count($layout))), 0, [$entry]);

        $this->columnLayout = $layout;
        $this->saveColumnLayout();
    }

    /**
     * Move a column to a position among the visible columns (dragging a table header).
     * Hidden columns keep their place relative to the visible ones around them.
     */
    public function moveVisibleColumn(string $key, int $position): void
    {
        if ($this->columnIndex($key) === null) {
            return;
        }

        $otherVisibleKeys = array_values(array_filter(
            array_map(fn (array $entry): ?string => $entry['visible'] && $entry['key'] !== $key ? $entry['key'] : null, $this->columnLayout),
        ));

        $layoutWithout = array_values(array_filter($this->columnLayout, fn (array $entry): bool => $entry['key'] !== $key));
        $targetKey = $otherVisibleKeys[max(0, $position)] ?? null;

        $targetIndex = $targetKey === null
            ? count($layoutWithout)
            : array_search($targetKey, array_column($layoutWithout, 'key'), true);

        $this->moveColumn($key, (int) $targetIndex);
    }

    /**
     * Set a column's width in pixels (kept within sensible bounds).
     */
    public function resizeColumn(string $key, int $width): void
    {
        $index = $this->columnIndex($key);

        if ($index === null) {
            return;
        }

        $this->columnLayout[$index]['width'] = max(UserListColumn::MIN_WIDTH, min($width, UserListColumn::MAX_WIDTH));
        $this->saveColumnLayout();
    }

    /**
     * Set several column widths at once, as measured by "Fit all columns" in the browser.
     * Unknown columns and non-numeric widths are ignored.
     *
     * @param  array<array-key, mixed>  $widths  Column key => width in pixels.
     */
    public function resizeColumns(array $widths): void
    {
        foreach ($widths as $key => $width) {
            $index = $this->columnIndex((string) $key);

            if ($index === null || ! is_numeric($width)) {
                continue;
            }

            $this->columnLayout[$index]['width'] = max(UserListColumn::MIN_WIDTH, min((int) $width, UserListColumn::MAX_WIDTH));
        }

        $this->saveColumnLayout();
    }

    /**
     * Give a column its default width back.
     */
    public function resetColumnWidth(string $key): void
    {
        $column = UserListColumn::tryFrom($key);

        if ($column !== null) {
            $this->resizeColumn($key, $column->defaultWidth());
        }
    }

    /**
     * Go back to the default columns, order and widths.
     */
    public function resetColumns(): void
    {
        $this->columnLayout = $this->normalizedColumnLayout([]);
        unset($this->visibleColumns);

        TableLayout::query()
            ->where('user_id', Auth::id())
            ->where('table_name', $this->columnLayoutTableName())
            ->delete();
    }

    /**
     * The name the layout is saved under.
     */
    private function columnLayoutTableName(): string
    {
        return 'manage-users';
    }

    /**
     * Save the current arrangement for the signed-in user (and forget the cached visible columns).
     */
    private function saveColumnLayout(): void
    {
        unset($this->visibleColumns);

        TableLayout::query()->updateOrCreate(
            ['user_id' => Auth::id(), 'table_name' => $this->columnLayoutTableName()],
            ['columns' => $this->columnLayout],
        );
    }

    /**
     * The position of a column in the layout, or null for an unknown key.
     */
    private function columnIndex(string $key): ?int
    {
        $index = array_search($key, array_column($this->columnLayout, 'key'), true);

        return is_int($index) ? $index : null;
    }

    /**
     * A complete, valid layout from saved data: unknown or repeated columns are dropped, widths are kept
     * within bounds, and columns added to the app since the layout was saved are appended (visible).
     *
     * @param  array<mixed>  $saved
     * @return list<array{key: string, visible: bool, width: int}>
     */
    private function normalizedColumnLayout(array $saved): array
    {
        $layout = [];

        foreach ($saved as $entry) {
            $column = is_array($entry) && is_string($entry['key'] ?? null) ? UserListColumn::tryFrom($entry['key']) : null;

            if ($column === null || array_key_exists($column->value, $layout)) {
                continue;
            }

            $width = is_int($entry['width'] ?? null) ? $entry['width'] : $column->defaultWidth();

            $layout[$column->value] = [
                'key' => $column->value,
                'visible' => ($entry['visible'] ?? true) === true,
                'width' => max(UserListColumn::MIN_WIDTH, min($width, UserListColumn::MAX_WIDTH)),
            ];
        }

        foreach (UserListColumn::cases() as $column) {
            $layout[$column->value] ??= ['key' => $column->value, 'visible' => true, 'width' => $column->defaultWidth()];
        }

        if (! in_array(true, array_column($layout, 'visible'), true)) {
            $layout[UserListColumn::Name->value]['visible'] = true;
        }

        return array_values($layout);
    }
}
