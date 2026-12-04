@php $cur = \App\Support\Theme::current(); $biz = \App\Models\Setting::get('business_name', 'NOOR Property'); @endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" style="{{ \App\Support\Theme::cssVars($cur) }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ __('Connect the Chrome extension') }} · {{ $biz }}</title>
<meta name="robots" content="noindex">
<link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ \App\Support\Version::current() }}">
{!! \App\Support\Branding::head() !!}
</head>
<body style="display:flex;align-items:center;justify-content:center;padding:20px">
<main class="card" style="width:100%;max-width:420px;padding:28px">
    <div class="brand" style="padding:0 0 18px"><span class="brand-mark">{{ mb_substr($biz, 0, 1) }}</span><div><b>{{ $biz }}</b><span>{{ __('Property Capture') }}</span></div></div>
    <h1 style="margin-bottom:6px">{{ __('Connect the Chrome extension?') }}</h1>
    <p class="muted small">{{ __(':device will be able to save portal listings to Captured properties as :name. You can sign it out any time from Captured properties → Chrome extension.', ['device' => $device, 'name' => auth()->user()->name]) }}</p>
    <form method="POST" action="{{ route('extension.approve') }}" class="row" style="margin-top:18px">@csrf
        <input type="hidden" name="redirect_uri" value="{{ $uri }}"><input type="hidden" name="state" value="{{ $state }}"><input type="hidden" name="device" value="{{ $device }}">
        <button class="btn primary" name="decision" value="allow">{{ __('Connect') }}</button>
        <button class="btn ghost" name="decision" value="deny">{{ __('Cancel') }}</button>
    </form>
</main>
</body>
</html>
