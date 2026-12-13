import { reactive } from 'vue';
import { useEntityList } from '@shared/composables/useEntityList.js';
import { listRentals } from '@modules/rental/services/rentalApi.js';

function emptyFilters() {
    return {
        client_uuid: '',
        car_uuid: '',
        status: '',
        start_date_from: '',
        start_date_to: '',
    };
}

function toApiFilters(filters) {
    const apiFilters = {
        client_uuid: filters.client_uuid,
        car_uuid: filters.car_uuid,
        status: filters.status,
        start_date_from: filters.start_date_from && `${filters.start_date_from} 00:00:00`,
        start_date_to: filters.start_date_to && `${filters.start_date_to} 23:59:59`,
    };

    return Object.fromEntries(Object.entries(apiFilters).filter(([, value]) => value));
}

export function useRentalList() {
    const rentalFilters = reactive(emptyFilters());

    const { items: rentalList, pagination: paginationRental, loadList } = useEntityList(
        ({ page }) => listRentals({ page, ...toApiFilters(rentalFilters) }),
    );

    function loadRentalList(page = 1) {
        return loadList(page);
    }

    function clearRentalFilters() {
        Object.assign(rentalFilters, emptyFilters());
        return loadRentalList();
    }

    return { rentalList, paginationRental, rentalFilters, loadRentalList, clearRentalFilters };
}
