@php
    $style = $cur['nav'];
    $center = in_array($style, ['floating', 'fab', 'gradient'], true);
    $tabs = [
        ['dashboard', __('Today'), 'dashboard', 'home'],
        ['leads', __('Leads'), 'leads.index', 'leads'],
        ['inventory', __('Stock'), 'properties.index', 'inventory'],
        ['whatsapp', __('Chats'), 'whatsapp.index', 'whatsapp'],
    ];
    if (auth()->user()->isPartner()) {
        $tabs = [['leads', __('My leads'), 'leads.index', 'leads'], ['inventory', __('Stock'), 'properties.index', 'inventory']];
    }
    if (auth()->user()->isSuperAdmin() && ! \App\Support\Tenancy::current()) {
        $tabs = [['platform', __('Platform'), 'platform.overview', 'platform'], ['brokers', __('Brokers'), 'platform.tenants', 'contacts'], ['payments', __('Payments'), 'platform.payments', 'billing'], ['plans', __('Plans'), 'platform.plans', 'plans']];
    } elseif (! \App\Support\Feature::on('whatsapp')) {
        $tabs = array_values(array_filter($tabs, fn($t) => $t[0] !== 'whatsapp'));
        $tabs[] = ['tasks', __('Tasks'), 'tasks.index', 'tasks'];
    }
@endphp
<nav class="bnav nav-{{ $style }}" aria-label="{{ __('Bottom menu') }}">
    <div class="bnav-bar">
        @foreach($tabs as $i => $t)
            @if($center && $i === 2 && \App\Support\Tenancy::current())
                <a href="{{ route('leads.create') }}" class="fab" aria-label="{{ __('Add lead') }}"><x-icon name="plus" :size="24" :stroke="2.4"/><span>{{ __('Add') }}</span></a>
            @endif
            <a href="{{ route($t[2]) }}" class="{{ $active === $t[0] ? 'on' : '' }}" @if($active === $t[0]) aria-current="page" @endif>
                <x-icon :name="$t[3]" :size="22"/><span>{{ $t[1] }}</span><i class="dot"></i>
            </a>
        @endforeach
        <a href="#more" data-open="more-sheet" class="{{ ! in_array($active, array_column($tabs, 0), true) ? 'on' : '' }}"><x-icon name="more" :size="22" :stroke="3"/><span>{{ __('More') }}</span><i class="dot"></i></a>
    </div>
    <span class="home-ind" aria-hidden="true"></span>
</nav>

<dialog id="more-sheet" class="more-sheet">
    <div class="dlg">
        <div class="row between" style="margin-bottom:14px"><h2>{{ __('Menu') }}</h2><button class="btn sm" data-close>{{ __('Close') }}</button></div>
        <div class="grid">
            @foreach($menu as $i)
                <a href="{{ route($i['route']) }}"><x-icon :name="$i['icon']" :size="22"/>{{ __($i['label']) }}</a>
            @endforeach
            <a href="{{ route('profile') }}"><x-icon name="settings" :size="22"/>{{ __('My profile') }}</a>
            <a href="{{ route('notifications.index') }}"><x-icon name="bell" :size="22"/>{{ __('Notifications') }}</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button style="all:unset;display:flex;flex-direction:column;align-items:center;gap:6px;padding:12px 6px;border-radius:14px;background:var(--input);font-size:12px;font-weight:600;width:100%;box-sizing:border-box;cursor:pointer"><x-icon name="logout" :size="22"/>{{ __('Log out') }}</button></form>
        </div>
    </div>
</dialog>
