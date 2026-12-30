import type { RunSummary } from '@/types/proofrun';

export interface DashboardRun extends RunSummary {
    reason: string | null;
    finishedAt: string | null;
}

export interface Stage {
    status: string;
    note: string;
    day: number;
    now: number;
}

export interface Hour {
    hour: string;
    passed: number;
    failed: number;
    other: number;
}

export interface Dashboard {
    today: { deployed: number; passed: number; failed: number; couldNotTest: number };
    attention: DashboardRun[];
    stages: Stage[];
    hours: Hour[];
    failing: DashboardRun[];
    recent: DashboardRun[];
    metrics: { median: number | null; p95: number | null; runs: number; passRate: number | null; reasons: { reason: string; count: number }[] };
}

export const runName = (run: Pick<DashboardRun, 'pullRequestNumber' | 'title'>) =>
    run.pullRequestNumber ? `#${run.pullRequestNumber} ${run.title ?? ''}` : 'Smoke test';

export const ago = (iso: string) => {
    const minutes = Math.max(0, Math.round((Date.now() - new Date(iso).getTime()) / 60000));

    if (minutes < 60) {
        return `${minutes}m ago`;
    }

    return minutes < 1440 ? `${Math.round(minutes / 60)}h ago` : `${Math.round(minutes / 1440)}d ago`;
};
