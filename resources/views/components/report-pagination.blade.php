<div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2 no-print">
    <span class="text-secondary">{{ number_format($paginator->firstItem() ?? 0) }}–{{ number_format($paginator->lastItem() ?? 0) }} of {{ number_format($paginator->total()) }}</span>
    {{ $paginator->links() }}
</div>
