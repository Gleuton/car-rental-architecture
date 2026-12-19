import { beforeEach, describe, expect, it, vi } from 'vitest';
import { getModelCarDetailsByUuid } from '@modules/car-models/services/carModelApi.js';
import { useCarModelDetails } from '@modules/car-models/composables/useCarModelDetails.js';
import { detailsResponse } from '../../../support/apiResponses.js';

vi.mock('@modules/car-models/services/carModelApi.js', () => ({ getModelCarDetailsByUuid: vi.fn() }));

const emptyDetails = {
    uuid: null,
    brandUuid: null,
    brandName: '',
    name: '',
    image: null,
    img_url: '',
    doorsNumber: null,
    seatsNumber: null,
    airbags: null,
    abs: null,
};

const uno = {
    uuid: 'model-uuid',
    brandUuid: 'brand-uuid',
    brandName: 'Fiat',
    name: 'Uno',
    image: 'models/uno.png',
    doorsNumber: 4,
    seatsNumber: 5,
    airbags: true,
    abs: false,
};

let logError;

beforeEach(() => {
    logError = vi.spyOn(console, 'error').mockImplementation(() => {});
    getModelCarDetailsByUuid.mockResolvedValue(detailsResponse(uno));
});

describe('useCarModelDetails', () => {
    it('loads the car model with the public url of its picture', async () => {
        const { detailsModel, getDetailsInfo } = useCarModelDetails();

        await getDetailsInfo('model-uuid');

        expect(getModelCarDetailsByUuid).toHaveBeenCalledWith('model-uuid');
        expect(detailsModel).toEqual({ ...uno, img_url: '/storage/models/uno.png' });
    });

    it('does not show the previous car model when the next one fails to load', async () => {
        const failure = new Error('Network Error');
        const { detailsModel, getDetailsInfo } = useCarModelDetails();
        await getDetailsInfo('model-uuid');
        getModelCarDetailsByUuid.mockRejectedValue(failure);

        await getDetailsInfo('another-uuid');

        expect(detailsModel).toEqual(emptyDetails);
        expect(logError).toHaveBeenCalledWith(failure);
    });

    it('clears the details on reset', async () => {
        const { detailsModel, getDetailsInfo, resetDetailsInfo } = useCarModelDetails();
        await getDetailsInfo('model-uuid');

        resetDetailsInfo();

        expect(detailsModel).toEqual(emptyDetails);
    });
});
