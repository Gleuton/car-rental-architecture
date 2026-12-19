import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { Modal } from 'bootstrap';
import { useEntityDelete } from '@shared/composables/useEntityDelete.js';

function detailsResponse(entity) {
    return { data: { data: entity } };
}

function domainConflict(message) {
    return { response: { status: 409, data: { type: 'DOMAIN_ERROR', message } } };
}

function openModal() {
    const modalElement = document.createElement('div');
    modalElement.className = 'modal show';
    document.body.append(modalElement);
    const modal = new Modal(modalElement);
    vi.spyOn(modal, 'hide').mockImplementation(() => {});

    return modal;
}

let fetchDetails;
let deleteEntity;
let onSuccess;

beforeEach(() => {
    fetchDetails = vi.fn(() => Promise.resolve(detailsResponse({ uuid: 'brand-uuid', name: 'Fiat' })));
    deleteEntity = vi.fn(() => Promise.resolve());
    onSuccess = vi.fn();
});

afterEach(() => {
    document.body.innerHTML = '';
});

describe('getDeleteInfo', () => {
    it('loads the uuid and the name of the entity to confirm the deletion', async () => {
        const { deleteInfo, getDeleteInfo } = useEntityDelete({ fetchDetailsFn: fetchDetails });

        await getDeleteInfo('brand-uuid');

        expect(fetchDetails).toHaveBeenCalledWith('brand-uuid');
        expect(deleteInfo).toEqual({ uuid: 'brand-uuid', name: 'Fiat' });
    });

    it('describes the entity with a custom name', async () => {
        fetchDetails.mockResolvedValue(detailsResponse({ uuid: 'car-uuid', license_plate: 'ABC1D23' }));
        const { deleteInfo, getDeleteInfo } = useEntityDelete({
            fetchDetailsFn: fetchDetails,
            nameOf: (car) => car.license_plate,
        });

        await getDeleteInfo('car-uuid');

        expect(deleteInfo.name).toBe('ABC1D23');
    });

    it('forgets the alerts of a previous attempt', async () => {
        deleteEntity.mockRejectedValue(domainConflict('A marca tem modelos.'));
        const { alertsDelete, deleteSubmit, getDeleteInfo } = useEntityDelete({
            fetchDetailsFn: fetchDetails,
            deleteFn: deleteEntity,
        });
        await deleteSubmit('brand-uuid');

        await getDeleteInfo('brand-uuid');

        expect(alertsDelete.value).toEqual([]);
    });

    it('leaves the confirmation empty and logs the error when the details fail to load', async () => {
        const failure = new Error('Network Error');
        const logError = vi.spyOn(console, 'error').mockImplementation(() => {});
        fetchDetails.mockRejectedValue(failure);
        const { deleteInfo, getDeleteInfo } = useEntityDelete({ fetchDetailsFn: fetchDetails });

        await getDeleteInfo('brand-uuid');

        expect(deleteInfo).toEqual({ uuid: null, name: '' });
        expect(logError).toHaveBeenCalledWith(failure);
    });
});

describe('deleteSubmit', () => {
    it('deletes the entity, notifies the page, closes the modal and clears the confirmation', async () => {
        const modal = openModal();
        const { deleteInfo, deleteSubmit, getDeleteInfo } = useEntityDelete({
            fetchDetailsFn: fetchDetails,
            deleteFn: deleteEntity,
            onSuccess,
        });
        await getDeleteInfo('brand-uuid');

        await deleteSubmit('brand-uuid');

        expect(deleteEntity).toHaveBeenCalledWith('brand-uuid');
        expect(onSuccess).toHaveBeenCalledOnce();
        expect(modal.hide).toHaveBeenCalledOnce();
        expect(deleteInfo).toEqual({ uuid: null, name: '' });
    });

    it('deletes without a success callback and without an open modal', async () => {
        const { alertsDelete, deleteSubmit } = useEntityDelete({ deleteFn: deleteEntity });

        await deleteSubmit('brand-uuid');

        expect(alertsDelete.value).toEqual([]);
    });

    it('shows the api error and keeps the confirmation open when the deletion fails', async () => {
        const modal = openModal();
        deleteEntity.mockRejectedValue(domainConflict('A marca tem modelos.'));
        const { alertsDelete, deleteInfo, deleteSubmit, getDeleteInfo } = useEntityDelete({
            fetchDetailsFn: fetchDetails,
            deleteFn: deleteEntity,
            onSuccess,
        });
        await getDeleteInfo('brand-uuid');

        await deleteSubmit('brand-uuid');

        expect(alertsDelete.value).toEqual(['A marca tem modelos.']);
        expect(deleteInfo).toEqual({ uuid: 'brand-uuid', name: 'Fiat' });
        expect(onSuccess).not.toHaveBeenCalled();
        expect(modal.hide).not.toHaveBeenCalled();
    });

    it('translates the failure with the module error mapper', async () => {
        const failure = domainConflict('Has rentals.');
        const mapError = vi.fn(() => ['O carro tem locações.']);
        deleteEntity.mockRejectedValue(failure);
        const { alertsDelete, deleteSubmit } = useEntityDelete({ deleteFn: deleteEntity, mapError });

        await deleteSubmit('car-uuid');

        expect(mapError).toHaveBeenCalledWith(failure);
        expect(alertsDelete.value).toEqual(['O carro tem locações.']);
    });

    it('hides the alerts of a failed attempt while the next one is in progress', async () => {
        deleteEntity
            .mockRejectedValueOnce(domainConflict('Tente novamente.'))
            .mockReturnValueOnce(new Promise(() => {}));
        const { alertsDelete, deleteSubmit } = useEntityDelete({ deleteFn: deleteEntity });
        await deleteSubmit('brand-uuid');

        deleteSubmit('brand-uuid');

        expect(alertsDelete.value).toEqual([]);
    });
});

describe('resetDeleteInfo', () => {
    it('clears the confirmation and its alerts', async () => {
        deleteEntity.mockRejectedValue(domainConflict('A marca tem modelos.'));
        const { alertsDelete, deleteInfo, deleteSubmit, getDeleteInfo, resetDeleteInfo } = useEntityDelete({
            fetchDetailsFn: fetchDetails,
            deleteFn: deleteEntity,
        });
        await getDeleteInfo('brand-uuid');
        await deleteSubmit('brand-uuid');

        resetDeleteInfo();

        expect(deleteInfo).toEqual({ uuid: null, name: '' });
        expect(alertsDelete.value).toEqual([]);
    });
});
