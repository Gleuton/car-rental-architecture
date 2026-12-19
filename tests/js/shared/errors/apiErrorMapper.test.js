import { describe, expect, it, vi } from 'vitest';
import { mapApiError } from '@shared/errors/apiErrorMapper.js';

function apiError(status, data = {}) {
    return { response: { status, data } };
}

describe('mapApiError', () => {
    it('reports a connection failure when the request got no response', () => {
        expect(mapApiError(new Error('Network Error'))).toEqual([
            'Falha de conexão. Verifique sua internet e tente novamente.',
        ]);
    });

    describe('validation errors', () => {
        it('labels each field and translates the laravel validation keys', () => {
            const error = apiError(422, {
                errors: {
                    license_plate: ['validation.required'],
                    email: ['validation.email', 'validation.max.string'],
                },
            });

            expect(mapApiError(error)).toEqual([
                'Placa: Este campo e obrigatório.',
                'E-mail: Informe um e-mail válido.',
                'E-mail: O texto informado e maior do que o permitido.',
            ]);
        });

        it('keeps the field name when it has no label', () => {
            const error = apiError(422, { errors: { nickname: ['validation.required'] } });

            expect(mapApiError(error)).toEqual(['nickname: Este campo e obrigatório.']);
        });

        it('accepts a single message instead of a list', () => {
            const error = apiError(422, { errors: { name: 'validation.string' } });

            expect(mapApiError(error)).toEqual(['Nome: Este campo deve ser um texto válido.']);
        });

        it('uses a generic text for an unknown laravel validation key', () => {
            const error = apiError(422, { errors: { name: ['validation.alpha_dash'] } });

            expect(mapApiError(error)).toEqual(['Nome: Valor inválido para este campo.']);
        });

        it('shows a message that is already human readable as it is', () => {
            const error = apiError(422, { errors: { name: ['O nome já está em uso.'] } });

            expect(mapApiError(error)).toEqual(['Nome: O nome já está em uso.']);
        });

        it('falls back to a generic text for a message that is not a string', () => {
            const error = apiError(422, { errors: { name: [{ unexpected: true }] } });

            expect(mapApiError(error)).toEqual(['Nome: Valor inválido.']);
        });

        it('reports invalid data when the response has no errors object', () => {
            expect(mapApiError(apiError(422, {}))).toEqual(['Dados inválidos.']);
        });
    });

    describe('domain errors', () => {
        const domainError = apiError(409, { type: 'DOMAIN_ERROR', message: 'Placa já cadastrada.' });

        it('uses the messages of the domain error mapper', () => {
            const domainErrorMapper = vi.fn(() => ['Já existe um carro com essa placa.']);

            expect(mapApiError(domainError, { domainErrorMapper })).toEqual(['Já existe um carro com essa placa.']);
            expect(domainErrorMapper).toHaveBeenCalledWith(domainError.response.data);
        });

        it('falls back to the api message when the domain error mapper does not know the error', () => {
            const domainErrorMapper = () => null;

            expect(mapApiError(domainError, { domainErrorMapper })).toEqual(['Placa já cadastrada.']);
        });

        it('uses the api message when there is no domain error mapper', () => {
            expect(mapApiError(domainError)).toEqual(['Placa já cadastrada.']);
        });

        it('uses a generic text when the domain error has no message', () => {
            expect(mapApiError(apiError(409, { type: 'DOMAIN_ERROR' }))).toEqual(['Conflito de regra de negocio.']);
        });

        it('treats a conflict that is not a domain error as any other status', () => {
            const domainErrorMapper = vi.fn(() => ['Mensagem de domínio.']);

            expect(mapApiError(apiError(409), { domainErrorMapper })).toEqual(['Ocorreu um erro inesperado.']);
            expect(domainErrorMapper).not.toHaveBeenCalled();
        });
    });

    it.each([
        [401, 'Sua sessão expirou. Faca login novamente.'],
        [403, 'Voce nao tem permissão para realizar esta ação.'],
        [404, 'Recurso nao encontrado.'],
        [500, 'Erro interno do servidor. Tente novamente em instantes.'],
    ])('uses a fixed message for status %i', (status, expectedMessage) => {
        expect(mapApiError(apiError(status, { message: 'ignored' }))).toEqual([expectedMessage]);
    });

    it('uses the api message for any other status', () => {
        expect(mapApiError(apiError(418, { message: 'Sou um bule.' }))).toEqual(['Sou um bule.']);
    });

    it('reports an unexpected error when nothing else describes it', () => {
        expect(mapApiError(apiError(418))).toEqual(['Ocorreu um erro inesperado.']);
    });
});
