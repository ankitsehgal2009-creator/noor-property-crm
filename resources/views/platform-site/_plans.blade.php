<div class="plan-cards">
@foreach($plans as $p)
    <div class="card plan-card">
        <h2>{{ $p->name }}</h2><span class="small muted">{{ $p->tagline }}</span>
        <div><span class="price">{{ \App\Support\Money::inr($p->price_monthly) }}</span> <span class="small muted">/ {{ __('month') }}</span><div class="xs muted">{{ __('or :y a year', ['y' => \App\Support\Money::inr($p->price_yearly)]) }} · + GST</div></div>
        <ul>
            @foreach(\App\Models\Plan::LIMITS as $k => $label)<li>{{ $p->{$k} ? number_format($p->{$k}) : __('Unlimited') }} {{ \App\Models\Plan::limitText($k) }}</li>@endforeach
            @foreach(array_slice($p->features ?? array_keys(\App\Support\Feature::ALL), 0, 6) as $f)<li>{{ __(\App\Support\Feature::ALL[$f] ?? $f) }}</li>@endforeach
            @if($p->white_label)<li><b>{{ __('Your own brand everywhere') }}</b></li>@endif
        </ul>
        @if(\App\Models\Setting::platform('platform_signup', true))<a href="{{ route('signup', ['plan' => $p->slug]) }}" class="btn primary" style="margin-top:auto">{{ $p->trial_days ? __('Try free for :n days', ['n' => $p->trial_days]) : __('Get started') }}</a>@endif
    </div>
@endforeach
</div>
