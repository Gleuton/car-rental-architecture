import { createDomainErrorMapper } from '@shared/errors/createDomainErrorMapper.js';

export const { mapDomainError: mapRentalDomainError, mapApiError: mapRentalApiError } = createDomainErrorMapper({
    domain: 'rental',
    errors: {
        INVALID_DATE_FORMAT: { appCode: 7001, message: 'Data em formato inválido.' },
        INVALID_DATE_INTERVAL: { appCode: 7002, message: 'A data de início deve ser anterior ou igual à de término.' },
        INVALID_INITIAL_KM: { appCode: 7004, message: 'O km inicial deve ser zero ou positivo.' },
        INVALID_FINAL_KM: { appCode: 7005, message: 'O km final deve ser zero ou positivo.' },
        FINAL_KM_LESS_THAN_INITIAL: { appCode: 7006, message: 'O km final não pode ser menor que o km da retirada.' },
        CAR_NOT_FOUND: { appCode: 7007, message: 'Carro não encontrado.' },
        CLIENT_NOT_FOUND: { appCode: 7008, message: 'Cliente não encontrado.' },
        CAR_UNAVAILABLE: { appCode: 7009, message: 'O carro não está no pátio para a retirada.' },
        CAR_ALREADY_RENTED_IN_PERIOD: { appCode: 7010, message: 'O carro já está reservado ou em preparação nesse período (mínimo de 2h entre locações).' },
        CANNOT_PICK_UP: { appCode: 7011, message: 'Só é possível retirar uma locação reservada.' },
        CANNOT_RETURN: { appCode: 7012, message: 'Só é possível devolver uma locação em andamento.' },
        CANNOT_CANCEL: { appCode: 7013, message: 'Só é possível cancelar uma locação reservada.' },
        CANNOT_EDIT: { appCode: 7014, message: 'Só é possível editar uma locação reservada.' },
        CANNOT_DELETE_ACTIVE: { appCode: 7015, message: 'Uma locação em andamento não pode ser excluída.' },
        DRIVER_LICENSE_EXPIRED: { appCode: 7016, message: 'A CNH do cliente está vencida.' },
    },
    genericMessage: 'Erro de regra de negócio da locação.',
});
