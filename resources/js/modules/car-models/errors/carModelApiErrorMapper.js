import { mapApiError } from '@shared/errors/apiErrorMapper.js';

const CAR_MODEL_CODE_MESSAGES = {
    ALREADY_EXISTS: 'Já existe um modelo com esse nome para a marca.',
    NUMBER_OF_SETS: 'O número de assentos deve estar entre 2 e 7.',
    DOORS_NUMBER: 'O número de portas deve estar entre 2 e 5.',
    NOT_FOUND: 'Modelo não encontrado.',
    HAS_CARS: 'O modelo tem carros cadastrados e não pode ser excluído.',
};

const CAR_MODEL_APP_CODE_MESSAGES = {
    5001: CAR_MODEL_CODE_MESSAGES.ALREADY_EXISTS,
    5002: CAR_MODEL_CODE_MESSAGES.NUMBER_OF_SETS,
    5003: CAR_MODEL_CODE_MESSAGES.DOORS_NUMBER,
    5004: CAR_MODEL_CODE_MESSAGES.NOT_FOUND,
    5005: CAR_MODEL_CODE_MESSAGES.HAS_CARS,
};

export function mapCarModelDomainError(data) {
    if (!data || data.domain !== 'car_model') {
        return null;
    }

    if (data.code && CAR_MODEL_CODE_MESSAGES[data.code]) {
        return [CAR_MODEL_CODE_MESSAGES[data.code]];
    }

    if (Number.isInteger(data.app_code) && CAR_MODEL_APP_CODE_MESSAGES[data.app_code]) {
        return [CAR_MODEL_APP_CODE_MESSAGES[data.app_code]];
    }

    return ['Erro de regra de negocio do Modelo do carro.'];
}

export function mapCarModelApiError(error) {
    return mapApiError(error, {
        domainErrorMapper: mapCarModelDomainError,
    });
}
