export const fixBadges: Record<App.Enums.FixStatus, { tone: string; label: string }> = {
    queued: { tone: 'queued', label: 'Queued' },
    running: { tone: 'running', label: 'Fixing' },
    opened: { tone: 'passed', label: 'Pull request open' },
    no_fix: { tone: 'could_not_test', label: 'No fix found' },
    failed: { tone: 'failed', label: 'Fix failed' },
};
