export type DemoState = {
    screen: 'blank' | 'login' | 'shop';
    cursor: [number, number];
    username: boolean;
    password: boolean;
    added: boolean;
    code: string;
    applied: boolean;
    reloading: boolean;
    step: number;
    shots: number;
    comment: boolean;
    label: boolean;
    press: number;
};

export type DemoFrame = { at: number; log?: string } & Partial<DemoState>;

export const initialState: DemoState = {
    screen: 'blank',
    cursor: [82, 82],
    username: false,
    password: false,
    added: false,
    code: '',
    applied: false,
    reloading: false,
    step: 0,
    shots: 0,
    comment: false,
    label: false,
    press: 0,
};

export const planSteps = [
    'Sign in as the test shopper',
    'Add an item to the basket',
    'Apply the code SAVE10',
    'Check the total drops by 10%',
    'Reload and check it stuck',
];

export const duration = 14000;

export const frames: DemoFrame[] = [
    { at: 300, screen: 'login', log: 'browser_navigate  https://staging.example.com/login' },
    { at: 1100, cursor: [50, 40] },
    { at: 1700, username: true, press: 1, log: 'browser_type  CRED_1_USERNAME' },
    { at: 2300, cursor: [50, 57] },
    { at: 2900, password: true, press: 2, log: 'browser_type  CRED_1_PASSWORD' },
    { at: 3500, cursor: [50, 74] },
    { at: 4000, press: 3, log: 'browser_click  "Sign in"' },
    { at: 4400, screen: 'shop', step: 1, shots: 1, log: 'browser_take_screenshot  01-signed-in.png' },
    { at: 5100, cursor: [26, 76] },
    { at: 5600, press: 4, added: true, step: 2, log: 'browser_click  "Add to basket"' },
    { at: 6400, cursor: [67, 61] },
    { at: 6900, press: 5, code: 'SAVE10', log: 'browser_type  SAVE10' },
    { at: 7500, cursor: [89, 61] },
    { at: 8000, press: 6, applied: true, step: 3, log: 'browser_click  "Apply"' },
    { at: 8900, step: 4, shots: 2, log: 'browser_take_screenshot  02-discount.png' },
    { at: 9700, reloading: true, log: 'browser_navigate  https://staging.example.com/basket' },
    { at: 10500, reloading: false, log: 'browser_wait_for  "£21.60"' },
    { at: 11100, step: 5, shots: 3, log: 'browser_take_screenshot  03-after-reload.png' },
    { at: 11700, comment: true },
    { at: 12500, label: true },
];

export function stateAt(time: number): { state: DemoState; log: string[] } {
    const state = { ...initialState };
    const log: string[] = [];

    for (const { at, log: line, ...patch } of frames) {
        if (at > time) {
            break;
        }

        Object.assign(state, patch);

        if (line) {
            log.push(line);
        }
    }

    return { state, log };
}
