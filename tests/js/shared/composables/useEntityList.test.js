import { beforeEach, describe, expect, it, vi } from 'vitest';
import { useEntityList } from '@shared/composables/useEntityList.js';
import { mountComposable } from '../../support/mountComposable.js';
import { flushPromises } from '../../support/flushPromises.js';

function listResponse(items, meta = { current_page: 1, last_page: 1 }) {
    return { data: { data: items, meta } };
}

let fetchPage;

beforeEach(() => {
    fetchPage = vi.fn(() => Promise.resolve(listResponse([])));
});

describe('useEntityList', () => {
    it('loads the first page without a search as soon as it is mounted', () => {
        mountComposable(() => useEntityList(fetchPage));

        expect(fetchPage).toHaveBeenCalledExactlyOnceWith({ page: 1, search: '' });
    });

    it('exposes the items and the pagination of the loaded page', async () => {
        const meta = { current_page: 2, last_page: 5 };
        fetchPage.mockResolvedValue(listResponse([{ uuid: 'a' }, { uuid: 'b' }], meta));
        const { composable } = mountComposable(() => useEntityList(fetchPage));

        await flushPromises();

        expect(composable.items.value).toEqual([{ uuid: 'a' }, { uuid: 'b' }]);
        expect(composable.pagination.value).toEqual(meta);
    });

    it('sends the page, the search and the extra filters', async () => {
        const { composable } = mountComposable(() => useEntityList(fetchPage));

        await composable.loadList(3, 'gol', { status: 'active' });

        expect(fetchPage).toHaveBeenLastCalledWith({ page: 3, search: 'gol', status: 'active' });
        expect(composable.currentSearch.value).toBe('gol');
    });

    it('keeps the last search when only the page changes', async () => {
        const { composable } = mountComposable(() => useEntityList(fetchPage));
        await composable.loadList(1, 'gol');

        await composable.loadList(2);

        expect(fetchPage).toHaveBeenLastCalledWith({ page: 2, search: 'gol' });
    });

    it('keeps the current list and logs the error when a page fails to load', async () => {
        const failure = new Error('Network Error');
        const logError = vi.spyOn(console, 'error').mockImplementation(() => {});
        fetchPage.mockResolvedValueOnce(listResponse([{ uuid: 'a' }]));
        const { composable } = mountComposable(() => useEntityList(fetchPage));
        await flushPromises();
        fetchPage.mockRejectedValueOnce(failure);

        await composable.loadList(2);

        expect(composable.items.value).toEqual([{ uuid: 'a' }]);
        expect(logError).toHaveBeenCalledWith(failure);
    });
});
