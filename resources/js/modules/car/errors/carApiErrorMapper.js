import { createDomainErrorMapper } from '@shared/errors/createDomainErrorMapper.js';

export const { mapDomainError: mapCarDomainError, mapApiError: mapCarApiError } = createDomainErrorMapper({
    domain: 'car',
    errors: {
        INVALID_LICENSE_PLATE: { appCode: 6001, message: 'A placa do carro e obrigatória.' },
        LICENSE_PLATE_TOO_SHORT: { appCode: 6002, message: 'A placa deve ter pelo menos 7 caracteres.' },
        LICENSE_PLATE_TOO_LONG: { appCode: 6003, message: 'A placa deve ter no máximo 10 caracteres.' },
        INVALID_COLOR: { appCode: 6004, message: 'A cor do carro e obrigatória.' },
        COLOR_TOO_SHORT: { appCode: 6005, message: 'A cor deve ter pelo menos 3 caracteres.' },
        COLOR_TOO_LONG: { appCode: 6006, message: 'A cor deve ter no máximo 50 caracteres.' },
        INVALID_KM: { appCode: 6007, message: 'A quilometragem deve ser zero ou positiva.' },
        NOT_FOUND: { appCode: 6008, message: 'Carro não encontrado.' },
        ALREADY_EXISTS: { appCode: 6009, message: 'Já existe um carro com essa placa.' },
        MODEL_NOT_FOUND: { appCode: 6010, message: 'Modelo do carro não encontrado.' },
        KM_CANNOT_DECREASE: { appCode: 6011, message: 'A quilometragem do carro não pode diminuir.' },
        HAS_RENTALS: { appCode: 6012, message: 'O carro tem locações e não pode ser excluído.' },
    },
    genericMessage: 'Erro de regra de negocio do carro.',
});
