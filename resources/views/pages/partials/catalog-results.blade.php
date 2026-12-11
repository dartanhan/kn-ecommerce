<div data-total-count="{{ $totalCount }}">
    <x-store.product-grid :products="$products" />

    <x-store.pagination :paginator="$paginator ?? null" />
</div>
