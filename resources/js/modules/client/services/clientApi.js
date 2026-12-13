import httpClient from '@shared/services/httpClient.js';

export function createClient(payload) {
    return httpClient.post('/api/clients', payload);
}

export function listClients({page = 1, search = '', perPage} = {}) {
    return httpClient.get('/api/clients', {
        params: {
            page,
            search,
            per_page: perPage,
        },
    });
}

export function getClientDetailsByUuid(uuid) {
    return httpClient.get(`/api/clients/${uuid}`);
}

export function deleteClientByUuid(uuid) {
    return httpClient.delete(`/api/clients/${uuid}`);
}

export function putClient(uuid, payload) {
    return httpClient.put(`/api/clients/${uuid}`, payload);
}
