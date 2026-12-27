<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ImagePlus, X } from '@lucide/vue';
import { computed, onBeforeUnmount, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Spinner } from '@/components/ui/spinner';
import { downscalePhoto } from '@/lib/photos';
import { store, update } from '@/routes/items';
import { rules } from '@/routes/legal';
import type { Item, Option } from '@/types';

const props = defineProps<{
    item?: Item;
    categories: Option[];
    conditions: Option[];
    districts: Option[];
    maxPhotos: number;
}>();

const form = useForm({
    title: props.item?.title ?? '',
    description: props.item?.description ?? '',
    category: props.item?.category.value ?? '',
    condition: props.item?.condition.value ?? '',
    district: props.item?.district.value ?? '',
    locality: props.item?.locality ?? '',
    photos: [] as File[],
    remove_photos: [] as number[],
    rules: false,
});

// Server errors for uploads arrive as "photos" or "photos.N".
const errors = computed(
    () => form.errors as Record<string, string | undefined>,
);
const photoError = computed(
    () =>
        Object.entries(errors.value).find(([key]) =>
            key.startsWith('photos'),
        )?.[1],
);

const keptPhotos = computed(() =>
    (props.item?.photos ?? []).filter(
        (photo) => !form.remove_photos.includes(photo.id),
    ),
);

const previews = ref<string[]>([]);
const photoCount = computed(() => keptPhotos.value.length + form.photos.length);
const canAddPhotos = computed(() => photoCount.value < props.maxPhotos);

const clearPhotoErrors = () => {
    for (const key of Object.keys(form.errors)) {
        if (key.startsWith('photos')) {
            form.clearErrors(key as keyof typeof form.errors);
        }
    }
};

// Batches of photos still being shrunk; the form is not sent until they are in.
const preparing = ref(0);
let queue: Promise<void> = Promise.resolve();

const addPhotos = (event: Event) => {
    const input = event.target as HTMLInputElement;
    const picked = Array.from(input.files ?? []);

    preparing.value++;

    // One photo at a time and one batch after the other: it keeps the order and the memory use low.
    queue = queue
        .then(async () => {
            for (const original of picked) {
                if (!canAddPhotos.value) {
                    break;
                }

                const file = await downscalePhoto(original);

                form.photos.push(file);
                previews.value.push(URL.createObjectURL(file));
            }
        })
        .finally(() => preparing.value--);

    // Lets the same file be picked again after it was removed.
    input.value = '';
    clearPhotoErrors();
};

const removeNewPhoto = (index: number) => {
    URL.revokeObjectURL(previews.value[index]);
    previews.value.splice(index, 1);
    form.photos.splice(index, 1);
    clearPhotoErrors();
};

const removeSavedPhoto = (id: number) => {
    form.remove_photos.push(id);
    clearPhotoErrors();
};

onBeforeUnmount(() => previews.value.forEach(URL.revokeObjectURL));

const submit = () => {
    if (preparing.value > 0) {
        return;
    }

    form.post(props.item ? update(props.item.id).url : store().url);
};
</script>

<template>
    <form class="space-y-6" novalidate @submit.prevent="submit">
        <div>
            <label for="title" class="field-label">Título</label>
            <input
                id="title"
                v-model="form.title"
                type="text"
                maxlength="120"
                required
                class="field mt-1.5"
                placeholder="Ex.: Cama de solteiro com gavetas"
                :aria-invalid="Boolean(errors.title)"
            />
            <InputError :message="errors.title" class="mt-1.5" />
        </div>

        <div>
            <label for="description" class="field-label">Descrição</label>
            <textarea
                id="description"
                v-model="form.description"
                rows="5"
                maxlength="2000"
                required
                class="field mt-1.5"
                placeholder="Estado, medidas, o que inclui e como pode ser levantado."
                :aria-invalid="Boolean(errors.description)"
            ></textarea>
            <InputError :message="errors.description" class="mt-1.5" />
        </div>

        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <label for="category" class="field-label">Categoria</label>
                <select
                    id="category"
                    v-model="form.category"
                    required
                    class="field mt-1.5 cursor-pointer"
                    :aria-invalid="Boolean(errors.category)"
                >
                    <option value="" disabled>Escolhe uma categoria</option>
                    <option
                        v-for="option in categories"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <InputError :message="errors.category" class="mt-1.5" />
            </div>

            <div>
                <label for="condition" class="field-label"
                    >Estado do item</label
                >
                <select
                    id="condition"
                    v-model="form.condition"
                    required
                    class="field mt-1.5 cursor-pointer"
                    :aria-invalid="Boolean(errors.condition)"
                >
                    <option value="" disabled>Escolhe o estado</option>
                    <option
                        v-for="option in conditions"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <InputError :message="errors.condition" class="mt-1.5" />
            </div>

            <div>
                <label for="district" class="field-label">Distrito</label>
                <select
                    id="district"
                    v-model="form.district"
                    required
                    class="field mt-1.5 cursor-pointer"
                    :aria-invalid="Boolean(errors.district)"
                >
                    <option value="" disabled>Escolhe o distrito</option>
                    <option
                        v-for="option in districts"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <InputError :message="errors.district" class="mt-1.5" />
            </div>

            <div>
                <label for="locality" class="field-label"
                    >Localidade (opcional)</label
                >
                <input
                    id="locality"
                    v-model="form.locality"
                    type="text"
                    maxlength="80"
                    class="field mt-1.5"
                    placeholder="Ex.: Benfica"
                    :aria-invalid="Boolean(errors.locality)"
                />
                <InputError :message="errors.locality" class="mt-1.5" />
            </div>
        </div>

        <fieldset>
            <legend class="field-label">Fotos</legend>
            <p id="photos-help" class="mt-1 text-sm text-ink/70">
                Entre 1 e {{ maxPhotos }} fotos, em JPG, PNG ou WebP, até 5 MB
                cada. A primeira é a que aparece na listagem.
            </p>

            <ul class="mt-3 grid grid-cols-3 gap-3 sm:grid-cols-5">
                <li
                    v-for="photo in keptPhotos"
                    :key="`saved-${photo.id}`"
                    class="relative aspect-square overflow-hidden rounded-xl border border-ink/10 bg-white"
                >
                    <img
                        :src="photo.url"
                        alt="Foto guardada"
                        class="size-full object-cover"
                    />
                    <button
                        type="button"
                        class="absolute top-1.5 right-1.5 flex size-7 cursor-pointer items-center justify-center rounded-full bg-white/95 text-ink shadow-sm hover:text-destructive"
                        aria-label="Remover foto guardada"
                        @click="removeSavedPhoto(photo.id)"
                    >
                        <X class="size-4" aria-hidden="true" />
                    </button>
                </li>
                <li
                    v-for="(preview, index) in previews"
                    :key="preview"
                    class="rise relative aspect-square overflow-hidden rounded-xl border border-ink/10 bg-white"
                >
                    <img
                        :src="preview"
                        :alt="`Nova foto ${index + 1}`"
                        class="size-full object-cover"
                    />
                    <button
                        type="button"
                        class="absolute top-1.5 right-1.5 flex size-7 cursor-pointer items-center justify-center rounded-full bg-white/95 text-ink shadow-sm hover:text-destructive"
                        :aria-label="`Remover nova foto ${index + 1}`"
                        @click="removeNewPhoto(index)"
                    >
                        <X class="size-4" aria-hidden="true" />
                    </button>
                </li>
                <li v-if="canAddPhotos">
                    <label
                        class="flex aspect-square cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-ink/20 bg-white text-sm font-semibold text-brand-800 transition-colors hover:border-brand-500 hover:bg-brand-50 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-brand-600"
                    >
                        <ImagePlus class="size-6" aria-hidden="true" />
                        Adicionar
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp"
                            multiple
                            class="sr-only"
                            aria-describedby="photos-help"
                            data-test="photos-input"
                            @change="addPhotos"
                        />
                    </label>
                </li>
            </ul>
            <InputError :message="photoError" class="mt-2" />
        </fieldset>

        <div
            v-if="!item"
            class="flex flex-col gap-3 rounded-2xl bg-brand-50 p-4"
        >
            <p class="text-sm leading-relaxed text-ink/80">
                <strong class="font-bold text-ink"
                    >Levantamento no local.</strong
                >
                Quem receber vem buscar o item, à hora que combinarem. Não há
                envios nem pagamentos.
            </p>
            <label class="flex cursor-pointer items-start gap-3 text-sm">
                <input
                    v-model="form.rules"
                    type="checkbox"
                    class="mt-0.5 size-4 shrink-0 accent-brand-700"
                    :aria-invalid="Boolean(errors.rules)"
                    aria-describedby="rules-error"
                    data-test="rules-checkbox"
                />
                <span>
                    Li e aceito as
                    <a
                        :href="rules().url"
                        target="_blank"
                        rel="noopener"
                        class="font-semibold text-brand-800 underline underline-offset-4"
                        >Regras das doações</a
                    >.
                </span>
            </label>
            <InputError id="rules-error" :message="errors.rules" />
        </div>

        <InputError :message="errors.limit" />

        <div class="flex flex-wrap items-center gap-4 pt-2">
            <button
                class="btn btn-primary px-6 py-3 text-base"
                :disabled="form.processing || preparing > 0"
                data-test="save-item-button"
            >
                <Spinner v-if="form.processing || preparing > 0" />
                {{ item ? 'Guardar alterações' : 'Publicar doação' }}
            </button>
            <p
                v-if="form.progress"
                class="text-sm text-ink/70"
                aria-live="polite"
            >
                A enviar fotos: {{ form.progress.percentage }}%
            </p>
        </div>
    </form>
</template>
