import { describe, expect, it } from 'vitest';

function domainErrorPayload(fields) {
    return { type: 'DOMAIN_ERROR', message: 'Backend message.', ...fields };
}

function conflict(payload) {
    return { response: { status: 409, data: payload } };
}

export function describeDomainErrorMapper({ domain, mapDomainError, mapApiError, appCodesByCode, expectedMessages, genericMessage }) {
    const [firstCode, secondCode] = Object.keys(appCodesByCode);

    describe(`${domain} domain error mapper`, () => {
        it('ignores a response without a payload', () => {
            expect(mapDomainError(undefined)).toBeNull();
        });

        it('ignores an error of another domain', () => {
            expect(mapDomainError(domainErrorPayload({ domain: 'another_domain', code: firstCode }))).toBeNull();
        });

        it.each(Object.entries(appCodesByCode))('translates %s by its code and by its app code %i', (code, appCode) => {
            const byCode = mapDomainError(domainErrorPayload({ domain, code }));
            const byAppCode = mapDomainError(domainErrorPayload({ domain, app_code: appCode }));

            expect(byCode).toEqual([expectedMessages[code]]);
            expect(byAppCode).toEqual(byCode);
        });

        it('prefers the code over the app code', () => {
            const payload = domainErrorPayload({ domain, code: firstCode, app_code: appCodesByCode[secondCode] });

            expect(mapDomainError(payload)).toEqual([expectedMessages[firstCode]]);
        });

        it('falls back to the app code when the code is unknown', () => {
            const payload = domainErrorPayload({ domain, code: 'UNKNOWN_CODE', app_code: appCodesByCode[secondCode] });

            expect(mapDomainError(payload)).toEqual([expectedMessages[secondCode]]);
        });

        it('only accepts an integer app code', () => {
            const payload = domainErrorPayload({ domain, app_code: String(appCodesByCode[firstCode]) });

            expect(mapDomainError(payload)).toEqual([genericMessage]);
        });

        it('uses a generic message for an unknown error of the domain', () => {
            expect(mapDomainError(domainErrorPayload({ domain, code: 'UNKNOWN_CODE', app_code: 1 }))).toEqual([genericMessage]);
        });

        describe('api error', () => {
            it('translates a conflict of the domain', () => {
                const error = conflict(domainErrorPayload({ domain, code: firstCode, app_code: appCodesByCode[firstCode] }));

                expect(mapApiError(error)).toEqual([expectedMessages[firstCode]]);
            });

            it('shows the backend message for a conflict of another domain', () => {
                const error = conflict(domainErrorPayload({ domain: 'another_domain', code: firstCode }));

                expect(mapApiError(error)).toEqual(['Backend message.']);
            });

            it('keeps the shared handling of the other statuses', () => {
                expect(mapApiError({ response: { status: 404, data: {} } })).toEqual(['Recurso nao encontrado.']);
            });
        });
    });
}
