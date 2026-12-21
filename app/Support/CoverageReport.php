<?php

namespace App\Support;

use App\Models\AidCampaign;
use App\Models\DistributionRecord;
use App\Models\Household;
use Illuminate\Database\Eloquent\Builder;

final class CoverageReport
{
    public function __construct(
        public readonly ?AidCampaign $campaign = null,
        private readonly ?int $areaId = null,
        private readonly ?\App\Models\User $workerActor = null,
    ) {}

    public function camps(): Builder
    {
        if ($this->workerActor) {
            \Illuminate\Support\Facades\Gate::forUser($this->workerActor)->authorize('export-coverage');
        }
        return ($this->workerActor ? \App\Models\Camp::query() : Access::camps())
            ->when($this->areaId, fn ($q) => $q->where('camps.area_id', $this->areaId))
            ->when($this->campaign, fn ($q) => $q->whereIn('camps.id', $this->campaign->allocations()->select('camp_id')));
    }

    public static function deliveredFamilies(): Builder
    {
        return DistributionRecord::select('household_id')->selectRaw('1 AS received')
            ->where('status', 'delivered')->groupBy('household_id');
    }

    // A household can appear in multiple events. A single confirmed receipt is enough.
    private function eligible(): Builder
    {
        $receipts = ! $this->campaign ? self::deliveredFamilies() : DistributionRecord::query()
            ->whereHas('event.allocation', fn ($allocation) => $allocation->where('campaign_id', $this->campaign->id))
            ->select('household_id')
            ->selectRaw('MAX(CASE WHEN status = ? THEN 1 ELSE 0 END) as received', ['delivered'])
            ->groupBy('household_id');

        return Household::leftJoinSub($receipts, 'receipts', 'receipts.household_id', '=', 'households.id')
            ->when($this->campaign,
                fn ($q) => $q->whereNotNull('receipts.household_id'),
                fn ($q) => $q->where('verification_status', 'verified'));
    }

    public function outstanding(): Builder
    {
        return $this->eligible()
            ->whereIn('camp_id', $this->camps()->select('camps.id'))
            ->whereRaw('COALESCE(receipts.received, 0) = 0')
            ->select(['households.id', 'camp_id', 'household_code', 'verification_status']);
    }

    public function summary(): object
    {
        $totals = $this->eligible()
            ->whereIn('camp_id', $this->camps()->select('camps.id'))
            ->selectRaw('COUNT(*) as eligible, COALESCE(SUM(receipts.received), 0) as received')
            ->toBase()->first();
        return self::totals($totals->eligible, $totals->received);
    }

    public static function totals(int $eligible, int $received): object
    {
        $totals = (object) compact('eligible', 'received');
        $totals->outstanding = $eligible - $received;
        $totals->coverage = self::percentage($totals->received, $totals->eligible);

        return $totals;
    }

    public function rows(): Builder
    {
        $coverage = $this->eligible()->select('camp_id')
            ->selectRaw('COUNT(*) as eligible, SUM(receipts.received) as received')
            ->groupBy('camp_id');
        // Group in camp order. Keep inactive/deleted people out of the join,
        // including households with no active member.
        $people = Household::leftJoin('persons', fn ($join) => $join
            ->on('persons.household_id', '=', 'households.id')
            ->whereNull('persons.deleted_at')->where('persons.person_status', 'active'))
            ->select('camp_id')->selectRaw('COUNT(persons.household_id) as total')->groupBy('camp_id');

        return $this->camps()
            ->leftJoinSub($coverage, 'coverage', 'coverage.camp_id', '=', 'camps.id')
            ->leftJoinSub($people, 'people', 'people.camp_id', '=', 'camps.id')
            ->select(['camps.id', 'camps.camp_code', 'camps.name', 'camps.estimated_households', 'camps.estimated_residents'])
            ->withCount('households')
            ->selectRaw('COALESCE(people.total, 0) as people_count')
            ->selectRaw('COALESCE(coverage.eligible, 0) as eligible, COALESCE(coverage.received, 0) as received')
            ->selectRaw('COALESCE(coverage.eligible, 0) - COALESCE(coverage.received, 0) as outstanding')
            ->orderByDesc('outstanding')->orderBy('camps.id');
    }

    public static function percentage(int $received, int $eligible): ?float
    {
        return $eligible ? round(100 * $received / $eligible, 1) : null;
    }
}
