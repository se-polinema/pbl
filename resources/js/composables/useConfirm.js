import { reactive, readonly } from 'vue';

/*
 * const ask = useConfirm();
 * if (await ask({ title, message, tone: 'danger' })) { ... }
 *
 * With `action`, the dialog stays open and pending until the promise settles.
 * ConfirmHost, mounted once in app.js, draws the dialog.
 */
const state = reactive({ open: false, pending: false, options: {} });
let resolve = null;

function settle(answer) {
    state.open = false;
    state.pending = false;
    resolve?.(answer);
    resolve = null;
}

export function useConfirm() {
    return (options) => {
        settle(false);
        state.options = options;
        state.open = true;

        return new Promise((done) => { resolve = done; });
    };
}

export function useConfirmState() {
    return {
        state: readonly(state),
        cancel: () => settle(false),
        async accept() {
            state.pending = true;
            try {
                await state.options.action?.();
                settle(true);
            } catch (error) {
                settle(false);
                throw error;
            }
        },
    };
}
