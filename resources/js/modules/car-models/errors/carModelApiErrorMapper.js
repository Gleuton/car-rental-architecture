import { createDomainErrorMapper } from '@shared/errors/createDomainErrorMapper.js';

export const { mapDomainError: mapCarModelDomainError, mapApiError: mapCarModelApiError } = createDomainErrorMapper({
    domain: 'car_model',
    errors: {
        ALREADY_EXISTS: { appCode: 5001, message: 'Já existe um modelo com esse nome para a marca.' },
        NUMBER_OF_SETS: { appCode: 5002, message: 'O número de assentos deve estar entre 2 e 7.' },
        DOORS_NUMBER: { appCode: 5003, message: 'O número de portas deve estar entre 2 e 5.' },
        NOT_FOUND: { appCode: 5004, message: 'Modelo não encontrado.' },
        HAS_CARS: { appCode: 5005, message: 'O modelo tem carros cadastrados e não pode ser excluído.' },
    },
    genericMessage: 'Erro de regra de negocio do Modelo do carro.',
});
