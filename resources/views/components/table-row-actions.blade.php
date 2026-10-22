<div
    class="table-row-actions"
    x-cloak
    x-show="actionCount > 0"
    x-id="['table-row-menu']"
    x-data="{
        expanded: false,
        actionCount: 0,
        observer: null,
        init() {
            this.updateActions();
            this.observer = new MutationObserver(() => this.updateActions());
            this.observer.observe(this.$refs.menu, { childList: true, subtree: true });
        },
        destroy() {
            this.observer.disconnect();
        },
        updateActions() {
            this.closeMenu();
            this.actionCount = this.$refs.menu.querySelectorAll('a[href], button').length;
            if (this.actionCount > 1) {
                this.$refs.menu.setAttribute('popover', 'auto');
            } else {
                this.$refs.menu.removeAttribute('popover');
            }
        },
        closeMenu() {
            if (this.$refs.menu.hasAttribute('popover')) this.$refs.menu.hidePopover();
            this.expanded = false;
        },
        toggleMenu() {
            const menu = this.$refs.menu;
            menu.togglePopover();
            this.expanded = menu.matches(':popover-open');
            if (!this.expanded) return;

            const trigger = this.$refs.trigger.getBoundingClientRect();
            menu.style.maxHeight = `${Math.max(0, Math.max(window.innerHeight - trigger.bottom - 16, trigger.top - 16))}px`;
            const bounds = menu.getBoundingClientRect();
            const top = trigger.bottom + 8 + bounds.height <= window.innerHeight - 8
                ? trigger.bottom + 8
                : Math.max(8, trigger.top - bounds.height - 8);
            const left = Math.max(8, Math.min(trigger.right - bounds.width, window.innerWidth - bounds.width - 8));
            menu.style.top = `${top}px`;
            menu.style.left = `${left}px`;
            menu.querySelector('a[href], button:not([disabled])')?.focus({ preventScroll: true });
        }
    }"
    x-on:scroll.window.capture="if (expanded && !$refs.menu.contains($event.target)) closeMenu()"
    x-on:resize.window="closeMenu()"
    x-on:modal-closed.window="closeMenu()"
    x-on:click.stop
>
    <x-filament::button
        color="gray" size="sm" icon="heroicon-m-chevron-down" icon-position="after"
        x-ref="trigger"
        x-show="actionCount > 1"
        x-bind:popovertarget="$id('table-row-menu')"
        x-bind:aria-expanded="expanded"
        x-on:click.prevent.stop="toggleMenu()"
    >
        Aksi
    </x-filament::button>

    {{-- Native top layer escapes modal containment while retaining its focus scope. --}}
    <div
        popover="auto"
        x-bind:id="$id('table-row-menu')"
        x-ref="menu"
        class="table-row-actions-menu"
        x-bind:class="{ 'table-row-actions-single': actionCount === 1 }"
        x-on:toggle="expanded = $event.newState === 'open'"
        x-on:click.capture="closeMenu()"
        x-on:click.stop
        x-on:keydown.escape="if (actionCount > 1) { $event.preventDefault(); $event.stopPropagation(); closeMenu(); $refs.trigger.focus({ preventScroll: true }); }"
    >
        {{ $slot }}
    </div>
</div>
