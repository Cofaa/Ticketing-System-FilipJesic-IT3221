@props(['value'])

{{-- Oznaka statusa ili prioriteta tiketa (Figma: Badge). --}}
@php
$colors = [
    'open' => 'bg-blue-100 text-blue-800',
    'in_progress' => 'bg-amber-100 text-amber-800',
    'resolved' => 'bg-green-100 text-green-800',
    'closed' => 'bg-gray-200 text-gray-700',
    'low' => 'bg-gray-100 text-gray-700',
    'medium' => 'bg-orange-100 text-orange-800',
    'high' => 'bg-red-100 text-red-800',
][$value] ?? 'bg-gray-100 text-gray-700';

$label = \App\Models\Ticket::STATUSES[$value] ?? \App\Models\Ticket::PRIORITIES[$value] ?? $value;
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium whitespace-nowrap {$colors}"]) }}>{{ $label }}</span>
