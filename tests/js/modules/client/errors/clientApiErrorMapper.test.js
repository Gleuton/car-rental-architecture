import { mapClientApiError, mapClientDomainError } from '@modules/client/errors/clientApiErrorMapper.js';
import { describeDomainErrorMapper } from '../../../support/describeDomainErrorMapper.js';

describeDomainErrorMapper({
    domain: 'client',
    mapDomainError: mapClientDomainError,
    mapApiError: mapClientApiError,
    appCodesByCode: {
        INVALID_NAME: 8001,
        NAME_TOO_LONG: 8002,
        INVALID_CPF: 8003,
        CPF_ALREADY_EXISTS: 8004,
        INVALID_EMAIL: 8005,
        INVALID_PHONE: 8006,
        INVALID_DRIVER_LICENSE_NUMBER: 8007,
        INVALID_DRIVER_LICENSE_EXPIRATION: 8008,
        HAS_RENTALS: 8009,
    },
    expectedMessages: {
        INVALID_NAME: 'O nome do cliente é obrigatório.',
        NAME_TOO_LONG: 'O nome deve ter no máximo 255 caracteres.',
        INVALID_CPF: 'CPF inválido.',
        CPF_ALREADY_EXISTS: 'Já existe um cliente com esse CPF.',
        INVALID_EMAIL: 'E-mail inválido.',
        INVALID_PHONE: 'O telefone deve ter 10 ou 11 dígitos.',
        INVALID_DRIVER_LICENSE_NUMBER: 'O número da CNH deve ter 11 dígitos.',
        INVALID_DRIVER_LICENSE_EXPIRATION: 'A validade da CNH é inválida.',
        HAS_RENTALS: 'O cliente tem locações e não pode ser excluído.',
    },
    genericMessage: 'Erro de regra de negócio do cliente.',
});
