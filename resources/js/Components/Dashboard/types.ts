import type { RunSummary } from '@/types/proofrun';

export type DashboardRun = RunSummary;

export type Stage = App.Data.Dashboard.StageData;

export type Hour = App.Data.Dashboard.HourData;

export type Dashboard = App.Data.Dashboard.DashboardData;

export const runName = (run: Pick<DashboardRun, 'pullRequestNumber' | 'title'>) =>
    run.pullRequestNumber ? `#${run.pullRequestNumber} ${run.title ?? ''}` : 'Smoke test';

export const ago = (iso: string) => {
    const minutes = Math.max(0, Math.round((Date.now() - new Date(iso).getTime()) / 60000));

    if (minutes < 60) {
        return `${minutes}m ago`;
    }

    return minutes < 1440 ? `${Math.round(minutes / 60)}h ago` : `${Math.round(minutes / 1440)}d ago`;
};
