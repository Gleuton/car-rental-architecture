import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { installFakeHttpAdapter } from '../../support/fakeHttpAdapter.js';

let fakeHttp;
let httpClient;
let browserLocation;

async function loadHttpClientOnPage(pathname) {
    browserLocation = { pathname, assign: vi.fn() };
    vi.stubGlobal('location', browserLocation);
    vi.resetModules();
    httpClient = (await import('@shared/services/httpClient.js')).default;
}

function failingRequest() {
    return httpClient.get('/api/cars').catch((error) => error);
}

beforeEach(async () => {
    localStorage.clear();
    fakeHttp = installFakeHttpAdapter();
    await loadHttpClientOnPage('/cars');
});

afterEach(() => {
    fakeHttp.uninstall();
});

describe('outgoing requests', () => {
    it('sends the stored token as a bearer token', async () => {
        localStorage.setItem('token', 'stored-token');
        fakeHttp.reply('get', '/api/cars', { status: 200 });

        await httpClient.get('/api/cars');

        expect(fakeHttp.sentRequests[0].headers.Authorization).toBe('Bearer stored-token');
    });

    it('sends no authorization header without a stored token', async () => {
        fakeHttp.reply('get', '/api/cars', { status: 200 });

        await httpClient.get('/api/cars');

        expect(fakeHttp.sentRequests[0].headers.Authorization).toBeUndefined();
    });

    it('identifies itself as an ajax json request', async () => {
        fakeHttp.reply('get', '/api/cars', { status: 200 });

        await httpClient.get('/api/cars');

        expect(fakeHttp.sentRequests[0].headers['X-Requested-With']).toBe('XMLHttpRequest');
        expect(fakeHttp.sentRequests[0].headers.Accept).toBe('application/json');
    });
});

describe('failed requests that do not need a new token', () => {
    it.each([
        ['a validation error', { status: 422 }],
        ['a server error', { status: 500 }],
        ['a network failure', { networkError: true }],
    ])('rejects %s without refreshing the token', async (_description, reply) => {
        localStorage.setItem('token', 'stored-token');
        fakeHttp.reply('get', '/api/cars', reply);

        const error = await failingRequest();

        expect(error.isAxiosError).toBe(true);
        expect(fakeHttp.requestsTo('post', '/api/refresh')).toHaveLength(0);
        expect(localStorage.getItem('token')).toBe('stored-token');
    });

    it('does not try to refresh when the refresh request itself is unauthorized', async () => {
        localStorage.setItem('token', 'stored-token');
        fakeHttp.reply('post', '/api/refresh', { status: 401 });

        await httpClient.post('/api/refresh').catch((error) => error);

        expect(fakeHttp.requestsTo('post', '/api/refresh')).toHaveLength(1);
        expect(browserLocation.assign).not.toHaveBeenCalled();
    });
});

describe('expired token', () => {
    beforeEach(() => {
        localStorage.setItem('token', 'expired-token');
    });

    it('refreshes the token and repeats the request with it', async () => {
        fakeHttp.reply('get', '/api/cars', { status: 401 }, { status: 200, body: { data: ['car'] } });
        fakeHttp.reply('post', '/api/refresh', { status: 200, body: { token: 'fresh-token' } });

        const response = await httpClient.get('/api/cars');

        const [, repeatedRequest] = fakeHttp.requestsTo('get', '/api/cars');
        expect(response.data).toEqual({ data: ['car'] });
        expect(repeatedRequest.headers.Authorization).toBe('Bearer fresh-token');
        expect(localStorage.getItem('token')).toBe('fresh-token');
    });

    it('gives up after one refresh when the repeated request is still unauthorized', async () => {
        fakeHttp.reply('get', '/api/cars', { status: 401 }, { status: 401 });
        fakeHttp.reply('post', '/api/refresh', { status: 200, body: { token: 'fresh-token' } });

        const error = await failingRequest();

        expect(error.response.status).toBe(401);
        expect(fakeHttp.requestsTo('post', '/api/refresh')).toHaveLength(1);
        expect(fakeHttp.requestsTo('get', '/api/cars')).toHaveLength(2);
    });
});

describe('session that cannot be renewed', () => {
    beforeEach(() => {
        localStorage.setItem('token', 'expired-token');
        fakeHttp.reply('get', '/api/cars', { status: 401 }, { status: 401 });
        fakeHttp.reply('post', '/api/refresh', { status: 401 });
    });

    it('logs out, clears the token and sends the user to the login page', async () => {
        fakeHttp.reply('post', '/logout', { status: 204 });

        const error = await failingRequest();

        expect(error.response.status).toBe(401);
        expect(localStorage.getItem('token')).toBeNull();
        expect(fakeHttp.requestsTo('post', '/logout')).toHaveLength(1);
        expect(browserLocation.assign).toHaveBeenCalledWith('/login');
    });

    it('sends the user to the login page even when the logout fails', async () => {
        fakeHttp.reply('post', '/logout', { status: 500 });

        await failingRequest();

        expect(browserLocation.assign).toHaveBeenCalledWith('/login');
    });

    it('does not redirect again when the user is already on the login page', async () => {
        await loadHttpClientOnPage('/login');

        await failingRequest();

        expect(localStorage.getItem('token')).toBeNull();
        expect(fakeHttp.requestsTo('post', '/logout')).toHaveLength(0);
        expect(browserLocation.assign).not.toHaveBeenCalled();
    });

    it('redirects only once when several requests fail together', async () => {
        fakeHttp.reply('post', '/logout', { status: 204 }, { status: 204 });

        await Promise.all([failingRequest(), failingRequest()]);

        expect(fakeHttp.requestsTo('post', '/logout')).toHaveLength(1);
        expect(browserLocation.assign).toHaveBeenCalledTimes(1);
    });
});
