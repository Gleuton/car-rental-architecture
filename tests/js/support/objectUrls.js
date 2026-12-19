import { vi } from 'vitest';

export function stubObjectUrls() {
    URL.createObjectURL = vi.fn((file) => `blob:${file.name}`);
    URL.revokeObjectURL = vi.fn();
}

export function removeObjectUrlStubs() {
    delete URL.createObjectURL;
    delete URL.revokeObjectURL;
}
