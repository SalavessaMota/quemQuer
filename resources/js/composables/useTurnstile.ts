import { usePage } from '@inertiajs/vue3';
import type { ComputedRef, Ref } from 'vue';
import { computed, ref, useTemplateRef } from 'vue';
import type Turnstile from '@/components/Turnstile.vue';

export type UseTurnstileReturn = {
    token: Ref<string>;
    waiting: ComputedRef<boolean>;
    reset: () => void;
};

/**
 * State for a form protected by Turnstile. The form must render
 * <Turnstile ref="turnstile" v-model="token" /> and call reset() when each
 * request finishes. Everything is a no-op when Turnstile is disabled.
 */
export function useTurnstile(): UseTurnstileReturn {
    const page = usePage();
    const widget = useTemplateRef<InstanceType<typeof Turnstile>>('turnstile');
    const token = ref('');

    // An empty token would still cost a rate-limit attempt, so the form waits.
    const waiting = computed(
        () => Boolean(page.props.turnstileSiteKey) && token.value === '',
    );

    const reset = () => widget.value?.reset();

    return { token, waiting, reset };
}
