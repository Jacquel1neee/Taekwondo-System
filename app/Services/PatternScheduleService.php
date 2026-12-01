<?php

namespace App\Services;

use App\Models\Bout;
use App\Models\Category;
use App\Models\Ring;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class PatternScheduleService
{
    public function __construct(
        private readonly CompetitorSnapshotService $competitors,
        private readonly AuditLogger $audit,
    ) {}

    public function schedule(Category $category, Ring $ring, User $actor): void
    {
        DB::transaction(function () use ($category, $ring, $actor) {
            $category = Category::query()->lockForUpdate()->findOrFail($category->id);
            $ring = Ring::query()->lockForUpdate()->findOrFail($ring->id);

            if ($category->type !== 'pattern' || $ring->tournament_id !== $category->tournament_id
                || ! in_array($ring->discipline, ['pattern', null], true)) {
                throw new DomainException('Choose a pattern ring belonging to this tournament.');
            }

            if ($category->patternBouts()->exists()) {
                throw new DomainException('This category already has scheduled performances.');
            }

            if ($category->entries()->where('status', 'pending')->exists()) {
                throw new DomainException('Review all pending registrations before scheduling performances.');
            }

            $entries = $category->entries()->with('athlete.club')->where('status', 'approved')->orderBy('id')->get();

            if ($entries->isEmpty()) {
                throw new DomainException('At least one approved athlete is required.');
            }

            $sequence = (int) Bout::query()->where('ring_id', $ring->id)->max('sequence_no');

            foreach ($entries as $entry) {
                $competitor = $this->competitors->create($entry);

                Bout::query()->create([
                    'ring_id' => $ring->id,
                    'category_id' => $category->id,
                    'athlete_entry_id' => $entry->id,
                    'red_competitor_id' => $competitor->id,
                    'blue_competitor_id' => null,
                    'status' => 'pending',
                    'round_type' => 'main',
                    'rule_key' => 'pattern_gtf',
                    'round_number' => 1,
                    'sequence_no' => ++$sequence,
                    'category_label' => $category->name,
                ]);
            }

            $this->audit->log('pattern.scheduled', $category, new: ['ring_id' => $ring->id, 'athletes' => $entries->count()], actor: $actor);
        });
    }
}
