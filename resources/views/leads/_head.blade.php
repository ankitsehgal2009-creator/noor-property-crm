<section class="grid g4">
    <x-kpi :label="__('Total leads')" :value="$stats['total']"/>
    <x-kpi :label="__('Hot leads')" :value="$stats['hot']" icon="bell" color="#D93C6A"/>
    <x-kpi :label="__('Pipeline value')" :value="\App\Support\Money::short($stats['pipeline'])" :note="__('by buyer budgets')"/>
    <div class="card stack" style="justify-content:center">
        <div class="tabs"><a href="?view=board" class="{{ $view === 'board' ? 'on' : '' }}">{{ __('Board') }}</a><a href="?view=list" class="{{ $view === 'list' ? 'on' : '' }}">{{ __('List') }}</a></div>
        @if(auth()->user()->isOwner())<div class="row"><a href="{{ route('leads.export') }}" class="btn sm"><x-icon name="download" :size="16"/>{{ __('Export') }}</a><a href="#import" data-open="import-dlg" class="btn sm"><x-icon name="upload" :size="16"/>{{ __('Import') }}</a></div>@endif
    </div>
</section>
<dialog id="import-dlg"><form class="dlg stack" method="POST" action="{{ route('leads.import') }}" enctype="multipart/form-data">@csrf
    <h2>{{ __('Import leads from CSV') }}</h2>
    <p class="small muted">{{ __('Columns: name, phone, email, source, type, sectors, budget max, notes. Duplicates (same phone) are skipped.') }}</p>
    <input type="file" name="file" accept=".csv,text/csv" required class="input">
    <div class="form-actions"><button type="button" class="btn" data-close>{{ __('Cancel') }}</button><button class="btn primary">{{ __('Import') }}</button></div>
</form></dialog>
<dialog id="paste-dlg"><form class="dlg stack" method="POST" action="{{ route('leads.parse') }}">@csrf
    <h2>{{ __('Paste a WhatsApp enquiry') }}</h2>
    <p class="small muted">{{ __('Paste the customer message. Name, phone, budget and area are filled in for you to check.') }}</p>
    <textarea class="input" name="text" rows="6" required placeholder="{{ __('e.g. Hi, I am Rohit, need 200 gaj plot in sector 5 under 80 lakh, 98xxxxxx10') }}"></textarea>
    <div class="form-actions"><button type="button" class="btn" data-close>{{ __('Cancel') }}</button><button class="btn primary">{{ __('Fill lead form') }}</button></div>
</form></dialog>
