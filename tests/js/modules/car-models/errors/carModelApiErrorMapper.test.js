import { mapCarModelApiError, mapCarModelDomainError } from '@modules/car-models/errors/carModelApiErrorMapper.js';
import { describeDomainErrorMapper } from '../../../support/describeDomainErrorMapper.js';

describeDomainErrorMapper({
    domain: 'car_model',
    mapDomainError: mapCarModelDomainError,
    mapApiError: mapCarModelApiError,
    appCodesByCode: {
        ALREADY_EXISTS: 5001,
        NUMBER_OF_SETS: 5002,
        DOORS_NUMBER: 5003,
        NOT_FOUND: 5004,
        HAS_CARS: 5005,
    },
    expectedMessages: {
        ALREADY_EXISTS: 'Já existe um modelo com esse nome para a marca.',
        NUMBER_OF_SETS: 'O número de assentos deve estar entre 2 e 7.',
        DOORS_NUMBER: 'O número de portas deve estar entre 2 e 5.',
        NOT_FOUND: 'Modelo não encontrado.',
        HAS_CARS: 'O modelo tem carros cadastrados e não pode ser excluído.',
    },
    genericMessage: 'Erro de regra de negocio do Modelo do carro.',
});
