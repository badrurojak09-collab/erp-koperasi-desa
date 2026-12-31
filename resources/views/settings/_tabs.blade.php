<div class="btn-row" style="margin-bottom: 14px; flex-wrap: wrap;">
    <a href="{{ route('settings.index') }}" class="btn btn--sm {{ request()->routeIs('settings.index') ? 'btn--primary' : 'btn--ghost' }}">
        <x-icon name="settings" /> Pengaturan Umum
    </a>
    @can('users.manage')
        <a href="{{ route('settings.users.index') }}" class="btn btn--sm {{ request()->routeIs('settings.users.*') ? 'btn--primary' : 'btn--ghost' }}">
            <x-icon name="users" /> Pengguna
        </a>
    @endcan
    @can('settings.email')
        <a href="{{ route('settings.email.index') }}" class="btn btn--sm {{ request()->routeIs('settings.email.*') ? 'btn--primary' : 'btn--ghost' }}">
            <x-icon name="file" /> Email / SMTP
        </a>
    @endcan
    @can('letters.settings')
        <a href="{{ route('settings.persuratan.index') }}" class="btn btn--sm {{ request()->routeIs('settings.persuratan.*') ? 'btn--primary' : 'btn--ghost' }}">
            <x-icon name="file" /> Persuratan
        </a>
    @endcan
    @can('payroll.manage')
        <a href="{{ route('settings.payroll.index') }}" class="btn btn--sm {{ request()->routeIs('settings.payroll.*') ? 'btn--primary' : 'btn--ghost' }}">
            <x-icon name="savings" /> Penggajian
        </a>
    @endcan
    @can('settings.manage')
        <a href="{{ route('settings.cashbank.index') }}" class="btn btn--sm {{ request()->routeIs('settings.cashbank.*') ? 'btn--primary' : 'btn--ghost' }}">
            <x-icon name="accounting" /> Kas &amp; Bank
        </a>
        <a href="{{ route('settings.inventory.index') }}" class="btn btn--sm {{ request()->routeIs('settings.inventory.*') ? 'btn--primary' : 'btn--ghost' }}">
            <x-icon name="clipboard" /> Inventaris
        </a>
        <a href="{{ route('settings.wa.index') }}" class="btn btn--sm {{ request()->routeIs('settings.wa.*') ? 'btn--primary' : 'btn--ghost' }}">
            <x-icon name="whatsapp" /> WhatsApp
        </a>
    @endcan
    @can('backup.manage')
        <a href="{{ route('settings.backup.index') }}" class="btn btn--sm {{ request()->routeIs('settings.backup.*') ? 'btn--primary' : 'btn--ghost' }}">
            <x-icon name="download" /> Backup Database
        </a>
    @endcan
</div>
