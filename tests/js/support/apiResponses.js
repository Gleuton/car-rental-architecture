export function detailsResponse(entity) {
    return { data: { data: entity } };
}

export function domainConflict(domain, code) {
    return { response: { status: 409, data: { type: 'DOMAIN_ERROR', domain, code, message: 'Backend message.' } } };
}

export function pendingRequest() {
    return new Promise(() => {});
}
