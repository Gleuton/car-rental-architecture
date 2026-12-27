import { createDomainErrorMapper } from '@shared/errors/createDomainErrorMapper.js';

export const { mapDomainError: mapBrandDomainError, mapApiError: mapBrandApiError } = createDomainErrorMapper({
    domain: 'brand',
    errors: {
        ALREADY_EXISTS: { appCode: 4001, message: 'Já existe uma marca com esse nome.' },
        INVALID_NAME: { appCode: 4002, message: 'O nome da marca e obrigatório.' },
        NAME_TOO_SHORT: { appCode: 4003, message: 'O nome da marca precisa ter pelo menos 3 caracteres.' },
        NAME_TOO_LONG: { appCode: 4004, message: 'O nome da marca deve ter no máximo 120 caracteres.' },
        NOT_FOUND: { appCode: 4005, message: 'Marca não encontrada.' },
        HAS_MODELS: { appCode: 4008, message: 'A marca tem modelos cadastrados e não pode ser excluída.' },
    },
    genericMessage: 'Erro de regra de negocio da marca.',
});
