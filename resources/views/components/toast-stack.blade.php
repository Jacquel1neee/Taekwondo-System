@props(['flash' => null])

<div x-data="{
        toasts: [],
        add(message, type) {
            const id = Date.now() + Math.random();
            this.toasts.push({ id, message, type });
            setTimeout(() => this.remove(id), 4000);
        },
        remove(id) {
            this.toasts = this.toasts.filter((toast) => toast.id !== id);
        },
     }"
     x-on:toast.window="add($event.detail.message, $event.detail.type)"
     @if ($flash)
         data-flash-message="{{ $flash['message'] }}"
         data-flash-type="{{ $flash['type'] }}"
         x-init="add($el.dataset.flashMessage, $el.dataset.flashType)"
     @endif
     class="pointer-events-none fixed inset-x-4 top-4 z-50 mx-auto max-w-md space-y-2">
    <template x-for="toast in toasts" :key="toast.id">
        <div class="pointer-events-auto rounded-lg px-4 py-3 text-sm font-medium text-white shadow-lg"
             :class="toast.type === 'error' ? 'bg-red-600' : 'bg-emerald-600'"
             x-text="toast.message"></div>
    </template>
</div>
