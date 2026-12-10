@props(['paginator' => null])
<div class="card overflow-x-auto p-0">
    <table {{ $attributes->class('table') }}>{{ $slot }}</table>
</div>
@if ($paginator?->hasPages())
    <div class="print:hidden">{{ $paginator->links() }}</div>
@endif
