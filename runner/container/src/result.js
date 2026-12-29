const VERDICTS = ['passed', 'failed', 'skipped', 'could_not_test'];
const STATUSES = ['passed', 'failed', 'skipped'];

export function extractResult(text) {
    const blocks = [...text.matchAll(/^[ \t]*```json[ \t]*\r?\n([\s\S]*?)^[ \t]*```[ \t]*$/gm)];

    if (blocks.length === 0) {
        return { error: 'The agent did not end with a ```json result block' };
    }

    let data;

    try {
        data = JSON.parse(blocks.at(-1)[1]);
    } catch (error) {
        return { error: `The result block is not valid JSON: ${error.message}` };
    }

    if (!data || !VERDICTS.includes(data.verdict)) {
        return { error: `The result block needs a verdict of ${VERDICTS.join(', ')}` };
    }

    if (typeof data.summary !== 'string' || !Array.isArray(data.steps)) {
        return { error: 'The result block needs a summary string and a steps array' };
    }

    const steps = [];

    for (const step of data.steps) {
        if (!step || typeof step.title !== 'string' || !STATUSES.includes(step.status)) {
            return { error: `Every step needs a title and a status of ${STATUSES.join(', ')}` };
        }

        steps.push({
            title: step.title,
            status: step.status,
            detail: typeof step.detail === 'string' ? step.detail : '',
            screenshot: typeof step.screenshot === 'string' ? step.screenshot : null,
        });
    }

    return { result: { verdict: data.verdict, summary: data.summary, steps } };
}
