<div class="mx-auto flex min-h-screen max-w-md flex-col justify-center gap-6 p-6">
    <x-toast-stack :flash="session('toast')" />

    <header class="text-center">
        <h1 class="text-3xl font-bold text-gray-900">Judge Check-In</h1>
        <p class="mt-1 text-gray-500">Enter the ring PIN shown by the Chef.</p>
    </header>

    @if ($pendingJudgeId)
        <section class="rounded-2xl bg-white p-8 text-center shadow" wire:poll.3s="checkDecision">
            <div class="mx-auto mb-4 h-10 w-10 animate-spin rounded-full border-4 border-indigo-200 border-t-indigo-600"></div>
            <h2 class="text-xl font-semibold text-gray-800">Waiting for approval...</h2>
            <p class="mt-2 text-sm text-gray-500">{{ session('judge_pending.name') }}</p>
        </section>
    @else
        <form wire:submit="join" class="space-y-5 rounded-2xl bg-white p-6 shadow">
            <div>
                <label for="pin" class="mb-1 block text-sm font-medium text-gray-700">Ring PIN</label>
                <input id="pin" type="text" inputmode="numeric" autocomplete="off" maxlength="6"
                       wire:model="pin"
                       class="w-full rounded-xl border-gray-300 text-center font-mono text-3xl tracking-[0.4em] focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <div>
                <label for="judgeName" class="mb-1 block text-sm font-medium text-gray-700">Judge Name</label>
                <input id="judgeName" type="text" maxlength="50" autocomplete="name"
                       wire:model="judgeName"
                       class="w-full rounded-xl border-gray-300 text-lg focus:border-indigo-500 focus:ring-indigo-500">
            </div>

            <button type="submit" wire:loading.attr="disabled"
                    class="w-full rounded-xl bg-indigo-600 py-4 text-lg font-semibold text-white hover:bg-indigo-500 disabled:cursor-not-allowed disabled:opacity-50">
                <span wire:loading.remove wire:target="join">Join</span>
                <span wire:loading wire:target="join">Joining…</span>
            </button>
        </form>
    @endif

    @script
    <script>
        let subscribedRingId = null;

        const subscribe = (ringId) => {
            if (!window.Echo || !ringId || subscribedRingId === ringId) {
                return;
            }

            subscribedRingId = ringId;

            const channel = window.Echo.private(`ring.${ringId}`);

            ['judge-approved', 'judge-rejected'].forEach((event) => {
                channel.listen(`.${event}`, () => $wire.$dispatch('judge-decision-received'));
            });
        };

        subscribe(@js($pendingRingId));

        $wire.$watch('pendingRingId', (ringId) => subscribe(ringId));
    </script>
    @endscript
</div>
