import { mapCarApiError, mapCarDomainError } from '@modules/car/errors/carApiErrorMapper.js';
import { describeDomainErrorMapper } from '../../../support/describeDomainErrorMapper.js';

describeDomainErrorMapper({
    domain: 'car',
    mapDomainError: mapCarDomainError,
    mapApiError: mapCarApiError,
    appCodesByCode: {
        INVALID_LICENSE_PLATE: 6001,
        LICENSE_PLATE_TOO_SHORT: 6002,
        LICENSE_PLATE_TOO_LONG: 6003,
        INVALID_COLOR: 6004,
        COLOR_TOO_SHORT: 6005,
        COLOR_TOO_LONG: 6006,
        INVALID_KM: 6007,
        NOT_FOUND: 6008,
        ALREADY_EXISTS: 6009,
        MODEL_NOT_FOUND: 6010,
        KM_CANNOT_DECREASE: 6011,
        HAS_RENTALS: 6012,
    },
    expectedMessages: {
        INVALID_LICENSE_PLATE: 'A placa do carro e obrigatória.',
        LICENSE_PLATE_TOO_SHORT: 'A placa deve ter pelo menos 7 caracteres.',
        LICENSE_PLATE_TOO_LONG: 'A placa deve ter no máximo 10 caracteres.',
        INVALID_COLOR: 'A cor do carro e obrigatória.',
        COLOR_TOO_SHORT: 'A cor deve ter pelo menos 3 caracteres.',
        COLOR_TOO_LONG: 'A cor deve ter no máximo 50 caracteres.',
        INVALID_KM: 'A quilometragem deve ser zero ou positiva.',
        NOT_FOUND: 'Carro não encontrado.',
        ALREADY_EXISTS: 'Já existe um carro com essa placa.',
        MODEL_NOT_FOUND: 'Modelo do carro não encontrado.',
        KM_CANNOT_DECREASE: 'A quilometragem do carro não pode diminuir.',
        HAS_RENTALS: 'O carro tem locações e não pode ser excluído.',
    },
    genericMessage: 'Erro de regra de negocio do carro.',
});
