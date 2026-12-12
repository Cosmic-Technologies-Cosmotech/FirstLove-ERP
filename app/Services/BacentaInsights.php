<?php

namespace App\Services;

use App\Models\Bacenta;
use App\Models\BusingAttendance;
use App\Models\Member;
use App\Models\MembershipAttendance;
use App\Models\Service;
use Carbon\Carbon;

class BacentaInsights
{
    public function build(Bacenta $bacenta): array
    {
        $today = Carbon::today();
        $weekStart = $today->copy()->startOfWeek(Carbon::SUNDAY)->toDateString();
        $sundayService = Service::where('sunday_service', true)->orderBy('name')->first();
        $weeklyServices = Service::where('bacenta_level', true)->orderBy('name')->get();
        $memberQuery = Member::where('bacenta_id', $bacenta->id);
        $totalShepherds = (clone $memberQuery)->where('is_shepherd', true)->count();
        $totalMembers = (clone $memberQuery)->count();
        $newThisMonth = (clone $memberQuery)->whereBetween('created_at', [$today->copy()->startOfMonth(), $today->copy()->endOfDay()])->count();
        $newThisWeek = (clone $memberQuery)->whereBetween('created_at', [$today->copy()->startOfWeek(Carbon::SUNDAY), $today->copy()->endOfDay()])->count();
        $latestSunday = $sundayService ? MembershipAttendance::with('service')->where('bacenta_id', $bacenta->id)
            ->where('service_id', $sundayService->id)->whereDate('service_date', '<=', $today)->max('service_date') : null;
        $sundayReport = $latestSunday ? MembershipAttendance::where('bacenta_id', $bacenta->id)->where('service_id', $sundayService->id)->whereDate('service_date', $latestSunday)->orderByDesc('id')->first() : null;
        $weeklyReports = $weeklyServices->isNotEmpty() ? MembershipAttendance::with('service')->where('bacenta_id', $bacenta->id)->whereIn('service_id', $weeklyServices->pluck('id'))->whereBetween('service_date', [$weekStart, $today->toDateString()])->get()
            ->groupBy(fn ($report) => $report->service_id.'|'.$report->service_date)->map(fn ($reports) => $reports->sortByDesc('id')->first())->values() : collect();
        $latestWeekly = $weeklyReports->sortByDesc('service_date')->first();
        $weeklyTotal = $weeklyReports->sum('member_count');
        $thisWeekReports = MembershipAttendance::with('service')->where('bacenta_id', $bacenta->id)->whereBetween('service_date', [$weekStart, $today->toDateString()])->get()
            ->groupBy(fn ($report) => $report->service_id.'|'.$report->service_date)->map(fn ($reports) => $reports->sortByDesc('id')->first())->sortByDesc('service_date')->values();
        $lastMonthStart = $today->copy()->subMonthNoOverflow()->startOfMonth();
        $lastMonthEnd = $today->copy()->subMonthNoOverflow()->endOfMonth();
        $busingDate = ($latestSunday ? Carbon::parse($latestSunday)->toDateString() : null) ?? $today->copy()->startOfWeek(Carbon::SUNDAY)->toDateString();
        $busingRows = $sundayService && $latestSunday ? BusingAttendance::where('bacenta_id', $bacenta->id)->where('service_id', $sundayService->id)->whereDate('service_date', $busingDate)->orderByDesc('id')->limit(1)->get() : collect();
        $sontaBreakdown = (clone $memberQuery)->selectRaw('ministry, COUNT(*) as total')->groupBy('ministry')->with('fellowship')->get();
        $recentMembers = (clone $memberQuery)->with(['fellowship', 'bacenta'])->orderByDesc('created_at')->orderByDesc('id')->limit(6)->get();
        $history = $sundayService ? MembershipAttendance::where('bacenta_id', $bacenta->id)
            ->where('service_id', $sundayService->id)->whereDate('service_date', '<=', $today)
            ->whereIn('id', MembershipAttendance::selectRaw('MAX(id)')->where('bacenta_id', $bacenta->id)
                ->where('service_id', $sundayService->id)->groupBy('service_date'))
            ->orderByDesc('service_date')->limit(8)->get()->reverse()->values() : collect();
        $lastMonthSunday = $sundayService ? MembershipAttendance::where('bacenta_id', $bacenta->id)->where('service_id', $sundayService->id)
            ->whereBetween('service_date', [$lastMonthStart->toDateString(), $lastMonthEnd->toDateString()])->get()
            ->groupBy('service_date')->map(fn ($reports) => $reports->sortByDesc('id')->first())->values() : collect();
        $monthAvg = $lastMonthSunday->isNotEmpty() ? (int) round($lastMonthSunday->avg('member_count')) : null;
        $busingTotal = $busingRows->isNotEmpty() ? (int) $busingRows->sum('bus_count') : null;
        $activeMembers = (clone $memberQuery)->whereNotNull('last_visited_at')->whereDate('last_visited_at', '>=', $today->copy()->subDays(30))->count();
        $birthdays = (clone $memberQuery)->whereNotNull('dob')->get()->map(function ($member) use ($today) {
            $birth = Carbon::parse($member->dob);
            $next = $today->copy()->startOfYear()->month($birth->month);
            $next->day(min($birth->day, $next->daysInMonth));
            if ($next->lt($today)) {
                $next = $today->copy()->addYear()->startOfYear()->month($birth->month);
                $next->day(min($birth->day, $next->daysInMonth));
            }
            return ['member' => $member, 'date' => $next];
        })->filter(fn ($birthday) => $birthday['date']->lte($today->copy()->addDays(30)))
            ->sortBy(fn ($birthday) => $birthday['date']->timestamp)->take(5)->values();

        $comparisonId = Bacenta::where('id', '!=', $bacenta->id)->orderBy('bacenta_name')->value('id');

        return compact('totalShepherds', 'comparisonId', 'today', 'weekStart', 'sundayService', 'weeklyServices', 'weeklyTotal', 'totalMembers', 'newThisMonth', 'newThisWeek', 'latestSunday', 'sundayReport', 'weeklyReports', 'latestWeekly', 'thisWeekReports', 'busingDate', 'busingTotal', 'sontaBreakdown', 'recentMembers', 'history', 'monthAvg', 'activeMembers', 'birthdays');
    }

    public function compare(Bacenta $a, Bacenta $b): array
    {
        return ['first' => ['bacenta' => $a, ...$this->build($a)], 'second' => ['bacenta' => $b, ...$this->build($b)]];
    }
}
