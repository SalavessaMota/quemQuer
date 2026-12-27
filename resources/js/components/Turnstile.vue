<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef } from 'vue';
import InputError from '@/components/InputError.vue';

type TurnstileApi = {
    render: (
        container: HTMLElement,
        options: Record<string, unknown>,
    ) => string;
    reset: (widgetId: string) => void;
    remove: (widgetId: string) => void;
};

declare global {
    interface Window {
        turnstile?: TurnstileApi;
        onTurnstileLoad?: () => void;
    }
}

const SCRIPT_URL =
    'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=onTurnstileLoad';

let loader: Promise<TurnstileApi> | null = null;

// The script is loaded once and shared by every widget on the page.
const loadTurnstile = (): Promise<TurnstileApi> => {
    if (window.turnstile) {
        return Promise.resolve(window.turnstile);
    }

    loader ??= new Promise((resolve, reject) => {
        window.onTurnstileLoad = () => resolve(window.turnstile!);

        const script = document.createElement('script');
        script.src = SCRIPT_URL;
        script.async = true;
        script.defer = true;
        script.onerror = () => {
            loader = null;
            reject(new Error('Turnstile failed to load'));
        };
        document.head.appendChild(script);
    });

    return loader;
};

defineProps<{
    error?: string;
}>();

const token = defineModel<string>({ default: '' });

const page = usePage();
const siteKey = computed(() => page.props.turnstileSiteKey);
const container = useTemplateRef('container');

// Set when the script or the challenge fails, for example behind an ad blocker.
const failed = ref(false);

let widgetId: string | null = null;
let unmounted = false;

const render = async () => {
    if (!siteKey.value || !container.value) {
        return;
    }

    failed.value = false;

    try {
        const turnstile = await loadTurnstile();

        if (unmounted || !container.value) {
            return;
        }

        if (widgetId !== null) {
            turnstile.remove(widgetId);
            widgetId = null;
        }

        // The widget adds a hidden cf-turnstile-response input inside the form.
        widgetId = turnstile.render(container.value, {
            sitekey: siteKey.value,
            // The full widget needs 300px; narrower cards get the compact one.
            size: container.value.clientWidth < 300 ? 'compact' : 'flexible',
            language: 'pt',
            theme: 'light',
            callback: (value: string) => {
                token.value = value;
                failed.value = false;
            },
            'expired-callback': () => (token.value = ''),
            'error-callback': () => {
                token.value = '';
                failed.value = true;
            },
        });
    } catch {
        token.value = '';
        failed.value = true;
    }
};

onMounted(render);

onBeforeUnmount(() => {
    unmounted = true;

    if (widgetId !== null) {
        window.turnstile?.remove(widgetId);
        widgetId = null;
    }
});

// Tokens are single use: reset after every request, successful or not.
const reset = () => {
    token.value = '';
    failed.value = false;

    if (widgetId !== null) {
        window.turnstile?.reset(widgetId);
    }
};

defineExpose({ reset });
</script>

<template>
    <div v-if="siteKey" class="flex flex-col items-center gap-2">
        <div
            ref="container"
            class="flex min-h-[65px] w-full justify-center"
            data-test="turnstile"
        ></div>
        <div v-if="failed" class="text-center" role="alert">
            <p class="text-sm font-medium text-destructive">
                Não foi possível confirmar que não és um robô. Desativa
                bloqueadores de anúncios e tenta novamente.
            </p>
            <button
                type="button"
                class="mt-1 cursor-pointer rounded text-sm font-semibold text-brand-800 underline underline-offset-4"
                @click="render"
            >
                Tentar novamente
            </button>
        </div>
        <InputError :message="error" />
    </div>
</template>
