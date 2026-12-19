import { createApp } from 'vue';

export function mountComposable(useComposable) {
    let composable;
    const app = createApp({
        setup() {
            composable = useComposable();

            return () => null;
        },
    });

    app.mount(document.createElement('div'));

    return { composable, unmount: () => app.unmount() };
}
