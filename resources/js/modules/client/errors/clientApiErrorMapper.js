import { mapApiError } from '@shared/errors/apiErrorMapper.js';

const CLIENT_CODE_MESSAGES = {
    INVALID_NAME: 'O nome do cliente é obrigatório.',
    NAME_TOO_LONG: 'O nome deve ter no máximo 255 caracteres.',
    INVALID_CPF: 'CPF inválido.',
    CPF_ALREADY_EXISTS: 'Já existe um cliente com esse CPF.',
    INVALID_EMAIL: 'E-mail inválido.',
    INVALID_PHONE: 'O telefone deve ter 10 ou 11 dígitos.',
    INVALID_DRIVER_LICENSE_NUMBER: 'O número da CNH deve ter 11 dígitos.',
    INVALID_DRIVER_LICENSE_EXPIRATION: 'A validade da CNH é inválida.',
    HAS_RENTALS: 'O cliente tem locações e não pode ser excluído.',
};

const CLIENT_APP_CODE_MESSAGES = {
    8001: CLIENT_CODE_MESSAGES.INVALID_NAME,
    8002: CLIENT_CODE_MESSAGES.NAME_TOO_LONG,
    8003: CLIENT_CODE_MESSAGES.INVALID_CPF,
    8004: CLIENT_CODE_MESSAGES.CPF_ALREADY_EXISTS,
    8005: CLIENT_CODE_MESSAGES.INVALID_EMAIL,
    8006: CLIENT_CODE_MESSAGES.INVALID_PHONE,
    8007: CLIENT_CODE_MESSAGES.INVALID_DRIVER_LICENSE_NUMBER,
    8008: CLIENT_CODE_MESSAGES.INVALID_DRIVER_LICENSE_EXPIRATION,
    8009: CLIENT_CODE_MESSAGES.HAS_RENTALS,
};

export function mapClientDomainError(data) {
    if (!data || data.domain !== 'client') {
        return null;
    }

    if (data.code && CLIENT_CODE_MESSAGES[data.code]) {
        return [CLIENT_CODE_MESSAGES[data.code]];
    }

    if (Number.isInteger(data.app_code) && CLIENT_APP_CODE_MESSAGES[data.app_code]) {
        return [CLIENT_APP_CODE_MESSAGES[data.app_code]];
    }

    return ['Erro de regra de negócio do cliente.'];
}

export function mapClientApiError(error) {
    return mapApiError(error, {
        domainErrorMapper: mapClientDomainError,
    });
}
