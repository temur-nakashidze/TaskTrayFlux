export default (
    model,
    initial = "",
    savedEvent = "blueprint-saved",
    placeholder = "Write your blueprint… try # for a heading or - for a list",
    autosave = null, // { method, id, delay }
) => {
    let editor;
    let dirty = false;
    let destroyed = false;
    let timer;

    const onUnload = (e) => {
        if (dirty) {
            e.preventDefault();
            e.returnValue = "";
        }
    };
    const onNavigate = (e) => {
        // with autosave the editor flushes itself, so no confirm dialog
        if (
            dirty &&
            !autosave &&
            !confirm("You have unsaved changes. Leave without saving?")
        ) {
            e.preventDefault();
        }
    };

    return {
        tick: 0,

        async init() {
            window.addEventListener("beforeunload", onUnload);
            document.addEventListener("livewire:navigate", onNavigate);
            this.$wire.$on(savedEvent, () => (dirty = false));

            // $refs can resolve to a nested Alpine scope (e.g. inside the
            // context menu), so look the element up from the root instead.
            const element =
                this.$root.querySelector("[data-editor]") ?? this.$refs.editor;

            if (!element) {
                console.error("[markdownEditor] editor element not found");
                return;
            }

            try {
                const [
                    { Editor },
                    { default: StarterKit },
                    { Markdown },
                    { Placeholder },
                ] = await Promise.all([
                    import("@tiptap/core"),
                    import("@tiptap/starter-kit"),
                    import("@tiptap/markdown"),
                    import("@tiptap/extensions"),
                ]);

                if (destroyed) return;

                editor = new Editor({
                    element,
                    extensions: [
                        StarterKit,
                        Markdown,
                        Placeholder.configure({ placeholder }),
                    ],
                    content: initial,
                    contentType: "markdown",
                    editorProps: {
                        attributes: {
                            class: "prose prose-zinc dark:prose-invert max-w-none min-h-64 focus:outline-none [overflow-wrap:anywhere]",
                        },
                    },
                    onUpdate: ({ editor }) => {
                        dirty = true;

                        if (autosave) {
                            clearTimeout(timer);
                            timer = setTimeout(
                                () => this.save(),
                                autosave.delay ?? 800,
                            );
                        } else {
                            this.$wire.$set(model, editor.getMarkdown(), false);
                        }
                    },
                    onBlur: () => this.save(),
                    onTransaction: () => this.tick++,
                });
            } catch (error) {
                console.error("[markdownEditor] failed to start", error);
            }
        },

        async save() {
            clearTimeout(timer);
            if (!autosave || !dirty || !editor) return;

            const markdown = editor.getMarkdown();
            dirty = false; // typing during the request sets it back to true

            try {
                await this.$wire.$call(autosave.method, autosave.id, markdown);
            } catch (error) {
                dirty = true;
                console.error("[markdownEditor] autosave failed", error);
            }
        },

        focusEnd() {
            editor?.commands.focus("end");
        },

        run(command, attrs) {
            editor
                ?.chain()
                .focus()
                [command](...(attrs ? [attrs] : []))
                .run();
        },

        isActive(name, attrs) {
            void this.tick;
            return editor?.isActive(name, ...(attrs ? [attrs] : [])) ?? false;
        },

        destroy() {
            destroyed = true;
            this.save(); // best-effort flush, before the editor is torn down
            window.removeEventListener("beforeunload", onUnload);
            document.removeEventListener("livewire:navigate", onNavigate);
            editor?.destroy();
        },
    };
};
