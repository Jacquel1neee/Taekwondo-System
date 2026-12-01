<?php

namespace App\Services;

use App\Enums\BoutStatus;
use App\Models\AuditLog;
use App\Models\Bout;
use App\Models\JudgeRegistration;
use App\Models\MatchAction;
use App\Models\Ring;
use App\Models\Tournament;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Read-only aggregation for the homepage dashboard.
 */
class DashboardService
{
    public function __construct(private readonly MatchTimerService $timer) {}

    /** @return array<string, mixed> */
    public function data(): array
    {
        $rings = $this->rings();

        return [
            'tournament' => $this->currentTournament(),
            'rings' => $rings,
            'liveMatches' => $rings->filter(fn (array $ring) => $ring['live'])->count(),
            'connectedJudges' => JudgeRegistration::query()->where('status', 'approved')->count(),
            'upcoming' => $this->upcoming(),
            'activity' => $this->activity(),
            'health' => $this->health(),
        ];
    }

    private function currentTournament(): ?Tournament
    {
        return Tournament::query()
            ->orderByRaw("case status when 'running' then 0 when 'registration_open' then 1 when 'draft' then 2 else 3 end")
            ->latest('start_date')
            ->first();
    }

    /** @return Collection<int, array<string, mixed>> */
    private function rings(): Collection
    {
        $approved = JudgeRegistration::query()
            ->where('status', 'approved')
            ->selectRaw('ring_id, count(*) as total')
            ->groupBy('ring_id')
            ->pluck('total', 'ring_id');

        return Ring::query()
            ->with(['currentBout.redCompetitor', 'currentBout.blueCompetitor'])
            ->orderBy('id')
            ->get()
            ->map(function (Ring $ring) use ($approved) {
                $bout = $ring->currentBout;
                $status = $bout ? BoutStatus::tryFrom($bout->status) : null;

                return [
                    'id' => $ring->id,
                    'name' => $ring->name,
                    'status' => $status?->label() ?? 'Idle',
                    'live' => (bool) $status?->isLive(),
                    'category' => $bout?->category_label,
                    'red' => $bout?->redCompetitor?->name,
                    'blue' => $bout?->blueCompetitor?->name,
                    'judges' => (int) ($approved[$ring->id] ?? 0),
                    'timer' => $bout ? $this->clock($this->timer->remainingSeconds($bout)) : null,
                ];
            });
    }

    /** @return Collection<int, Bout> */
    private function upcoming(): Collection
    {
        return Bout::query()
            ->with(['ring', 'redCompetitor', 'blueCompetitor'])
            ->where('status', BoutStatus::Pending->value)
            ->orderBy('ring_id')
            ->orderBy('sequence_no')
            ->limit(6)
            ->get();
    }

    /** @return Collection<int, array<string, mixed>> */
    private function activity(): Collection
    {
        $matchActions = MatchAction::query()->latest('created_at')->limit(8)->get()->map(fn (MatchAction $a) => [
            'text' => trim(($a->actor_name ?: ucfirst($a->actor_role)).' · '.str_replace('_', ' ', $a->action)),
            'at' => $a->created_at,
        ]);

        $audits = AuditLog::query()->with('user:id,name')->latest('created_at')->limit(8)->get()->map(fn (AuditLog $a) => [
            'text' => trim(($a->user?->name ?? 'System').' · '.str_replace(['.', '_'], ' ', $a->action)),
            'at' => $a->created_at,
        ]);

        return $matchActions->concat($audits)->sortByDesc('at')->take(8)->values();
    }

    /** @return array<int, array{name: string, state: string, ok: bool, icon: string}> */
    private function health(): array
    {
        return Cache::remember('dashboard.health', 10, function () {
            $database = $this->databaseOk();
            $reverb = $this->reverbOk();
            $storage = is_writable(storage_path());
            $driver = config('queue.default');
            $pending = $database && $driver === 'database' ? DB::table('jobs')->count() : null;

            return [
                ['name' => 'Laravel', 'state' => 'Online', 'ok' => true, 'icon' => 'bi-box-seam-fill'],
                ['name' => 'Database', 'state' => $database ? 'Connected' : 'Unavailable', 'ok' => $database, 'icon' => 'bi-database-fill'],
                ['name' => 'Reverb', 'state' => $reverb ? 'Connected' : 'Unreachable', 'ok' => $reverb, 'icon' => 'bi-broadcast'],
                ['name' => 'Queue', 'state' => $pending === null ? ucfirst((string) $driver) : "{$pending} pending", 'ok' => true, 'icon' => 'bi-list-task'],
                ['name' => 'Storage', 'state' => $storage ? 'Available' : 'Read-only', 'ok' => $storage, 'icon' => 'bi-hdd-fill'],
            ];
        });
    }

    private function databaseOk(): bool
    {
        try {
            DB::select('select 1');

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function reverbOk(): bool
    {
        $options = config('broadcasting.connections.reverb.options', []);
        $host = $options['host'] ?? null;
        $port = (int) ($options['port'] ?? 0);

        if (! $host || ! $port) {
            return false;
        }

        $socket = @fsockopen($host, $port, $errno, $error, 0.3);

        if ($socket) {
            fclose($socket);

            return true;
        }

        return false;
    }

    private function clock(int $seconds): string
    {
        return sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);
    }
}
