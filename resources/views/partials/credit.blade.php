@php $credit = \App\Support\Branding::credit(); $foot = \App\Support\Branding::footer(); @endphp
@if($foot)<span class="brand-footer">{{ $foot }}</span>@endif
@if($credit && $foot) · @endif
@if($credit){{ str_starts_with($credit, 'Designed & Developed By ') ? __('Designed & Developed By').' '.substr($credit, 24) : $credit }}@endif
