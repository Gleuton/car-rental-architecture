import { beforeEach, describe, expect, it, vi } from 'vitest';
import { getBrandDetailsByUuid } from '@modules/brand/services/brandApi.js';
import { useBrandDetails } from '@modules/brand/composables/useBrandDetails.js';
import { detailsResponse } from '../../../support/apiResponses.js';

vi.mock('@modules/brand/services/brandApi.js', () => ({ getBrandDetailsByUuid: vi.fn() }));

const emptyDetails = { uuid: null, name: '', image: null, img_url: '' };
const fiatDetails = { uuid: 'brand-uuid', name: 'Fiat', image: 'brands/fiat.png', img_url: '/storage/brands/fiat.png' };

let logError;

beforeEach(() => {
    logError = vi.spyOn(console, 'error').mockImplementation(() => {});
    getBrandDetailsByUuid.mockResolvedValue(detailsResponse({ uuid: 'brand-uuid', name: 'Fiat', image: 'brands/fiat.png' }));
});

describe('useBrandDetails', () => {
    it('loads the brand with the public url of its logo', async () => {
        const { detailsBrand, getDetailsInfo } = useBrandDetails();

        await getDetailsInfo('brand-uuid');

        expect(getBrandDetailsByUuid).toHaveBeenCalledWith('brand-uuid');
        expect(detailsBrand).toEqual(fiatDetails);
    });

    it('does not show the previous brand when the next one fails to load', async () => {
        const failure = new Error('Network Error');
        const { detailsBrand, getDetailsInfo } = useBrandDetails();
        await getDetailsInfo('brand-uuid');
        getBrandDetailsByUuid.mockRejectedValue(failure);

        await getDetailsInfo('another-uuid');

        expect(detailsBrand).toEqual(emptyDetails);
        expect(logError).toHaveBeenCalledWith(failure);
    });

    it('clears the details on reset', async () => {
        const { detailsBrand, getDetailsInfo, resetDetailsInfo } = useBrandDetails();
        await getDetailsInfo('brand-uuid');

        resetDetailsInfo();

        expect(detailsBrand).toEqual(emptyDetails);
    });
});
