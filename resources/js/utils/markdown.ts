export type Inline = { type: 'text'; text: string } | { type: 'code'; text: string } | { type: 'strong' | 'em'; children: Inline[] };

export type Block =
    | { type: 'paragraph' | 'heading' | 'quote'; lines: Inline[][] }
    | { type: 'code'; text: string }
    | { type: 'list'; ordered: boolean; start: number; items: { depth: number; content: Inline[] }[] }
    | { type: 'table'; head: Inline[][]; rows: Inline[][][] };

const INLINE = /(`[^`\n]+`)|(\*\*(?=\S)[\s\S]+?\*\*)|(\*(?=[^\s*])[^*\n]+?\*)/;

const inline = (text: string): Inline[] => {
    const match = INLINE.exec(text);

    if (!match) {
        return text ? [{ type: 'text', text }] : [];
    }

    const [found, code, strong] = match;
    const node: Inline = code
        ? { type: 'code', text: found.slice(1, -1) }
        : strong
          ? { type: 'strong', children: inline(found.slice(2, -2)) }
          : { type: 'em', children: inline(found.slice(1, -1)) };

    return [...inline(text.slice(0, match.index)), node, ...inline(text.slice(match.index + found.length))];
};

const FENCE = /^\s*```/;
const ITEM = /^(\s*)([-*+]|\d+[.)])\s+(.*)$/;
const HEADING = /^#{1,6}\s+(.*)$/;
const QUOTE = /^>\s?/;
const DIVIDER = /^\s*\|?\s*:?-{3,}:?\s*(\|\s*:?-{3,}:?\s*)*\|?\s*$/;

const cells = (line: string): Inline[][] =>
    line
        .trim()
        .replace(/^\||\|$/g, '')
        .split('|')
        .map((cell) => inline(cell.trim()));

export const parseMarkdown = (source: string): Block[] => {
    const lines = source.replace(/\r/g, '').split('\n');
    const blocks: Block[] = [];
    let index = 0;

    const isTable = (at: number) => lines[at].includes('|') && DIVIDER.test(lines[at + 1] ?? '');
    const startsBlock = (at: number) =>
        FENCE.test(lines[at]) || ITEM.test(lines[at]) || HEADING.test(lines[at]) || QUOTE.test(lines[at]) || isTable(at);

    while (index < lines.length) {
        const line = lines[index];
        const item = ITEM.exec(line);
        const heading = HEADING.exec(line);

        if (!line.trim()) {
            index++;
        } else if (FENCE.test(line)) {
            const body: string[] = [];

            for (index++; index < lines.length && !FENCE.test(lines[index]); index++) {
                body.push(lines[index]);
            }

            index++;
            blocks.push({ type: 'code', text: body.join('\n') });
        } else if (heading) {
            blocks.push({ type: 'heading', lines: [inline(heading[1])] });
            index++;
        } else if (isTable(index)) {
            const head = cells(line);
            const rows: Inline[][][] = [];

            for (index += 2; index < lines.length && lines[index].includes('|'); index++) {
                rows.push(cells(lines[index]));
            }

            blocks.push({ type: 'table', head, rows });
        } else if (item) {
            const ordered = /\d/.test(item[2]);
            const list: Block = { type: 'list', ordered, start: ordered ? parseInt(item[2]) : 1, items: [] };

            for (let next = ITEM.exec(lines[index] ?? ''); next; next = ITEM.exec(lines[++index] ?? '')) {
                list.items.push({ depth: Math.min(3, Math.floor(next[1].length / 2)), content: inline(next[3]) });
            }

            blocks.push(list);
        } else {
            const quote = QUOTE.test(line);
            const body = [line];

            for (index++; index < lines.length && lines[index].trim() && (quote ? QUOTE.test(lines[index]) : !startsBlock(index)); index++) {
                body.push(lines[index]);
            }

            blocks.push({ type: quote ? 'quote' : 'paragraph', lines: body.map((text) => inline(quote ? text.replace(QUOTE, '') : text)) });
        }
    }

    return blocks;
};
