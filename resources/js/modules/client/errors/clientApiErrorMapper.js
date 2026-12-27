import { createDomainErrorMapper } from '@shared/errors/createDomainErrorMapper.js';

export const { mapDomainError: mapClientDomainError, mapApiError: mapClientApiError } = createDomainErrorMapper({
    domain: 'client',
    errors: {
        INVALID_NAME: { appCode: 8001, message: 'O nome do cliente é obrigatório.' },
        NAME_TOO_LONG: { appCode: 8002, message: 'O nome deve ter no máximo 255 caracteres.' },
        INVALID_CPF: { appCode: 8003, message: 'CPF inválido.' },
        CPF_ALREADY_EXISTS: { appCode: 8004, message: 'Já existe um cliente com esse CPF.' },
        INVALID_EMAIL: { appCode: 8005, message: 'E-mail inválido.' },
        INVALID_PHONE: { appCode: 8006, message: 'O telefone deve ter 10 ou 11 dígitos.' },
        INVALID_DRIVER_LICENSE_NUMBER: { appCode: 8007, message: 'O número da CNH deve ter 11 dígitos.' },
        INVALID_DRIVER_LICENSE_EXPIRATION: { appCode: 8008, message: 'A validade da CNH é inválida.' },
        HAS_RENTALS: { appCode: 8009, message: 'O cliente tem locações e não pode ser excluído.' },
    },
    genericMessage: 'Erro de regra de negócio do cliente.',
});
