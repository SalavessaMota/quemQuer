<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { nextTick } from 'vue';
import { home } from '@/routes';

const props = defineProps<{
    // The id of a section of the home page.
    section: string;
}>();

const href = `${home().url}#${props.section}`;

const scrollToSection = () => {
    const target = document.getElementById(props.section);

    if (!target) {
        return;
    }

    const reduced = window.matchMedia(
        '(prefers-reduced-motion: reduce)',
    ).matches;

    target.scrollIntoView({
        behavior: reduced ? 'auto' : 'smooth',
        block: 'start',
    });

    // What a plain anchor link would do: reading continues from the section.
    target.setAttribute('tabindex', '-1');
    target.focus({ preventScroll: true });
};

// The address shows the section. Inertia changes it, so its own record of the page stays in step.
// It keeps one history entry per page whatever the hash, so Back leaves the page as before.
const showInAddress = () => {
    if (window.location.hash === `#${props.section}`) {
        return;
    }

    router.replace({
        url: `${window.location.pathname}${window.location.search}#${props.section}`,
        preserveScroll: true,
        preserveState: true,
    });
};

const go = (event: MouseEvent) => {
    // A new tab or window is left to the browser.
    if (
        event.button !== 0 ||
        event.metaKey ||
        event.ctrlKey ||
        event.shiftKey ||
        event.altKey
    ) {
        return;
    }

    event.preventDefault();

    if (window.location.pathname === home().url) {
        showInAddress();
        // After the click is over, so a menu that closes on it has let go of the focus.
        setTimeout(scrollToSection);

        return;
    }

    // From another page: open the home page at the top, then glide down to the section.
    router.visit(home().url, {
        onSuccess: () =>
            nextTick(() => {
                showInAddress();
                scrollToSection();
            }),
    });
};
</script>

<template>
    <a :href="href" @click="go"><slot /></a>
</template>
