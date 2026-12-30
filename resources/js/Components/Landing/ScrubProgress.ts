import { defineComponent, watch } from 'vue';

export default defineComponent({
    props: { progress: { type: Number, required: true } },
    emits: ['scrub'],
    setup(props, { emit }) {
        watch(
            () => props.progress,
            (value) => emit('scrub', value),
        );

        return () => null;
    },
});
