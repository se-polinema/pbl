import { computed, inject, useId } from 'vue';

export const FIELD = Symbol('field');

/** The id and ARIA attributes a control takes from its Field, or its own. */
export function useField(attrs) {
    const field = inject(FIELD, null);
    const own = useId();

    return computed(() => ({
        id: attrs.id ?? field?.id.value ?? own,
        'aria-describedby': attrs['aria-describedby'] ?? field?.describedBy.value,
        'aria-invalid': field?.invalid.value ? 'true' : attrs['aria-invalid'],
        required: field?.required.value || undefined,
    }));
}
