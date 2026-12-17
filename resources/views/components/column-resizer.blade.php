{{--
    The drag handle on the right edge of a table header: drag to resize the column, double-click to fit
    it to its content (shift + double-click gives back the default width). The width changes live in
    the browser and is saved when the drag ends; fitting is measured by the table (see manage-users).
    Expects a <col data-column="{key}"> in the table's colgroup. Props: key.
--}}
@props(['key'])

<div
    wire:sort:ignore
    title="{{ __('Drag to resize, double-click to fit content') }}"
    class="group/resizer absolute inset-y-0 -end-2 z-10 flex w-4 cursor-col-resize items-center justify-center"
    x-data="{
        startX: 0,
        startWidth: 0,
        startTableWidth: 0,
        col: null,
        resizing: false,
        moved: false,
        table: null,
        start(event) {
            this.table = this.$el.closest('table')
            this.col = this.table.querySelector('col[data-column=&quot;{{ $key }}&quot;]')
            this.startX = event.clientX
            this.startWidth = this.$el.parentElement.offsetWidth
            this.startTableWidth = this.table.offsetWidth
            this.$el.setPointerCapture(event.pointerId)
            this.resizing = true
            this.moved = false
        },
        move(event) {
            if (! this.col) return
            let width = Math.min({{ \App\Enums\UserListColumn::MAX_WIDTH }}, Math.max({{ \App\Enums\UserListColumn::MIN_WIDTH }}, this.startWidth + event.clientX - this.startX))
            this.col.style.width = width + 'px'
            this.moved = true
            this.table.style.width = (this.startTableWidth + width - this.startWidth) + 'px'
        },
        end() {
            if (! this.col) return
            if (this.moved) this.$wire.resizeColumn(@js($key), parseInt(this.col.style.width))
            this.col = null
            this.resizing = false
        },
    }"
    x-on:pointerdown.stop.prevent="start($event)"
    x-on:pointermove="move($event)"
    x-on:pointerup="end()"
    x-on:click.stop
    x-on:dblclick.stop="$event.shiftKey ? $wire.resetColumnWidth(@js($key)) : $dispatch('fit-column', { key: @js($key) })"
>
    {{-- A short divider between headers; it grows into a full-height bar on hover and while resizing. --}}
    <span
        class="pointer-events-none h-4 w-px rounded-full bg-zinc-300 transition-all group-hover/resizer:h-full group-hover/resizer:w-0.5 group-hover/resizer:bg-navy-700"
        x-bind:class="resizing && 'h-full! w-0.5! bg-navy-700!'"
    ></span>
</div>
