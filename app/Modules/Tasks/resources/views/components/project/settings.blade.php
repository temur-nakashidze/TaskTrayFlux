<flux:modal name="project-settings" flyout variant="floating">
    <form wire:submit="saveVisibilitySettings" class="space-y-6">
        <div>
            <flux:heading size="lg">Project Settings</flux:heading>
            <flux:text class="mt-2">Choose which features appear in this project.</flux:text>
        </div>
        <flux:fieldset>
            <div class="space-y-4">
                <flux:switch wire:model="showWorkbench" label="Show Workbench"
                    description="Keep the Workbench shortcut and task controls visible. Workbench data and timers remain saved while hidden." />

                <flux:separator variant="subtle" />

                <flux:switch wire:model="showShelves" label="Show Shelves"
                    description="Show shelves on the project page. Existing shelves and their contents remain saved while hidden." />
            </div>
        </flux:fieldset>

        <div class="flex">
            <flux:spacer />

            <flux:button type="submit" variant="filled-bordered" wire:loading.attr="disabled">Save changes</flux:button>
        </div>
    </form>
</flux:modal>
