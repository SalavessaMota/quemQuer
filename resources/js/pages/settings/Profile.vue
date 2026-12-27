<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { privacy } from '@/routes/legal';
import { data as exportData } from '@/routes/profile';
import { send } from '@/routes/verification';

const page = usePage();
const user = computed(() => page.props.auth.user!);
</script>

<template>
    <Head title="Perfil" />

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Perfil"
            description="O teu nome e os teus contactos"
        />

        <Form
            v-bind="ProfileController.update.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Nome</Label>
                <Input
                    id="name"
                    name="name"
                    :default-value="user.name"
                    required
                    autocomplete="name"
                    placeholder="O teu nome"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Email</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    :default-value="user.email"
                    required
                    autocomplete="username"
                    placeholder="email@exemplo.pt"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="phone">Telefone (opcional)</Label>
                <Input
                    id="phone"
                    type="tel"
                    name="phone"
                    :default-value="user.phone ?? ''"
                    autocomplete="tel"
                    placeholder="912 345 678"
                    aria-describedby="phone-help"
                />
                <p id="phone-help" class="text-xs text-muted-foreground">
                    Só é partilhado quando um pedido de interesse é aceite.
                </p>
                <InputError :message="errors.phone" />
            </div>

            <div v-if="page.props.mustVerifyEmail && !user.email_verified_at">
                <p class="-mt-4 text-sm text-muted-foreground">
                    O teu email ainda não está confirmado.
                    <Link
                        :href="send()"
                        as="button"
                        class="cursor-pointer text-foreground underline underline-offset-4"
                    >
                        Reenviar o email de confirmação.
                    </Link>
                </p>

                <div
                    v-if="page.props.status === 'verification-link-sent'"
                    class="mt-2 text-sm font-semibold text-brand-700"
                    role="status"
                >
                    Enviámos uma nova ligação de confirmação para o teu email.
                </div>
            </div>

            <Button :disabled="processing" data-test="update-profile-button"
                >Guardar</Button
            >
        </Form>
    </div>

    <div class="space-y-4">
        <Heading
            variant="small"
            title="Os teus dados"
            description="Descarrega uma cópia de tudo o que guardamos sobre ti"
        />
        <div class="flex flex-wrap items-center gap-4">
            <a
                :href="exportData().url"
                class="btn btn-outline"
                data-test="export-data-link"
                >Descarregar os meus dados</a
            >
            <Link
                :href="privacy()"
                class="text-sm font-semibold text-brand-800 underline underline-offset-4"
                >Política de Privacidade</Link
            >
        </div>
    </div>

    <DeleteUser />
</template>
