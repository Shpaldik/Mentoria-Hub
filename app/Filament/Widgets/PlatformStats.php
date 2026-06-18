<?php

namespace App\Filament\Widgets;

use App\Models\Enrollment;
use App\Models\OpportunityApplication;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class PlatformStats extends BaseWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make(__('messages.admin_stat_users'), User::count())
                ->description(__('messages.admin_stat_users_hint'))
                ->color('primary'),
            Stat::make(__('messages.admin_stat_enrollments'), Enrollment::count())
                ->description(__('messages.admin_stat_enrollments_hint'))
                ->color('success'),
            Stat::make(__('messages.saved_opportunities'), DB::table('saved_opportunities')->count())
                ->description(__('messages.admin_stat_saved_hint'))
                ->color('warning'),
            Stat::make(__('messages.admin_applications'), OpportunityApplication::count())
                ->description(__('messages.admin_stat_applications_hint'))
                ->color('info'),
            Stat::make(__('messages.admin_stat_average_progress'), (int) round(Enrollment::avg('progress') ?? 0).'%')
                ->description(__('messages.admin_stat_average_progress_hint'))
                ->color('success'),
            Stat::make(__('messages.admin_stat_support'), $this->studentsNeedingSupport())
                ->description(__('messages.admin_stat_support_hint'))
                ->color('danger'),
        ];
    }

    private function studentsNeedingSupport(): int
    {
        return DB::table('saved_opportunities')
            ->join('opportunities', 'saved_opportunities.opportunity_id', '=', 'opportunities.id')
            ->whereBetween('opportunities.deadline', [now()->toDateString(), now()->addDays(7)->toDateString()])
            ->distinct('saved_opportunities.user_id')
            ->count('saved_opportunities.user_id');
    }
}
