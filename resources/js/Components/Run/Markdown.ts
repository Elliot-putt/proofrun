import { parseMarkdown, type Block, type Inline } from '@/utils/markdown';
import { computed, defineComponent, h, type VNodeChild } from 'vue';

const inline = (nodes: Inline[]): VNodeChild[] =>
    nodes.map((node) => {
        if (node.type === 'text') {
            return node.text;
        }

        if (node.type === 'code') {
            return h('code', { class: 'bg-sunk rounded px-1 font-mono text-[0.85em]' }, node.text);
        }

        return h(node.type, inline(node.children));
    });

const lines = (all: Inline[][]): VNodeChild[] => all.flatMap((line, index) => [index ? h('br') : null, ...inline(line)]);

const block = (node: Block): VNodeChild => {
    switch (node.type) {
        case 'code':
            return h('pre', { class: 'bg-sunk rounded-md p-3 font-mono text-xs break-all whitespace-pre-wrap' }, node.text);
        case 'list':
            return h(
                node.ordered ? 'ol' : 'ul',
                { class: [node.ordered ? 'list-decimal' : 'list-disc', 'space-y-1 pl-5'], start: node.ordered ? node.start : undefined },
                node.items.map((item) => h('li', { style: item.depth ? { marginLeft: `${item.depth}rem` } : undefined }, inline(item.content))),
            );
        case 'table':
            return h('div', { class: 'border-line overflow-x-auto rounded-md border', tabindex: 0, role: 'region', 'aria-label': 'Table' }, [
                h('table', { class: 'w-full text-left text-xs' }, [
                    h(
                        'thead',
                        { class: 'bg-sunk' },
                        h(
                            'tr',
                            node.head.map((cell) => h('th', { class: 'px-2 py-1.5' }, inline(cell))),
                        ),
                    ),
                    h(
                        'tbody',
                        node.rows.map((row) =>
                            h(
                                'tr',
                                { class: 'border-line border-t' },
                                row.map((cell) => h('td', { class: 'px-2 py-1.5 align-top' }, inline(cell))),
                            ),
                        ),
                    ),
                ]),
            ]);
        case 'heading':
            return h('p', { class: 'font-semibold' }, lines(node.lines));
        case 'quote':
            return h('blockquote', { class: 'border-edge text-ink-soft border-l-2 pl-3' }, lines(node.lines));
        default:
            return h('p', lines(node.lines));
    }
};

/** Renders untrusted markdown as elements only: no HTML, images or clickable links. */
export default defineComponent({
    props: { source: { type: String, required: true } },
    setup(props) {
        const blocks = computed(() => parseMarkdown(props.source));

        return () => h('div', { class: 'space-y-2 text-sm [overflow-wrap:anywhere]' }, blocks.value.map(block));
    },
});
