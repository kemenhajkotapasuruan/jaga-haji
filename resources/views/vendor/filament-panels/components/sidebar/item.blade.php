@props([
    'active' => false,
    'activeChildItems' => false,
    'activeIcon' => null,
    'badge' => null,
    'badgeColor' => null,
    'badgeTooltip' => null,
    'childItems' => [],
    'first' => false,
    'grouped' => false,
    'icon' => null,
    'last' => false,
    'shouldOpenUrlInNewTab' => false,
    'sidebarCollapsible' => true,
    'subGrouped' => false,
    'url',
])

@php
    $sidebarCollapsible = $sidebarCollapsible && filament()->isSidebarCollapsibleOnDesktop();
    $hasChildren = filled($childItems);
    $storageKey = 'jaga_haji_submenu_' . \Illuminate\Support\Str::slug(strip_tags((string) $slot));
@endphp

<li
    @if ($hasChildren)
        x-data="{
            key: @js($storageKey),
            open: @js($active || $activeChildItems),
            init() {
                const saved = localStorage.getItem(this.key);
                if (@js($activeChildItems)) {
                    this.open = true;
                } else if (saved !== null) {
                    this.open = saved === '1';
                }
            },
            toggle() {
                this.open = ! this.open;
                localStorage.setItem(this.key, this.open ? '1' : '0');
            },
        }"
    @endif
    {{
        $attributes->class([
            'fi-sidebar-item',
            'fi-active fi-sidebar-item-active' => $active,
            'flex flex-col gap-y-1' => $active || $activeChildItems || $hasChildren,
        ])
    }}
>
    <div class="fi-sidebar-item-row">
        <a
            {{ \Filament\Support\generate_href_html($url, $shouldOpenUrlInNewTab) }}
            x-on:click="window.matchMedia(`(max-width: 1024px)`).matches && $store.sidebar.close()"
            @if ($sidebarCollapsible)
                x-data="{ tooltip: false }"
                x-effect="
                    tooltip = $store.sidebar.isOpen
                        ? false
                        : {
                              content: @js($slot->toHtml()),
                              placement: document.dir === 'rtl' ? 'left' : 'right',
                              theme: $store.theme,
                          }
                "
                x-tooltip.html="tooltip"
            @endif
            @class([
                'fi-sidebar-item-button relative flex flex-1 min-w-0 items-center justify-center gap-x-3 rounded-lg px-2 py-2 outline-none transition duration-75',
                'hover:bg-gray-100 focus-visible:bg-gray-100 dark:hover:bg-white/5 dark:focus-visible:bg-white/5' => filled($url),
                'bg-gray-100 dark:bg-white/5' => $active,
            ])
        >
            @if (filled($icon) && ((! $subGrouped) || $sidebarCollapsible))
                <x-filament::icon
                    :icon="($active && $activeIcon) ? $activeIcon : $icon"
                    :x-show="($subGrouped && $sidebarCollapsible) ? '! $store.sidebar.isOpen' : false"
                    @class([
                        'fi-sidebar-item-icon h-6 w-6',
                        'text-gray-400 dark:text-gray-500' => ! $active,
                        'text-primary-600 dark:text-primary-400' => $active,
                    ])
                />
            @endif

            @if ((blank($icon) && $grouped) || $subGrouped)
                <div
                    @if (filled($icon) && $subGrouped && $sidebarCollapsible)
                        x-show="$store.sidebar.isOpen"
                    @endif
                    class="fi-sidebar-item-grouped-border relative flex h-6 w-6 items-center justify-center"
                >
                    @if (! $first)
                        <div
                            class="absolute -top-1/2 bottom-1/2 w-px bg-gray-300 dark:bg-gray-600"
                        ></div>
                    @endif

                    @if (! $last)
                        <div
                            class="absolute -bottom-1/2 top-1/2 w-px bg-gray-300 dark:bg-gray-600"
                        ></div>
                    @endif

                    <div
                        @class([
                            'relative h-1.5 w-1.5 rounded-full',
                            'bg-gray-400 dark:bg-gray-500' => ! $active,
                            'bg-primary-600 dark:bg-primary-400' => $active,
                        ])
                    ></div>
                </div>
            @endif

            <span
                @if ($sidebarCollapsible)
                    x-show="$store.sidebar.isOpen"
                    x-transition:enter="lg:transition lg:delay-100"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                @endif
                @class([
                    'fi-sidebar-item-label flex-1 truncate text-sm font-medium',
                    'text-gray-700 dark:text-gray-200' => ! $active,
                    'text-primary-600 dark:text-primary-400' => $active,
                ])
            >
                {{ $slot }}
            </span>

            @if (filled($badge))
                <span
                    @if ($sidebarCollapsible)
                        x-show="$store.sidebar.isOpen"
                        x-transition:enter="lg:transition lg:delay-100"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                    @endif
                >
                    <x-filament::badge
                        :color="$badgeColor"
                        :tooltip="$badgeTooltip"
                    >
                        {{ $badge }}
                    </x-filament::badge>
                </span>
            @endif
        </a>

        @if ($hasChildren)
            <button
                type="button"
                x-on:click.prevent.stop="toggle()"
                @if ($sidebarCollapsible)
                    x-show="$store.sidebar.isOpen"
                @endif
                x-bind:aria-expanded="open.toString()"
                title="Tampilkan / Sembunyikan Submenu"
                class="fi-submenu-toggle"
            >
                <x-filament::icon
                    icon="heroicon-m-chevron-down"
                    class="fi-submenu-toggle-icon"
                />
            </button>
        @endif
    </div>

    @if ($hasChildren)
        <ul
            @if ($sidebarCollapsible)
                x-show="open && $store.sidebar.isOpen"
            @else
                x-show="open"
            @endif
            x-collapse.duration.200ms
            x-cloak
            class="fi-sidebar-sub-group-items flex flex-col gap-y-1"
        >
            @foreach ($childItems as $childItem)
                <x-filament-panels::sidebar.item
                    :active="$childItem->isActive()"
                    :active-child-items="$childItem->isChildItemsActive()"
                    :active-icon="$childItem->getActiveIcon()"
                    :badge="$childItem->getBadge()"
                    :badge-color="$childItem->getBadgeColor()"
                    :badge-tooltip="$childItem->getBadgeTooltip()"
                    :first="$loop->first"
                    grouped
                    :icon="$childItem->getIcon()"
                    :last="$loop->last"
                    :should-open-url-in-new-tab="$childItem->shouldOpenUrlInNewTab()"
                    sub-grouped
                    :url="$childItem->getUrl()"
                >
                    {{ $childItem->getLabel() }}
                </x-filament-panels::sidebar.item>
            @endforeach
        </ul>
    @endif
</li>
