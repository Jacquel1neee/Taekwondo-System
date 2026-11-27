<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $ringName ?? 'Ring' }} · Display</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-black text-white antialiased">
<main class="flex min-h-screen items-center justify-center p-4">
    <div class="aspect-video w-full max-w-[177.78vh] overflow-hidden rounded-2xl bg-gray-950 p-8 shadow-2xl">
        <div id="empty" class="{{ $snapshot ? 'hidden' : '' }} flex h-full items-center justify-center text-4xl font-semibold text-gray-400">
            {{ $ringName ? 'Waiting for the next match…' : 'Ring not found.' }}
        </div>

        <div id="match" class="{{ $snapshot ? '' : 'hidden' }} flex h-full flex-col gap-6">
            <div class="flex items-center justify-between text-xl uppercase tracking-[0.25em] text-gray-400">
                <span id="category">{{ $snapshot['category'] ?? '' }}</span>
                <span id="status">{{ $snapshot['status'] ?? '' }}</span>
            </div>
            <div class="flex flex-wrap gap-3 text-2xl text-gray-300">
                <span id="age_group">{{ $snapshot['age_group'] ?? '' }}</span>
                <span id="gender">{{ $snapshot['gender'] ?? '' }}</span>
                <span id="belt">{{ $snapshot['belt'] ?? '' }}</span>
            </div>

            {{-- Sparring --}}
            <div id="sparring" class="{{ ($snapshot['discipline'] ?? '') === 'pattern' ? 'hidden' : '' }} flex flex-1 flex-col gap-6">
                <div class="grid flex-1 grid-cols-2 gap-6">
                    <div class="flex flex-col justify-center rounded-3xl bg-red-600 p-6 text-center">
                        <div id="red_name" class="truncate text-4xl font-bold">{{ $snapshot['red_name'] ?? '' }}</div>
                        <div id="red_score" class="text-[11rem] font-extrabold leading-none">{{ $snapshot['red_score'] ?? 0 }}</div>
                    </div>
                    <div class="flex flex-col justify-center rounded-3xl bg-blue-600 p-6 text-center">
                        <div id="blue_name" class="truncate text-4xl font-bold">{{ $snapshot['blue_name'] ?? '' }}</div>
                        <div id="blue_score" class="text-[11rem] font-extrabold leading-none">{{ $snapshot['blue_score'] ?? 0 }}</div>
                    </div>
                </div>
                <div class="flex items-center justify-between">
                    <div id="round_label" class="text-2xl text-gray-300"></div>
                    <div id="timer" class="font-mono text-[6rem] font-extrabold leading-none">--:--</div>
                </div>
            </div>

            {{-- Pattern --}}
            <div id="pattern" class="{{ ($snapshot['discipline'] ?? '') === 'pattern' ? '' : 'hidden' }} flex flex-1 flex-col items-center justify-center gap-6 text-center">
                <div id="pattern_name" class="truncate text-7xl font-bold">{{ $snapshot['red_name'] ?? '' }}</div>
                <div id="pattern_judges" class="flex flex-wrap justify-center gap-4 text-4xl"></div>
                <div class="text-2xl uppercase tracking-widest text-gray-400">Final score</div>
                <div id="pattern_final" class="text-[9rem] font-extrabold leading-none text-indigo-300">{{ $snapshot['final_score'] ?? '' }}</div>
            </div>
        </div>
    </div>
</main>

<script>
    (() => {
        const ringId = @json($ringId);
        const els = (id) => document.getElementById(id);
        let state = @json($snapshot);
        let receivedAt = Date.now();

        const pad = (n) => String(n).padStart(2, '0');
        const fmtScore = (v) => (Number.isInteger(v) ? String(v) : Number(v).toFixed(1));

        const roundLabels = { main: 'Round 1', golden_kick: 'Golden Kick' };
        const statusLabels = {
            pending: 'Waiting to start',
            running: 'In progress',
            paused: 'Paused',
            awaiting_golden_kick: 'Tie · Golden Kick',
            ended: 'Ended',
            locked: 'Result confirmed',
        };

        const remainingNow = () => {
            if (!state || state.discipline === 'pattern') return 0;
            const elapsed = state.timer_running ? (Date.now() - receivedAt) / 1000 : 0;
            return Math.max(0, Math.ceil(state.timer_remaining_seconds - elapsed));
        };

        const render = () => {
            if (!state) {
                els('empty').classList.remove('hidden');
                els('match').classList.add('hidden');
                return;
            }

            els('empty').classList.add('hidden');
            els('match').classList.remove('hidden');

            els('category').textContent = state.category ?? '';
            els('status').textContent = statusLabels[state.status] ?? state.status;
            els('age_group').textContent = state.age_group ?? '';
            els('gender').textContent = state.gender ?? '';
            els('belt').textContent = state.belt ?? '';

            if (state.discipline === 'pattern') {
                els('sparring').classList.add('hidden');
                els('pattern').classList.remove('hidden');
                els('pattern_name').textContent = state.red_name ?? '';
                els('pattern_final').textContent = fmtScore(state.final_score ?? 0);

                const judges = (state.judge_scores ?? []).map((v, i) =>
                    `<span class="rounded-2xl bg-white/10 px-6 py-3">J${i + 1} · ${fmtScore(v)}</span>`).join('');
                els('pattern_judges').innerHTML = state.status === 'locked'
                    ? judges
                    : `<span class="text-gray-400">Judges scored: ${state.pattern_scored_count ?? 0}</span>`;
                return;
            }

            els('pattern').classList.add('hidden');
            els('sparring').classList.remove('hidden');
            els('round_label').textContent = `${roundLabels[state.round_type] ?? ''} · Round ${state.round_number}/${state.round_count}`;
            els('red_name').textContent = state.red_name ?? '';
            els('blue_name').textContent = state.blue_name ?? '';
            els('red_score').textContent = state.red_score;
            els('blue_score').textContent = state.blue_score;
        };

        const tick = () => {
            const left = remainingNow();
            els('timer').textContent = `${pad(Math.floor(left / 60))}:${pad(left % 60)}`;
        };

        const accept = (incoming) => {
            if (!incoming || incoming.ring_id !== ringId) return;
            state = incoming;
            receivedAt = Date.now();
            render();
            tick();
        };

        render();
        tick();
        setInterval(tick, 250);

        if (window.Echo) {
            window.Echo.channel(`ring.${ringId}.live`).listen('.score-updated', accept);
        }

        // 备用同步：实时连接中断时仍每 3 秒从数据库拉取一次快照。
        setInterval(() => {
            fetch(`/display/ring/${ringId}/state`, { headers: { Accept: 'application/json' } })
                .then((response) => response.json())
                .then((incoming) => accept(incoming))
                .catch(() => {});
        }, 3000);
    })();
</script>
</body>
</html>
