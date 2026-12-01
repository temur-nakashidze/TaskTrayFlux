export default (projects = []) => ({
    projects: projects.filter((project) =>
        project.trays.length > 0 ||
        project.shelves.some((shelf) => shelf.trays.length > 0),
    ),
    activeTaskId: null,
    activeProject: null,
    activeShelf: null,
    closeTimer: null,
    anchors: {
        projectsMenu: null,
        projectMenu: null,
        shelfMenu: null,
    },

    openProjects(taskId, trigger) {
        this.keepOpen();
        this.activeTaskId = Number(taskId);
        this.activeProject = null;
        this.activeShelf = null;
        this.anchors.projectsMenu = trigger;
        this.showPopover("projectsMenu", trigger);
        this.hidePopover("projectMenu");
        this.hidePopover("shelfMenu");
    },

    showProject(project, trigger) {
        this.keepOpen();
        this.activeProject = project;
        this.activeShelf = null;
        this.anchors.projectMenu = trigger;
        this.showPopover("projectMenu", trigger);
        this.hidePopover("shelfMenu");
    },

    showShelf(shelf, trigger) {
        this.keepOpen();
        this.activeShelf = shelf;
        this.anchors.shelfMenu = trigger;
        this.showPopover("shelfMenu", trigger);
    },

    showPopover(name, anchor) {
        const popover = this.$refs[name];

        if (!popover) return;

        if (!popover.matches(":popover-open")) popover.showPopover();

        this.$nextTick(() => requestAnimationFrame(() => this.placePopover(popover, anchor)));
    },

    placePopover(popover, anchor) {
        if (!popover.matches(":popover-open") || !anchor?.isConnected) return;

        const anchorRect = anchor.getBoundingClientRect();
        const popoverWidth = popover.offsetWidth;
        const popoverHeight = popover.offsetHeight;
        const right = anchorRect.right + 6;
        const left = right + popoverWidth > window.innerWidth - 8
            ? Math.max(8, anchorRect.left - popoverWidth - 6)
            : right;
        const top = Math.max(8, Math.min(anchorRect.top, window.innerHeight - popoverHeight - 8));

        popover.style.inset = "auto";
        popover.style.margin = "0";
        popover.style.left = `${left}px`;
        popover.style.top = `${top}px`;
    },

    repositionOpenMenus() {
        for (const name of Object.keys(this.anchors)) {
            const anchor = this.anchors[name];
            const popover = this.$refs[name];

            if (anchor && popover?.matches(":popover-open")) {
                this.placePopover(popover, anchor);
            }
        }
    },

    hidePopover(name) {
        const popover = this.$refs[name];

        if (popover?.matches(":popover-open")) popover.hidePopover();
    },

    keepOpen() {
        clearTimeout(this.closeTimer);
    },

    scheduleClose() {
        clearTimeout(this.closeTimer);
        this.closeTimer = setTimeout(() => this.closeMenus(), 220);
    },

    closeMenus() {
        clearTimeout(this.closeTimer);
        this.hidePopover("shelfMenu");
        this.hidePopover("projectMenu");
        this.hidePopover("projectsMenu");
        this.activeTaskId = null;
        this.activeProject = null;
        this.activeShelf = null;
        this.anchors.projectsMenu = null;
        this.anchors.projectMenu = null;
        this.anchors.shelfMenu = null;
    },

    moveTo(trayId) {
        if (!this.activeTaskId || !trayId) return;

        const taskId = this.activeTaskId;
        this.closeMenus();
        window.dispatchEvent(new CustomEvent("task-move-dismiss-context-menu"));
        this.$wire.moveTaskToTray(taskId, Number(trayId));
    },
});
