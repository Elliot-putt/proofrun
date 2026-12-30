export const clamp = (value: number): number => Math.max(0, Math.min(1, value));

export const ease = (value: number): number => {
    const x = clamp(value);

    return x * x * (3 - 2 * x);
};

export const span = (value: number, from: number, to: number): number => ease((value - from) / (to - from));
