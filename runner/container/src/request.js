export const PROVIDER_ENV = {
    anthropic: ['ANTHROPIC_API_KEY'],
    openai: ['OPENAI_API_KEY'],
    google: ['GOOGLE_GENERATIVE_AI_API_KEY'],
    openrouter: ['OPENROUTER_API_KEY'],
    'amazon-bedrock': ['AWS_BEARER_TOKEN_BEDROCK', 'AWS_REGION'],
    'cloudflare-workers-ai': ['CLOUDFLARE_ACCOUNT_ID', 'CLOUDFLARE_API_KEY'],
    mistral: ['MISTRAL_API_KEY'],
    groq: ['GROQ_API_KEY'],
    xai: ['XAI_API_KEY'],
    deepseek: ['DEEPSEEK_API_KEY'],
    opencode: [],
};

export const DEFAULT_TIMEOUT_SECONDS = 900;
export const MAX_TIMEOUT_SECONDS = 3600;

function isStringMap(value) {
    return value !== null
        && typeof value === 'object'
        && !Array.isArray(value)
        && Object.values(value).every((item) => typeof item === 'string');
}

export function quoteDotenv(value) {
    const quote = ["'", '`', '"'].find((candidate) => !value.includes(candidate));

    if (!quote || value.includes('\r') || (quote === '"' && /\\[nr]/.test(value))) {
        return null;
    }

    return `${quote}${value}${quote}`;
}

function parseModel(model) {
    const match = typeof model === 'string' && /^([a-z0-9][a-z0-9-]*)\/([A-Za-z0-9._:/@-]+)$/.exec(model);

    return match && Object.hasOwn(PROVIDER_ENV, match[1]) ? match[1] : null;
}

function providerEnvironment(provider, env) {
    return Object.fromEntries(PROVIDER_ENV[provider].filter((name) => env[name]).map((name) => [name, env[name]]));
}

export function parseFixRequest(body, archiveOrigin) {
    const { prompt, systemPrompt, model, env = {}, archiveUrl, archiveToken, timeoutSeconds = DEFAULT_TIMEOUT_SECONDS } = body;

    if ([prompt, systemPrompt, archiveToken].some((value) => typeof value !== 'string' || value.trim() === '')) {
        return { error: 'prompt, systemPrompt and archiveToken are required' };
    }

    const provider = parseModel(model);

    if (!provider || (!isStringMap(env) && !(Array.isArray(env) && env.length === 0))) {
        return { error: 'A known model and an env object of strings are required' };
    }

    if (!Number.isInteger(timeoutSeconds) || timeoutSeconds < 1 || timeoutSeconds > MAX_TIMEOUT_SECONDS) {
        return { error: `timeoutSeconds must be an integer from 1 to ${MAX_TIMEOUT_SECONDS}` };
    }

    if (typeof archiveUrl !== 'string' || !URL.canParse(archiveUrl) || new URL(archiveUrl).origin !== archiveOrigin) {
        return { error: `archiveUrl must be on ${archiveOrigin}` };
    }

    return {
        run: {
            prompt,
            systemPrompt,
            model,
            provider,
            env: providerEnvironment(provider, env),
            secrets: { REPOSITORY_TOKEN: archiveToken },
            archiveUrl,
            timeoutSeconds,
        },
    };
}

export function parseRunRequest(body) {
    if (!body || typeof body !== 'object') {
        return { error: 'Body must be a JSON object' };
    }

    const { prompt, systemPrompt = null, allowedHosts = [], model, env = {}, secrets = {}, startUrl, timeoutSeconds = DEFAULT_TIMEOUT_SECONDS } = body;

    if (typeof prompt !== 'string' || prompt.trim() === '') {
        return { error: 'prompt is required' };
    }

    if (systemPrompt !== null && (typeof systemPrompt !== 'string' || systemPrompt.trim() === '')) {
        return { error: 'systemPrompt must be a non-empty string' };
    }

    const match = typeof model === 'string' && /^([a-z0-9][a-z0-9-]*)\/([A-Za-z0-9._:/@-]+)$/.exec(model);

    if (!match || !Object.hasOwn(PROVIDER_ENV, match[1])) {
        return { error: `model must be provider/model with a provider of ${Object.keys(PROVIDER_ENV).join(', ')}` };
    }

    if (!isStringMap(env) && !(Array.isArray(env) && env.length === 0)) {
        return { error: 'env must be an object of strings' };
    }

    if (!isStringMap(secrets) && !(Array.isArray(secrets) && secrets.length === 0)) {
        return { error: 'secrets must be an object of strings' };
    }

    for (const [name, value] of Object.entries(secrets)) {
        if (!/^[A-Za-z_][A-Za-z0-9_]*$/.test(name)) {
            return { error: `Invalid secret name: ${name}` };
        }

        if (quoteDotenv(value) === null) {
            return { error: `Secret ${name} holds characters that cannot be written to a secrets file` };
        }
    }

    let url;

    try {
        url = new URL(startUrl);
    } catch {
        return { error: 'startUrl must be a URL' };
    }

    if (!['http:', 'https:'].includes(url.protocol)) {
        return { error: 'startUrl must be http or https' };
    }

    if (!Number.isInteger(timeoutSeconds) || timeoutSeconds < 1 || timeoutSeconds > MAX_TIMEOUT_SECONDS) {
        return { error: `timeoutSeconds must be an integer from 1 to ${MAX_TIMEOUT_SECONDS}` };
    }

    if (!Array.isArray(allowedHosts) || allowedHosts.length > 20 || !allowedHosts.every((host) => typeof host === 'string' && /^[a-z0-9.-]+(:\d+)?$/i.test(host))) {
        return { error: 'allowedHosts must be a list of host names, each with an optional port' };
    }

    const providerEnv = {};

    for (const name of PROVIDER_ENV[match[1]]) {
        if (env[name]) {
            providerEnv[name] = env[name];
        }
    }

    return {
        run: {
            prompt,
            systemPrompt,
            allowedHosts: [url.host, ...allowedHosts.map((host) => host.toLowerCase())],
            model,
            provider: match[1],
            env: providerEnv,
            secrets: { ...secrets },
            startUrl: url.href,
            timeoutSeconds,
        },
    };
}
