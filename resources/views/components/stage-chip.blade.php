@props(['lead'])
<span class="chip {{ $lead->temperature }}">{{ __(ucfirst($lead->temperature)) }}</span>
