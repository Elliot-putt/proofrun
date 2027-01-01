declare namespace App {
    namespace Data {
        export type UserData = {
            id: number;
            name: string;
            email: string;
            email_verified_at: string | null;
            has_password: boolean;
        };
        namespace Account {
            export type ApiTokenData = {
                id: number;
                name: string;
                abilities: string[];
                lastUsedAt: string | null;
                createdAt: string;
            };
            export type TokenAbilityData = {
                value: App.Enums.TokenAbility;
                label: string;
            };
        }
        namespace Connections {
            export type AiConnectionData = {
                id: number;
                provider: App.Enums.AiProvider;
                label: string;
                model: string;
            };
            export type AiProviderData = {
                value: App.Enums.AiProvider;
                label: string;
                needsKey: boolean;
                needsRegion: boolean;
            };
            export type CloudConnectionData = {
                authType: App.Enums.CloudAuthType;
                accountId: string | null;
                accountName: string | null;
                runnerStatus: App.Enums.RunnerStatus;
                runnerUrl: string | null;
                runnerError: string | null;
            };
            export type CloudflareConnectionData = {
                oauthAvailable: boolean;
                localRunner: boolean;
                connection: App.Data.Connections.CloudConnectionData | null;
            };
            export type GitHubAccountData = {
                id: number;
                login: string;
            };
            export type GitHubConnectionData = {
                configured: boolean;
                accounts: App.Data.Connections.GitHubAccountData[];
                installUrl: string | null;
                canDisconnect: boolean;
            };
            export type SlackConnectionData = {
                workspace: string | null;
                createAppUrl: string;
            };
        }
        namespace Costs {
            export type CostData = {
                pounds: number | null;
                sessions: number;
                unknown: number;
            };
            export type SpendData = {
                week: App.Data.Costs.CostData;
                allTime: App.Data.Costs.CostData;
            };
        }
        namespace Dashboard {
            export type DashboardData = {
                today: App.Data.Dashboard.TodayData;
                attention: App.Data.Runs.RunSummaryData[];
                stages: App.Data.Dashboard.StageData[];
                hours: App.Data.Dashboard.HourData[];
                failing: App.Data.Runs.RunSummaryData[];
                recent: App.Data.Runs.RunSummaryData[];
                metrics: App.Data.Dashboard.MetricsData;
                spend: App.Data.Costs.SpendData;
            };
            export type HourData = {
                hour: string;
                passed: number;
                failed: number;
                other: number;
            };
            export type LatestRunData = {
                id: string;
                status: App.Enums.RunStatus;
                statusLabel: string;
                pullRequestNumber: number | null;
                title: string | null;
            };
            export type MetricsData = {
                median: number | null;
                p95: number | null;
                runs: number;
                passRate: number | null;
                reasons: App.Data.Dashboard.ReasonData[];
            };
            export type ReasonData = {
                reason: string;
                count: number;
            };
            export type SetupData = {
                github: boolean;
                ai: boolean;
                runner: boolean;
                project: boolean;
            };
            export type SidebarData = {
                running: number;
                queued: number;
                waiting: number;
                failed: number;
                runner: boolean;
                model: boolean;
                github: boolean;
                latest: App.Data.Dashboard.LatestRunData | null;
            };
            export type StageData = {
                status: App.Enums.RunStatus;
                note: string;
                day: number;
                now: number;
            };
            export type TodayData = {
                deployed: number;
                passed: number;
                failed: number;
                couldNotTest: number;
                skipped: number;
            };
        }
        namespace GitHub {
            export type GitHubAppSetupData = {
                manifest: string;
                action: string;
                webhooks: boolean;
            };
        }
        namespace Integrations {
            export type AiModelData = {
                id: string;
                name: string;
            };
            export type CloudflareAccountData = {
                id: string;
                name: string;
            };
            export type RepositoryData = {
                full_name: string;
                default_branch: string;
                installation_id: number;
                private: boolean;
            };
        }
        namespace Projects {
            export type CredentialData = {
                id: number;
                name: string;
                username: string;
                notes: string | null;
            };
            export type ProjectData = {
                id: string;
                name: string;
                repository: string;
                deploy_branch: string;
                app_url: string;
                instructions: string | null;
                allowed_hosts: string | null;
                ai_connection_id: number | null;
                enabled: boolean;
                comment_on_pull_request: boolean;
                instructions_status: App.Enums.DraftStatus | null;
                instructions_draft: string | null;
                instructions_error: string | null;
                slack_channel: string | null;
                auto_fix: boolean;
            };
            export type ProjectListItemData = {
                id: string;
                name: string;
                repository: string;
                branch: string;
                enabled: boolean;
                runs: number;
            };
            export type ReadinessCheckData = {
                key: string;
                label: string;
                detail: string;
                required: boolean;
                done: boolean;
            };
            export type RepositoryListData = {
                items: App.Data.Integrations.RepositoryData[];
                error: string | null;
            };
        }
        namespace Runs {
            export type FixData = {
                status: App.Enums.FixStatus;
                summary: string | null;
                error: string | null;
                pullRequestUrl: string | null;
                files: string[];
            };
            export type FixListItemData = {
                id: string;
                status: App.Enums.FixStatus;
                runId: string;
                pullRequestNumber: number | null;
                title: string | null;
                projectName: string;
                summary: string | null;
                pullRequestUrl: string | null;
                createdAt: string;
                cost: App.Data.Costs.CostData | null;
            };
            export type ProjectReferenceData = {
                id: string;
                name: string;
            };
            export type RunDetailData = {
                id: string;
                status: App.Enums.RunStatus;
                statusLabel: string;
                trigger: App.Enums.RunTrigger;
                triggerLabel: string;
                pullRequestNumber: number | null;
                title: string | null;
                commit: string | null;
                project: App.Data.Runs.ProjectReferenceData;
                reason: string | null;
                seconds: number | null;
                createdAt: string;
                startedAt: string | null;
                finishedAt: string | null;
                finished: boolean;
                summary: string | null;
                error: string | null;
                repository: string;
                steps: App.Data.Runs.RunStepData[];
                log: App.Data.Runs.RunLogEntryData[];
                screenshots: App.Data.Runs.ScreenshotData[];
                cost: App.Data.Costs.CostData | null;
                fix: App.Data.Runs.FixData | null;
                fixCost: App.Data.Costs.CostData;
                fixable: boolean;
            };
            export type RunEventData = {
                seq: number;
                kind: string;
                at: string;
                text?: string | null;
                tool?: string | null;
                status?: string | null;
                input?: string | number | Record<string, any> | null;
                output?: string | number | Record<string, any> | null;
                ms?: number | null;
                reasoning?: number | null;
                cached?: number | null;
                cost?: number | null;
            };
            export type RunFiltersData = {
                status: string | null;
                on: string | null;
                since: string | null;
                hour: string | null;
                project: string | null;
                q: string | null;
                pr: boolean | null;
            };
            export type RunLogEntryData = {
                at: string;
                type: string;
                text: string;
            };
            export type RunStatusData = {
                id: string;
                status: App.Enums.RunStatus;
                finished: boolean;
                summary: string | null;
                pull_request: number | null;
                url: string;
                status_url: string;
            };
            export type RunStepData = {
                title: string;
                status: string;
                detail: string;
                screenshot: string | null;
            };
            export type RunSummaryData = {
                id: string;
                status: App.Enums.RunStatus;
                statusLabel: string;
                trigger: App.Enums.RunTrigger;
                pullRequestNumber: number | null;
                title: string | null;
                commit: string | null;
                project: App.Data.Runs.ProjectReferenceData;
                reason: string | null;
                seconds: number | null;
                createdAt: string;
                finishedAt: string | null;
                cost: App.Data.Costs.CostData | null;
            };
            export type ScreenshotData = {
                name: string;
                url: string;
            };
        }
        namespace Seo {
            export type FaqData = {
                question: string;
                answer: string;
            };
            export type SeoData = {
                siteName: string;
                title: string;
                description: string;
                canonical: string;
                indexable: boolean;
                image: string;
                imageWidth: number;
                imageHeight: number;
                imageAlt: string;
                structuredData: Record<string, any> | null;
            };
        }
    }
    namespace Enums {
        export type AiProvider =
            'anthropic' | 'openai' | 'google' | 'amazon-bedrock' | 'cloudflare-workers-ai' | 'openrouter' | 'mistral' | 'groq' | 'xai' | 'deepseek';
        export type CloudAuthType = 'oauth' | 'token';
        export type DraftStatus = 'writing' | 'ready' | 'failed';
        export type FixStatus = 'queued' | 'running' | 'opened' | 'no_fix' | 'failed';
        export type RunStatus = 'awaiting_deploy' | 'queued' | 'running' | 'passed' | 'failed' | 'skipped' | 'could_not_test' | 'errored';
        export type RunTrigger = 'manual' | 'merge' | 'deploy_hook' | 'github_deployment';
        export type RunnerStatus = 'not_deployed' | 'deploying' | 'ready' | 'failed';
        export type TokenAbility = 'projects:read' | 'runs:read' | 'runs:write' | 'deploy';
    }
}
declare namespace Illuminate {
    export type CursorPaginator<TKey, TValue> = {
        data: TKey extends string ? Record<TKey, TValue> : TValue[];
        links: {
            url: string | null;
            label: string;
            active: boolean;
        }[];
        meta: {
            path: string;
            per_page: number;
            next_cursor: string | null;
            next_page_url: string | null;
            prev_cursor: string | null;
            prev_page_url: string | null;
        };
    };
    export type CursorPaginatorInterface<TKey, TValue> = Illuminate.CursorPaginator<TKey, TValue>;
    export type LengthAwarePaginator<TKey, TValue> = {
        data: TKey extends string ? Record<TKey, TValue> : TValue[];
        links: {
            url: string | null;
            label: string;
            active: boolean;
        }[];
        meta: {
            total: number;
            current_page: number;
            first_page_url: string;
            from: number | null;
            last_page: number;
            last_page_url: string;
            next_page_url: string | null;
            path: string;
            per_page: number;
            prev_page_url: string | null;
            to: number | null;
        };
    };
    export type LengthAwarePaginatorInterface<TKey, TValue> = Illuminate.LengthAwarePaginator<TKey, TValue>;
}
declare namespace Spatie {
    namespace LaravelData {
        export type CursorPaginatedDataCollection<TKey, TValue> = Illuminate.CursorPaginator<TKey, TValue>;
        export type PaginatedDataCollection<TKey, TValue> = Illuminate.LengthAwarePaginator<TKey, TValue>;
    }
}
