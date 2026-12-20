import { beforeEach, describe, expect, it, vi } from 'vitest';
import { getCarDetailsByUuid } from '@modules/car/services/carApi.js';
import { useCarDetails } from '@modules/car/composables/useCarDetails.js';
import { detailsResponse } from '../../../support/apiResponses.js';

vi.mock('@modules/car/services/carApi.js', () => ({ getCarDetailsByUuid: vi.fn() }));

const emptyDetails = { uuid: null, brandName: '', carModelName: '', licensePlate: '', color: '', isAvailable: null, km: null };
const silverUno = {
    uuid: 'car-uuid',
    brandName: 'Fiat',
    carModelName: 'Uno',
    licensePlate: 'ABC1D23',
    color: 'Prata',
    isAvailable: false,
    km: 1500,
};

let logError;

beforeEach(() => {
    logError = vi.spyOn(console, 'error').mockImplementation(() => {});
    getCarDetailsByUuid.mockResolvedValue(detailsResponse(silverUno));
});

describe('useCarDetails', () => {
    it('loads every detail of the car', async () => {
        const { detailsCar, getDetailsInfo } = useCarDetails();

        await getDetailsInfo('car-uuid');

        expect(getCarDetailsByUuid).toHaveBeenCalledWith('car-uuid');
        expect(detailsCar).toEqual(silverUno);
    });

    it('does not show the previous car when the next one fails to load', async () => {
        const failure = new Error('Network Error');
        const { detailsCar, getDetailsInfo } = useCarDetails();
        await getDetailsInfo('car-uuid');
        getCarDetailsByUuid.mockRejectedValue(failure);

        await getDetailsInfo('another-uuid');

        expect(detailsCar).toEqual(emptyDetails);
        expect(logError).toHaveBeenCalledWith(failure);
    });

    it('clears the details on reset', async () => {
        const { detailsCar, getDetailsInfo, resetDetailsInfo } = useCarDetails();
        await getDetailsInfo('car-uuid');

        resetDetailsInfo();

        expect(detailsCar).toEqual(emptyDetails);
    });
});
