import httpClient from '@shared/services/httpClient.js';

export function createRental(payload) {
    return httpClient.post('/api/rentals', payload);
}

export function listRentals({page = 1, ...filters} = {}) {
    return httpClient.get('/api/rentals', {
        params: {
            page,
            ...filters,
        },
    });
}

export function getRentalDetailsByUuid(uuid) {
    return httpClient.get(`/api/rentals/${uuid}`);
}

export function putRental(uuid, payload) {
    return httpClient.put(`/api/rentals/${uuid}`, payload);
}

export function deleteRentalByUuid(uuid) {
    return httpClient.delete(`/api/rentals/${uuid}`);
}

export function pickUpRental(uuid) {
    return httpClient.post(`/api/rentals/${uuid}/pick-up`);
}

export function returnRental(uuid, finalKm) {
    return httpClient.post(`/api/rentals/${uuid}/return`, { final_km: finalKm });
}

export function cancelRental(uuid) {
    return httpClient.post(`/api/rentals/${uuid}/cancel`);
}
