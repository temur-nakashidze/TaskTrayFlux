export default function branchedNavItem({ expanded = false } = {}) {
    return {
        expanded,
        timer: null,

        showFlyout() {
            clearTimeout(this.timer);

            const fly = this.$refs.flyout;

            // Only in the collapsed rail; in expanded mode the flyout is just the inline subtree
            if (!fly || fly.matches(":popover-open")) return;
            if (!this.$el.closest("[data-flux-sidebar-collapsed-desktop]"))
                return;

            fly.showPopover();
            this.placeFlyout();
        },

        placeFlyout() {
            const fly = this.$refs.flyout;
            const square = this.$el.querySelector("[data-nav-square]");

            if (!fly || !square) return;

            const rect = square.getBoundingClientRect();

            fly.style.inset = "auto";
            fly.style.margin = "0";
            fly.style.left = `${rect.right + 8}px`;
            fly.style.top = `${rect.top}px`;

            const height = fly.offsetHeight;

            if (rect.top + height > window.innerHeight - 8) {
                fly.style.top = `${Math.max(8, window.innerHeight - height - 8)}px`;
            }
        },

        hideFlyout(delay = 200) {
            clearTimeout(this.timer);

            this.timer = setTimeout(() => {
                const fly = this.$refs.flyout;

                if (fly?.matches(":popover-open")) fly.hidePopover();
            }, delay);
        },
    };
}
