@extends('layouts.app')
@section('actions')<span class="chip grey">{{ __('AI tokens this month: :n', ['n' => number_format($tokens)]) }}</span>@endsection
@section('content')
<div class="cols">
    <div class="col-main">
        <form method="POST" action="{{ route('marketing.creative') }}" class="card stack">@csrf
            <h2>{{ __('Creative generator') }}</h2>
            <div class="form-grid">
                <x-field name="property_id" :label="__('Property')" :value="request('property')" :options="$properties->mapWithKeys(fn($p) => [$p->id => $p->code.' · '.$p->title])" required/>
                <x-field name="template" :label="__('Template')" :options="collect(\App\Services\CreativeService::TEMPLATES)->map(fn($t) => __($t))"/>
                <x-field name="language" :label="__('Language')" :options="['en' => 'English', 'hi' => 'हिन्दी']"/>
                <x-field name="scheduled_at" type="datetime-local" :label="__('Post at (optional)')"/>
            </div>
            <div class="row">
                <label class="field check"><input type="checkbox" name="channels[]" value="instagram" checked> Instagram</label>
                <label class="field check"><input type="checkbox" name="channels[]" value="facebook" checked> Facebook</label>
                @if(\App\Support\Feature::on('ai'))<x-check name="ai_caption" :label="__('Write caption with AI')"/>@endif
            </div>
            <div class="form-actions"><button class="btn primary">{{ __('Create poster') }}</button></div>
            <p class="xs muted" style="margin:0">{{ __('Uses the listing\'s watermarked photo, your logo, phone and brand colour. Makes a square post and a 9:16 story.') }}</p>
        </form>

        @if($preview)
        <section class="card">
            <h2 style="margin-bottom:12px">{{ __('Preview') }}</h2>
            <div class="row" style="align-items:flex-end;gap:16px">
                <img src="{{ asset('storage/'.$preview->image_path) }}" alt="{{ __('Square post') }}" style="width:min(320px,100%);border-radius:14px;box-shadow:var(--shadow)">
                <img src="{{ asset('storage/'.$preview->story_path) }}" alt="{{ __('Story') }}" style="width:150px;border-radius:14px;box-shadow:var(--shadow)">
                <div class="stack" style="flex:1 1 200px">
                    <a href="{{ asset('storage/'.$preview->image_path) }}" download class="btn"><x-icon name="download" :size="16"/>{{ __('Download post') }}</a>
                    <a href="{{ asset('storage/'.$preview->story_path) }}" download class="btn"><x-icon name="download" :size="16"/>{{ __('Download story') }}</a>
                </div>
            </div>
            <form method="POST" action="{{ route('marketing.post', $preview) }}" class="stack" style="margin-top:12px">@csrf<input type="hidden" name="action" value="caption">
                <x-field name="caption" type="textarea" :label="__('Caption')" :value="$preview->caption" rows="4"/>
                <div class="form-actions"><button class="btn">{{ __('Save caption') }}</button></div>
            </form>
        </section>
        @endif
    </div>
    <div class="col-side">
        <section class="dark-card">
            <h2 style="margin-bottom:10px">{{ __('Post queue') }}</h2>
            @forelse($posts as $post)
                <div class="row" style="padding:9px 0;border-top:1px solid rgba(255,255,255,.2);flex-wrap:nowrap">
                    <img src="{{ asset('storage/'.$post->image_path) }}" alt="" style="width:46px;height:46px;border-radius:10px;object-fit:cover;flex:0 0 auto">
                    <div style="flex:1;min-width:0"><b class="small">{{ \Illuminate\Support\Str::limit($post->property?->title, 32) }}</b><div class="xs muted">{{ __(\App\Services\CreativeService::TEMPLATES[$post->template] ?? $post->template) }} · {{ implode(', ', (array) $post->channels) }}{{ $post->scheduled_at ? ' · '.$post->scheduled_at->format('d M h:i A') : '' }}</div></div>
                    <span class="chip {{ $post->status === 'posted' ? 'ok' : ($post->status === 'failed' ? 'bad' : 'wait') }}">{{ __(str_replace('_', ' ', $post->status)) }}</span>
                </div>
                @if(auth()->user()->isOwner() && in_array($post->status, ['needs_approval', 'failed', 'scheduled']))
                    <div class="row" style="padding-bottom:6px">
                        <form method="POST" action="{{ route('marketing.post', $post) }}">@csrf<input type="hidden" name="action" value="{{ $post->status === 'needs_approval' ? 'approve' : 'publish' }}"><button class="btn sm primary">{{ $post->status === 'needs_approval' ? __('Approve') : __('Post now') }}</button></form>
                        <form method="POST" action="{{ route('marketing.post', $post) }}">@csrf<input type="hidden" name="action" value="delete"><button class="btn sm" style="background:transparent;color:inherit">{{ __('Delete') }}</button></form>
                    </div>
                @endif
            @empty
                <p class="small muted">{{ __('No posts yet.') }}</p>
            @endforelse
        </section>
        <section class="card small">
            <h2 style="margin-bottom:6px">{{ __('Auto-post new listings') }}</h2>
            <p class="muted" style="margin:0">{{ __('Add an automation rule: "When a property is added → make a Just listed post". Posting needs the Meta connection with page and Instagram access.') }}</p>
        </section>
    </div>
</div>
@endsection
