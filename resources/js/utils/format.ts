export const runName = (run: { pullRequestNumber: number | null; title: string | null }): string =>
    run.pullRequestNumber ? `#${run.pullRequestNumber} ${run.title ?? ''}` : 'Smoke test';

export const ago = (iso: string): string => {
    const minutes = Math.max(0, Math.round((Date.now() - new Date(iso).getTime()) / 60000));

    if (minutes < 60) {
        return `${minutes}m ago`;
    }

    return minutes < 1440 ? `${Math.round(minutes / 60)}h ago` : `${Math.round(minutes / 1440)}d ago`;
};

export const duration = (seconds: number | null): string => {
    if (seconds === null) {
        return '—';
    }

    return seconds < 60 ? `${seconds}s` : `${Math.floor(seconds / 60)}m ${seconds % 60}s`;
};
