<svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($icon)
        @case('overview')<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>@break
        @case('books')<path d="M4 4h6a3 3 0 0 1 3 3v14a4 4 0 0 0-4-3H4zm16 0h-4a3 3 0 0 0-3 3v14a4 4 0 0 1 4-3h3z"/>@break
        @case('orders')<path d="m3 7 9-4 9 4-9 4zm0 0v10l9 4 9-4V7M12 11v10M7 5l10 4"/>@break
        @case('payments')<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M3 10h18M7 15h3"/>@break
        @case('users')<circle cx="9" cy="8" r="3"/><path d="M3 21v-3a6 6 0 0 1 12 0v3m2-16a3 3 0 0 1 0 6m2 3a5 5 0 0 1 2 4v3"/>@break
        @case('categories')<path d="M3 4h7v7H3zm11 0h7v7h-7zM3 15h7v6H3zm14-1 4 4-4 4-4-4z"/>@break
        @default<path d="M3 9h18l-2-5H5zm1 0v11h16V9M9 20v-6h6v6M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/>
    @endswitch
</svg>
