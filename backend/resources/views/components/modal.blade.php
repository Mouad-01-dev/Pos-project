@props(['id', 'title'])

<div data-modal id="{{ $id }}" class="fixed inset-0 z-[80] hidden items-center justify-center bg-navy/60 p-4 backdrop-blur-sm">
    <div class="card elastic-out max-h-[90vh] w-full max-w-lg overflow-y-auto p-6">
        <div class="mb-5 flex items-start justify-between gap-4">
            <h3 class="text-lg font-extrabold text-navy dark:text-white">{{ $title }}</h3>
            <button type="button" data-modal-close class="rounded-lg p-2 text-muted transition hover:bg-surface hover:text-rose-600 dark:hover:bg-white/10" aria-label="Fermer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        {{ $slot }}
    </div>
</div>
