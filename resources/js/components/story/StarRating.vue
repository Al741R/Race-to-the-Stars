<script setup lang="ts">
import { Star } from '@lucide/vue';

/**
 * 1 to 5 stars. Editable with v-model, or read-only with :readonly.
 */
const model = defineModel<number>({ default: 0 });

withDefaults(defineProps<{ readonly?: boolean; size?: string }>(), {
    readonly: false,
    size: 'size-5',
});
</script>

<template>
    <div
        class="flex items-center gap-1"
        :role="readonly ? 'img' : 'radiogroup'"
        :aria-label="`Rating: ${model} out of 5`"
    >
        <component
            :is="readonly ? 'span' : 'button'"
            v-for="n in 5"
            :key="n"
            :type="readonly ? undefined : 'button'"
            :role="readonly ? undefined : 'radio'"
            :aria-checked="readonly ? undefined : model === n"
            :aria-label="readonly ? undefined : `${n} star${n > 1 ? 's' : ''}`"
            class="text-amber-300 transition"
            :class="
                readonly
                    ? ''
                    : 'cursor-pointer hover:scale-110 focus-visible:outline-2 focus-visible:outline-amber-300'
            "
            @click="!readonly && (model = n)"
        >
            <Star :class="[size, n <= model ? 'fill-current' : 'opacity-40']" />
        </component>
    </div>
</template>
