import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { installFakeHttpAdapter } from '../../support/fakeHttpAdapter.js';

let fakeHttp;
let authRefreshService;

beforeEach(async () => {
    localStorage.clear();
    fakeHttp = installFakeHttpAdapter();
    vi.resetModules();
    authRefreshService = await import('@shared/services/authRefreshService.js');
});

afterEach(() => {
    fakeHttp.uninstall();
});

describe('stored token', () => {
    it('reads the token saved under the auth key', () => {
        localStorage.setItem(authRefreshService.AUTH_TOKEN_KEY, 'stored-token');

        expect(authRefreshService.getStoredToken()).toBe('stored-token');
    });

    it('reads nothing when no token was saved', () => {
        expect(authRefreshService.getStoredToken()).toBeNull();
    });

    it('saves a non empty token', () => {
        authRefreshService.setStoredToken('new-token');

        expect(localStorage.getItem('token')).toBe('new-token');
    });

    it.each([
        ['an empty string', ''],
        ['null', null],
        ['a value that is not a string', 123],
    ])('removes the saved token when asked to save %s', (_description, invalidToken) => {
        localStorage.setItem('token', 'old-token');

        authRefreshService.setStoredToken(invalidToken);

        expect(localStorage.getItem('token')).toBeNull();
    });

    it('clears the saved token', () => {
        localStorage.setItem('token', 'old-token');

        authRefreshService.clearStoredToken();

        expect(localStorage.getItem('token')).toBeNull();
    });
});

describe('refreshStoredToken', () => {
    it('does not call the api when there is no token to refresh', async () => {
        expect(await authRefreshService.refreshStoredToken()).toBeNull();
        expect(fakeHttp.sentRequests).toHaveLength(0);
    });

    it('sends the current token to the refresh endpoint as an ajax json request', async () => {
        localStorage.setItem('token', 'current-token');
        fakeHttp.reply('post', '/api/refresh', { status: 200, body: { token: 'next-token' } });

        await authRefreshService.refreshStoredToken();

        const [refreshRequest] = fakeHttp.requestsTo('post', '/api/refresh');
        expect(refreshRequest.headers.Authorization).toBe('Bearer current-token');
        expect(refreshRequest.headers['X-Requested-With']).toBe('XMLHttpRequest');
        expect(refreshRequest.headers.Accept).toBe('application/json');
    });

    it('saves and returns the token issued by the api', async () => {
        localStorage.setItem('token', 'current-token');
        fakeHttp.reply('post', '/api/refresh', { status: 200, body: { token: 'next-token' } });

        expect(await authRefreshService.refreshStoredToken()).toBe('next-token');
        expect(localStorage.getItem('token')).toBe('next-token');
    });

    it.each([
        ['without a token', {}],
        ['with an empty token', { token: '' }],
        ['with a token that is not a string', { token: 42 }],
    ])('clears the session when the api answers %s', async (_description, responseBody) => {
        localStorage.setItem('token', 'current-token');
        fakeHttp.reply('post', '/api/refresh', { status: 200, body: responseBody });

        expect(await authRefreshService.refreshStoredToken()).toBeNull();
        expect(localStorage.getItem('token')).toBeNull();
    });

    it('clears the session when the api refuses the refresh', async () => {
        localStorage.setItem('token', 'expired-token');
        fakeHttp.reply('post', '/api/refresh', { status: 401 });

        expect(await authRefreshService.refreshStoredToken()).toBeNull();
        expect(localStorage.getItem('token')).toBeNull();
    });
});
