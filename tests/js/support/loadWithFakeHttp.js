import { vi } from 'vitest';
import { installFakeHttpAdapter } from './fakeHttpAdapter.js';

export async function loadWithFakeHttp(modulePath) {
    const fakeHttp = installFakeHttpAdapter({ unmatchedReply: { status: 200 } });
    vi.resetModules();
    const loadedModule = await import(/* @vite-ignore */ modulePath);

    return { fakeHttp, loadedModule };
}
