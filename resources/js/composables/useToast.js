import { reactive, readonly } from 'vue';

/*
 * const toast = useToast();
 * toast({ tone: 'success', title: 'Saved' });
 *
 * Error toasts stay until dismissed. Toaster, mounted once in app.js, draws them.
 */
const toasts = reactive([]);
let next = 0;

function dismiss(id) {
    const index = toasts.findIndex((t) => t.id === id);
    if (index >= 0) toasts.splice(index, 1);
}

export function useToast() {
    return ({ tone = 'info', title, message = '', duration = 5000 }) => {
        const id = ++next;
        toasts.push({ id, tone, title, message, duration: tone === 'danger' ? Infinity : duration });

        return id;
    };
}

export function useToastState() {
    return { toasts: readonly(toasts), dismiss };
}
