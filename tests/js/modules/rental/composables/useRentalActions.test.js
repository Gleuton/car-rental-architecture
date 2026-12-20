import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { cancelRental, deleteRentalByUuid, pickUpRental, returnRental } from '@modules/rental/services/rentalApi.js';
import { RENTAL_ACTION_MODAL_ID, RENTAL_ACTIONS, useRentalActions } from '@modules/rental/composables/useRentalActions.js';
import { openBootstrapModal } from '../../../support/bootstrapModal.js';
import { domainConflict, pendingRequest } from '../../../support/apiResponses.js';

vi.mock('@modules/rental/services/rentalApi.js', () => ({
    cancelRental: vi.fn(),
    deleteRentalByUuid: vi.fn(),
    pickUpRental: vi.fn(),
    returnRental: vi.fn(),
}));

const noPendingAction = { type: '', uuid: null, initialKm: null, finalKm: '' };
const activeRental = { uuid: 'rental-uuid', initialKm: 1500 };
const reservedRental = { uuid: 'rental-uuid', initialKm: null };

let onSuccess;

beforeEach(() => {
    onSuccess = vi.fn();
    [cancelRental, deleteRentalByUuid, pickUpRental, returnRental].forEach((lifecycleCall) => lifecycleCall.mockResolvedValue({}));
});

afterEach(() => {
    document.body.innerHTML = '';
});

describe('rental actions', () => {
    it('describes every action the confirmation modal can show', () => {
        expect(RENTAL_ACTION_MODAL_ID).toBe('rentalAction');
        Object.values(RENTAL_ACTIONS).forEach((action) => {
            expect(action).toEqual({
                title: expect.any(String),
                question: expect.any(String),
                confirmLabel: expect.any(String),
                buttonClass: expect.stringMatching(/^btn-/),
                run: expect.any(Function),
            });
        });
    });
});

describe('prepareAction', () => {
    it('suggests the pick up mileage as the final mileage of a return', () => {
        const { pendingAction, prepareAction } = useRentalActions();

        prepareAction('returnCar', activeRental);

        expect(pendingAction).toEqual({ type: 'returnCar', uuid: 'rental-uuid', initialKm: 1500, finalKm: 1500 });
    });

    it('leaves the final mileage blank for a rental not picked up yet', () => {
        const { pendingAction, prepareAction } = useRentalActions();

        prepareAction('cancel', reservedRental);

        expect(pendingAction).toEqual({ type: 'cancel', uuid: 'rental-uuid', initialKm: null, finalKm: '' });
    });

    it('forgets the alerts of the previous action', async () => {
        pickUpRental.mockRejectedValue(domainConflict('rental', 'CAR_UNAVAILABLE'));
        const { alertsAction, confirmAction, prepareAction } = useRentalActions();
        prepareAction('pickUp', reservedRental);
        await confirmAction();

        prepareAction('cancel', reservedRental);

        expect(alertsAction.value).toEqual([]);
    });
});

describe('confirmAction', () => {
    it.each([
        ['pickUp', pickUpRental],
        ['cancel', cancelRental],
        ['remove', deleteRentalByUuid],
    ])('runs %s for the prepared rental', async (type, expectedCall) => {
        const { confirmAction, prepareAction } = useRentalActions();
        prepareAction(type, reservedRental);

        await confirmAction();

        expect(expectedCall).toHaveBeenCalledExactlyOnceWith('rental-uuid');
    });

    it('returns the car with the typed final mileage as a number', async () => {
        const { confirmAction, pendingAction, prepareAction } = useRentalActions();
        prepareAction('returnCar', activeRental);
        pendingAction.finalKm = '1820';

        await confirmAction();

        expect(returnRental).toHaveBeenCalledExactlyOnceWith('rental-uuid', 1820);
    });

    it('flags the action as running while the api answers', () => {
        pickUpRental.mockReturnValue(pendingRequest());
        const { confirmAction, isRunningAction, prepareAction } = useRentalActions();
        prepareAction('pickUp', reservedRental);

        confirmAction();

        expect(isRunningAction.value).toBe(true);
    });

    it('closes the modal, forgets the action and notifies the page after running it', async () => {
        const modal = openBootstrapModal('rentalAction');
        const { confirmAction, isRunningAction, pendingAction, prepareAction } = useRentalActions({ onSuccess });
        prepareAction('pickUp', reservedRental);

        await confirmAction();

        expect(modal.hide).toHaveBeenCalledOnce();
        expect(pendingAction).toEqual(noPendingAction);
        expect(isRunningAction.value).toBe(false);
        expect(onSuccess).toHaveBeenCalledOnce();
    });

    it('runs without a modal on the page and without a success callback', async () => {
        const { alertsAction, confirmAction, prepareAction } = useRentalActions();
        prepareAction('cancel', reservedRental);

        await confirmAction();

        expect(alertsAction.value).toEqual([]);
    });

    it('keeps the modal open with the translated error when the action fails', async () => {
        const modal = openBootstrapModal('rentalAction');
        returnRental.mockRejectedValue(domainConflict('rental', 'FINAL_KM_LESS_THAN_INITIAL'));
        const { alertsAction, confirmAction, isRunningAction, pendingAction, prepareAction } = useRentalActions({ onSuccess });
        prepareAction('returnCar', activeRental);
        pendingAction.finalKm = '1000';

        await confirmAction();

        expect(alertsAction.value).toEqual(['O km final não pode ser menor que o km da retirada.']);
        expect(pendingAction).toEqual({ type: 'returnCar', uuid: 'rental-uuid', initialKm: 1500, finalKm: '1000' });
        expect(isRunningAction.value).toBe(false);
        expect(modal.hide).not.toHaveBeenCalled();
        expect(onSuccess).not.toHaveBeenCalled();
    });

    it('hides the alerts of a failed attempt while the next one is in progress', async () => {
        cancelRental.mockRejectedValueOnce(domainConflict('rental', 'CANNOT_CANCEL')).mockReturnValueOnce(pendingRequest());
        const { alertsAction, confirmAction, prepareAction } = useRentalActions();
        prepareAction('cancel', reservedRental);
        await confirmAction();

        confirmAction();

        expect(alertsAction.value).toEqual([]);
    });
});

describe('resetAction', () => {
    it('forgets the action and its alerts', async () => {
        deleteRentalByUuid.mockRejectedValue(domainConflict('rental', 'CANNOT_DELETE_ACTIVE'));
        const { alertsAction, confirmAction, pendingAction, prepareAction, resetAction } = useRentalActions();
        prepareAction('remove', activeRental);
        await confirmAction();

        resetAction();

        expect(pendingAction).toEqual(noPendingAction);
        expect(alertsAction.value).toEqual([]);
    });
});
