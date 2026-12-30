import type { IconName } from '@/utils/icons';

type RunEvent = App.Data.Runs.RunEventData;

type Input = Record<string, unknown>;

export type Action = { icon: IconName; title: string };

const VERDICT_BLOCK = /^[ \t]*```json[ \t]*\r?\n(?:(?!^[ \t]*```)[\s\S])*?"verdict"(?:(?!^[ \t]*```)[\s\S])*?(?:^[ \t]*```[ \t]*$|(?![\s\S]))/gm;

export const withoutVerdict = (text: string): string => text.replace(VERDICT_BLOCK, '').trim();

export const failed = (event: RunEvent): boolean => event.kind === 'error' || event.status === 'error';

export const asText = (value: unknown): string => {
    if (value === null || value === undefined) {
        return '';
    }

    return typeof value === 'string' ? value : JSON.stringify(value, null, 2);
};

const parse = (value: unknown): Input => {
    try {
        const data = typeof value === 'string' ? JSON.parse(value) : value;

        return data && typeof data === 'object' ? (data as Input) : {};
    } catch {
        return {};
    }
};

const string = (value: unknown): string => (typeof value === 'string' || typeof value === 'number' ? String(value) : '');

const short = (value: string, length = 60): string => (value.length > length ? `${value.slice(0, length - 1)}…` : value);

const quoted = (value: string): string => (value ? `'${short(value)}'` : '');

const NAMED = [
    /getByRole\('\w+', \{ name: (?:'((?:\\.|[^'\\])*)'|\/((?:\\.|[^/\\])*)\/)/,
    /getBy(?:Text|Label|Placeholder|TestId|AltText|Title)\('((?:\\.|[^'\\])*)'/,
    /(?:has-text|text)[=(]\\?"((?:[^"\\]|\\[^"])*)/,
    /\[(?:placeholder|aria-label|name)[\^*$]?=\\?"((?:[^"\\]|\\[^"])*)/,
];

const targetName = (input: Input, output: string, key = 'target'): string => {
    const described = string(input[key === 'target' ? 'element' : `${key.replace('Target', '')}Element`]);

    if (described) {
        return quoted(described);
    }

    const code = /```js\n([\s\S]*?)```/.exec(output)?.[1] ?? '';
    const target = string(input[key]);

    for (const source of [code, target]) {
        for (const pattern of NAMED) {
            const match = pattern.exec(source);
            const name = match?.[1] ?? match?.[2];

            if (name) {
                return quoted(name.replace(/\\(.)/g, '$1'));
            }
        }
    }

    const role = /getByRole\('(\w+)'/.exec(code)?.[1];

    if (role) {
        return `a ${role}`;
    }

    if (/\b(input|textarea|select)\b/.test(target)) {
        return 'a field';
    }

    return /^(f\d+)?e\d+$/.test(target) || /[[\]>#=]|^\.|>>/.test(target) || !target ? 'an element' : quoted(target);
};

const path = (url: string): string => {
    try {
        const parsed = new URL(url);

        return short(`${parsed.pathname}${parsed.search}`);
    } catch {
        return short(url);
    }
};

type Phrase = { icon: IconName; done: string; attempt: string };

const phrase = (icon: IconName, done: string, attempt: string): Phrase => ({ icon, done, attempt });

const describers: Record<string, (input: Input, output: string) => Phrase> = {
    navigate: (input) => phrase('globe', `Opened ${path(string(input.url))}`, `open ${path(string(input.url))}`),
    navigate_back: () => phrase('back', 'Went back a page', 'go back a page'),
    snapshot: () => phrase('page', 'Read the page', 'read the page'),
    find: (input) => {
        const needle = short(string(input.regex) || quoted(string(input.text)));

        return phrase('search', `Searched the page for ${needle}`, `search the page for ${needle}`);
    },
    click: (input, output) => {
        const name = targetName(input, output);

        return phrase('pointer', `Clicked ${name}`, `click ${name}`);
    },
    hover: (input, output) => {
        const name = targetName(input, output);

        return phrase('pointer', `Hovered over ${name}`, `hover over ${name}`);
    },
    drag: (input, output) => {
        const name = `${targetName(input, output, 'startTarget')} to ${targetName(input, output, 'endTarget')}`;

        return phrase('pointer', `Dragged ${name}`, `drag ${name}`);
    },
    type: (input, output) => {
        const text = string(input.text);
        const value = /^CRED_\w+$/.test(text) ? `the saved secret ${text}` : quoted(text);
        const rest = `${value} into ${targetName(input, output)}`;

        return phrase('keyboard', `Typed ${rest}`, `type ${rest}`);
    },
    fill_form: (input) => {
        const fields = Array.isArray(input.fields) ? input.fields.map((field) => string(parse(field).name)).filter(Boolean) : [];
        const names = short(fields.join(', ') || 'a form');

        return phrase('keyboard', `Filled in ${names}`, `fill in ${names}`);
    },
    select_option: (input, output) => {
        const values = Array.isArray(input.values) ? input.values.map(string).join(', ') : '';
        const rest = `${quoted(values)} in ${targetName(input, output)}`;

        return phrase('pointer', `Chose ${rest}`, `choose ${rest}`);
    },
    press_key: (input) => phrase('keyboard', `Pressed ${string(input.key)}`, `press ${string(input.key)}`),
    handle_dialog: (input) =>
        input.accept ? phrase('check', 'Accepted a dialog', 'accept a dialog') : phrase('cross', 'Dismissed a dialog', 'dismiss a dialog'),
    take_screenshot: (input) => {
        const name = string(input.filename);

        return phrase('camera', `Took a screenshot ${name}`, `take a screenshot ${name}`);
    },
    wait_for: (input) => {
        if (input.textGone) {
            const text = quoted(string(input.textGone));

            return phrase('clock', `Waited for ${text} to go`, `see ${text} go`);
        }

        if (input.text) {
            const text = quoted(string(input.text));

            return phrase('clock', `Waited for ${text} to appear`, `see ${text} appear`);
        }

        const seconds = `${string(input.time)} ${string(input.time) === '1' ? 'second' : 'seconds'}`;

        return phrase('clock', `Waited ${seconds}`, `wait ${seconds}`);
    },
    tabs: (input) => phrase('page', `Managed tabs (${string(input.action)})`, `manage tabs (${string(input.action)})`),
    resize: (input) => {
        const size = `${string(input.width)}×${string(input.height)}`;

        return phrase('page', `Resized the window to ${size}`, `resize the window to ${size}`);
    },
    console_messages: () => phrase('terminal', 'Checked the browser console', 'check the browser console'),
    close: () => phrase('cross', 'Closed the browser', 'close the browser'),
};

export const describeAction = (event: RunEvent): Action => {
    const name = string(event.tool)
        .replace(/^playwright_/, '')
        .replace(/^browser_/, '');
    const describer = Object.hasOwn(describers, name) ? describers[name] : null;
    const label = name.replaceAll('_', ' ') || 'a tool';
    const { icon, done, attempt } = describer
        ? describer(parse(event.input), asText(event.output))
        : phrase('terminal', `Used ${label}`, `use ${label}`);

    return { icon, title: (failed(event) ? `Could not ${attempt}` : done).trim() };
};

export const screenshotOf = (event: RunEvent): string | null =>
    string(event.tool).endsWith('take_screenshot') && !failed(event) ? string(parse(event.input).filename).split('/').pop() || null : null;

export const elapsed = (from: string, to: string): string => {
    const seconds = Math.max(0, Math.round((new Date(to).getTime() - new Date(from).getTime()) / 1000));

    return `+${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
};
