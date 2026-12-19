import { beforeEach, describe, expect, it, vi } from 'vitest';
import { getRentalDetailsByUuid } from '@modules/rental/services/rentalApi.js';
import { useRentalDetails } from '@modules/rental/composables/useRentalDetails.js';
import { detailsResponse } from '../../../support/apiResponses.js';

vi.mock('@modules/rental/services/rentalApi.js', () => ({ getRentalDetailsByUuid: vi.fn() }));

const returnedRental = { uuid: 'rental-uuid', status: 'returned', initialKm: 1500, finalKm: 1820 };

let logError;

beforeEach(() => {
    logError = vi.spyOn(console, 'error').mockImplementation(() => {});
    getRentalDetailsByUuid.mockResolvedValue(detailsResponse(returnedRental));
});

describe('useRentalDetails', () => {
    it('starts without a rental', () => {
        expect(useRentalDetails().detailsRental.value).toBeNull();
    });

    it('loads the rental as the api returns it', async () => {
        const { detailsRental, getDetailsInfo } = useRentalDetails();

        await getDetailsInfo('rental-uuid');

        expect(getRentalDetailsByUuid).toHaveBeenCalledWith('rental-uuid');
        expect(detailsRental.value).toEqual(returnedRental);
    });

    it('does not show the previous rental when the next one fails to load', async () => {
        const failure = new Error('Network Error');
        const { detailsRental, getDetailsInfo } = useRentalDetails();
        await getDetailsInfo('rental-uuid');
        getRentalDetailsByUuid.mockRejectedValue(failure);

        await getDetailsInfo('another-uuid');

        expect(detailsRental.value).toBeNull();
        expect(logError).toHaveBeenCalledWith(failure);
    });

    it('clears the rental on reset', async () => {
        const { detailsRental, getDetailsInfo, resetDetailsInfo } = useRentalDetails();
        await getDetailsInfo('rental-uuid');

        resetDetailsInfo();

        expect(detailsRental.value).toBeNull();
    });
});
