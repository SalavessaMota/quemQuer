<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import Turnstile from '@/components/Turnstile.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTurnstile } from '@/composables/useTurnstile';
import { update } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Nova palavra-passe',
        description: 'Escolhe a tua nova palavra-passe.',
    },
});

const props = defineProps<{
    token: string;
    email: string;
    passwordRules: string;
}>();

const inputEmail = ref(props.email);

const { token: turnstileToken, waiting, reset } = useTurnstile();
</script>

<template>
    <Head title="Nova palavra-passe" />

    <Form
        v-bind="update.form()"
        :transform="(data) => ({ ...data, token, email })"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        @finish="reset"
    >
        <div class="grid gap-5">
            <div class="grid gap-2">
                <Label for="email">Email</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    autocomplete="email"
                    v-model="inputEmail"
                    readonly
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="password">Palavra-passe</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    autofocus
                    placeholder="Palavra-passe"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation"
                    >Confirmar palavra-passe</Label
                >
                <PasswordInput
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    placeholder="Repete a palavra-passe"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <Turnstile
                ref="turnstile"
                v-model="turnstileToken"
                :error="errors['cf-turnstile-response']"
            />

            <Button
                type="submit"
                size="lg"
                class="w-full"
                :disabled="processing || waiting"
                data-test="reset-password-button"
            >
                <Spinner v-if="processing" />
                Guardar palavra-passe
            </Button>
        </div>
    </Form>
</template>
