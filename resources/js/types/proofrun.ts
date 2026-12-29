export interface RunSummary {
    id: string;
    status: string;
    statusLabel: string;
    pullRequestNumber: number | null;
    title: string | null;
    commit: string | null;
    project: { id: string; name: string };
    createdAt: string;
}

export interface AiConnection {
    id: number;
    provider: string;
    label: string;
    model: string;
}
