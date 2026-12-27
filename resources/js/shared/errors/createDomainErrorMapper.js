import { mapApiError } from '@shared/errors/apiErrorMapper.js';

function messagesIndexedBy(errors, keyOf) {
    return new Map(Object.entries(errors).map(([code, error]) => [keyOf(code, error), error.message]));
}

export function createDomainErrorMapper({ domain, errors, genericMessage }) {
    const messagesByCode = messagesIndexedBy(errors, (code) => code);
    const messagesByAppCode = messagesIndexedBy(errors, (code, error) => error.appCode);

    function mapDomainError(data) {
        if (data?.domain !== domain) {
            return null;
        }

        if (messagesByCode.has(data.code)) {
            return [messagesByCode.get(data.code)];
        }

        if (messagesByAppCode.has(data.app_code)) {
            return [messagesByAppCode.get(data.app_code)];
        }

        return [genericMessage];
    }

    function mapDomainApiError(error) {
        return mapApiError(error, { domainErrorMapper: mapDomainError });
    }

    return { mapDomainError, mapApiError: mapDomainApiError };
}
