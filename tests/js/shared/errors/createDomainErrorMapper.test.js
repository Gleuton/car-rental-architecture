import { describe, expect, it } from 'vitest';
import { createDomainErrorMapper } from '@shared/errors/createDomainErrorMapper.js';
import { describeDomainErrorMapper } from '../../support/describeDomainErrorMapper.js';

const sampleMapper = createDomainErrorMapper({
    domain: 'sample',
    errors: {
        FIRST_RULE: { appCode: 9001, message: 'First rule broken.' },
        SECOND_RULE: { appCode: 9002, message: 'Second rule broken.' },
    },
    genericMessage: 'Sample business rule error.',
});

describeDomainErrorMapper({
    domain: 'sample',
    mapDomainError: sampleMapper.mapDomainError,
    mapApiError: sampleMapper.mapApiError,
    appCodesByCode: {
        FIRST_RULE: 9001,
        SECOND_RULE: 9002,
    },
    expectedMessages: {
        FIRST_RULE: 'First rule broken.',
        SECOND_RULE: 'Second rule broken.',
    },
    genericMessage: 'Sample business rule error.',
});

describe('createDomainErrorMapper', () => {
    it('does not treat object prototype names as known codes', () => {
        const payload = { type: 'DOMAIN_ERROR', domain: 'sample', code: 'toString' };

        expect(sampleMapper.mapDomainError(payload)).toEqual(['Sample business rule error.']);
    });
});
