import { mapApiError } from '@shared/errors/apiErrorMapper.js';

const RENTAL_CODE_MESSAGES = {
    INVALID_DATE_FORMAT: 'Data em formato inválido.',
    INVALID_DATE_INTERVAL: 'A data de início deve ser anterior ou igual à de término.',
    INVALID_INITIAL_KM: 'O km inicial deve ser zero ou positivo.',
    INVALID_FINAL_KM: 'O km final deve ser zero ou positivo.',
    FINAL_KM_LESS_THAN_INITIAL: 'O km final não pode ser menor que o km da retirada.',
    CAR_NOT_FOUND: 'Carro não encontrado.',
    CLIENT_NOT_FOUND: 'Cliente não encontrado.',
    CAR_UNAVAILABLE: 'O carro não está no pátio para a retirada.',
    CAR_ALREADY_RENTED_IN_PERIOD: 'O carro já está reservado ou em preparação nesse período (mínimo de 2h entre locações).',
    CANNOT_PICK_UP: 'Só é possível retirar uma locação reservada.',
    CANNOT_RETURN: 'Só é possível devolver uma locação em andamento.',
    CANNOT_CANCEL: 'Só é possível cancelar uma locação reservada.',
    CANNOT_EDIT: 'Só é possível editar uma locação reservada.',
    CANNOT_DELETE_ACTIVE: 'Uma locação em andamento não pode ser excluída.',
    DRIVER_LICENSE_EXPIRED: 'A CNH do cliente está vencida.',
};

const RENTAL_APP_CODE_MESSAGES = {
    7001: RENTAL_CODE_MESSAGES.INVALID_DATE_FORMAT,
    7002: RENTAL_CODE_MESSAGES.INVALID_DATE_INTERVAL,
    7004: RENTAL_CODE_MESSAGES.INVALID_INITIAL_KM,
    7005: RENTAL_CODE_MESSAGES.INVALID_FINAL_KM,
    7006: RENTAL_CODE_MESSAGES.FINAL_KM_LESS_THAN_INITIAL,
    7007: RENTAL_CODE_MESSAGES.CAR_NOT_FOUND,
    7008: RENTAL_CODE_MESSAGES.CLIENT_NOT_FOUND,
    7009: RENTAL_CODE_MESSAGES.CAR_UNAVAILABLE,
    7010: RENTAL_CODE_MESSAGES.CAR_ALREADY_RENTED_IN_PERIOD,
    7011: RENTAL_CODE_MESSAGES.CANNOT_PICK_UP,
    7012: RENTAL_CODE_MESSAGES.CANNOT_RETURN,
    7013: RENTAL_CODE_MESSAGES.CANNOT_CANCEL,
    7014: RENTAL_CODE_MESSAGES.CANNOT_EDIT,
    7015: RENTAL_CODE_MESSAGES.CANNOT_DELETE_ACTIVE,
    7016: RENTAL_CODE_MESSAGES.DRIVER_LICENSE_EXPIRED,
};

export function mapRentalDomainError(data) {
    if (!data || data.domain !== 'rental') {
        return null;
    }

    if (data.code && RENTAL_CODE_MESSAGES[data.code]) {
        return [RENTAL_CODE_MESSAGES[data.code]];
    }

    if (Number.isInteger(data.app_code) && RENTAL_APP_CODE_MESSAGES[data.app_code]) {
        return [RENTAL_APP_CODE_MESSAGES[data.app_code]];
    }

    return ['Erro de regra de negócio da locação.'];
}

export function mapRentalApiError(error) {
    return mapApiError(error, {
        domainErrorMapper: mapRentalDomainError,
    });
}
