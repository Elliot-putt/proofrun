const MINIMUM_LENGTH = 4;

export function createRedactor(entries) {
    const pairs = [];

    for (const [name, value] of Object.entries(entries)) {
        if (!value || value.length < MINIMUM_LENGTH) {
            continue;
        }

        const forms = new Set([
            value,
            JSON.stringify(value).slice(1, -1),
            encodeURIComponent(value),
            new URLSearchParams({ v: value }).toString().slice(2),
            Buffer.from(value).toString('base64'),
        ]);

        for (const form of forms) {
            pairs.push([form, `<secret>${name}</secret>`]);
        }
    }

    pairs.sort((a, b) => b[0].length - a[0].length);

    return (text) => pairs.reduce((out, [form, label]) => out.replaceAll(form, label), String(text));
}
