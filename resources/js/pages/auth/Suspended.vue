<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import DeleteUser from '@/components/DeleteUser.vue';
import { logout } from '@/routes';
import { data as exportData } from '@/routes/profile';

defineOptions({
    layout: {
        title: 'A tua conta foi suspensa',
        description:
            'Enquanto estiver suspensa, não podes publicar nem pedir doações, e as tuas doações não estão visíveis.',
    },
});

defineProps<{
    reason: string | null;
    contactEmail: string | null;
}>();
</script>

<template>
    <Head title="Conta suspensa" />

    <div class="space-y-6">
        <div
            v-if="reason"
            class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-900"
            role="status"
        >
            <p class="text-sm font-bold">Motivo</p>
            <p class="mt-1 text-sm">{{ reason }}</p>
        </div>

        <p class="text-sm text-ink/80">
            Se achas que foi um engano, escreve-nos<template
                v-if="contactEmail"
            >
                para
                <a
                    :href="`mailto:${contactEmail}`"
                    class="font-semibold text-brand-800 underline underline-offset-4"
                    >{{ contactEmail }}</a
                ></template
            >. Continuas a poder descarregar os teus dados e apagar a conta.
        </p>

        <div class="flex flex-wrap gap-3">
            <a :href="exportData().url" class="btn btn-outline"
                >Descarregar os meus dados</a
            >
            <Link
                :href="logout()"
                as="button"
                class="btn btn-outline"
                data-test="logout-button"
                >Sair</Link
            >
        </div>

        <DeleteUser />
    </div>
</template>
