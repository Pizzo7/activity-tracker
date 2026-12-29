<flux:dropdown position="top" align="start" class="max-lg:hidden">
    <button type="button" class="sidebar-person" data-test="sidebar-menu-button">
        <span class="sidebar-person-initials">{{ auth()->user()->initials() }}</span>
        <span class="min-w-0 flex-1">
            <span class="block truncate font-semibold">{{ auth()->user()->name }}</span>
            <span class="block truncate text-xs text-white/75">{{ \App\Models\User::ROLES[auth()->user()->role] }}</span>
        </span>
        <flux:icon.chevrons-up-down class="size-3.5 shrink-0 text-white/75" />
    </button>

    <flux:menu>
        <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
            <flux:avatar
                :name="auth()->user()->name"
                :initials="auth()->user()->initials()"
            />
            <div class="grid flex-1 text-start text-sm leading-tight">
                <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
            </div>
        </div>
        <flux:menu.separator />
        <flux:menu.radio.group>
            <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                {{ __('Settings') }}
            </flux:menu.item>
            <form method="POST" action="{{ route('logout') }}" data-loading-text="Signing you out" class="w-full">
                @csrf
                <flux:menu.item
                    as="button"
                    type="submit"
                    icon="arrow-right-start-on-rectangle"
                    class="w-full cursor-pointer"
                    data-test="logout-button"
                >
                    {{ __('Log out') }}
                </flux:menu.item>
            </form>
        </flux:menu.radio.group>
    </flux:menu>
</flux:dropdown>
