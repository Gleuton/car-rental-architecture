import { mapBrandApiError, mapBrandDomainError } from '@modules/brand/errors/brandApiErrorMapper.js';
import { describeDomainErrorMapper } from '../../../support/describeDomainErrorMapper.js';

describeDomainErrorMapper({
    domain: 'brand',
    mapDomainError: mapBrandDomainError,
    mapApiError: mapBrandApiError,
    appCodesByCode: {
        ALREADY_EXISTS: 4001,
        INVALID_NAME: 4002,
        NAME_TOO_SHORT: 4003,
        NAME_TOO_LONG: 4004,
        NOT_FOUND: 4005,
        HAS_MODELS: 4008,
    },
    expectedMessages: {
        ALREADY_EXISTS: 'Já existe uma marca com esse nome.',
        INVALID_NAME: 'O nome da marca e obrigatório.',
        NAME_TOO_SHORT: 'O nome da marca precisa ter pelo menos 3 caracteres.',
        NAME_TOO_LONG: 'O nome da marca deve ter no máximo 120 caracteres.',
        NOT_FOUND: 'Marca não encontrada.',
        HAS_MODELS: 'A marca tem modelos cadastrados e não pode ser excluída.',
    },
    genericMessage: 'Erro de regra de negocio da marca.',
});
