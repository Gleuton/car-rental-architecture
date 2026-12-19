import axios, { AxiosError } from 'axios';

const NOT_FOUND = { status: 404 };

function routeKey(method, url) {
    return `${method.toUpperCase()} ${url}`;
}

function buildResponse(config, reply) {
    return {
        data: reply.body ?? {},
        status: reply.status,
        statusText: '',
        headers: {},
        config,
        request: {},
    };
}

function decodedBody(body) {
    return typeof body === 'string' ? JSON.parse(body) : body;
}

export function installFakeHttpAdapter({ unmatchedReply = NOT_FOUND } = {}) {
    const sentRequests = [];
    const repliesByRoute = new Map();
    const originalAdapter = axios.defaults.adapter;

    axios.defaults.adapter = async (config) => {
        sentRequests.push(config);
        const reply = repliesByRoute.get(routeKey(config.method, config.url))?.shift() ?? unmatchedReply;

        if (reply.networkError) {
            throw new AxiosError('Network Error', AxiosError.ERR_NETWORK, config, {});
        }

        const response = buildResponse(config, reply);

        if (reply.status >= 400) {
            throw new AxiosError(`Request failed with status code ${reply.status}`, AxiosError.ERR_BAD_RESPONSE, config, {}, response);
        }

        return response;
    };

    return {
        sentRequests,
        reply(method, url, ...replies) {
            repliesByRoute.set(routeKey(method, url), replies);
        },
        requestsTo(method, url) {
            return sentRequests.filter((request) => routeKey(request.method, request.url) === routeKey(method, url));
        },
        lastRequest() {
            const { method, url, params, data } = sentRequests.at(-1);

            return { method, url, params, body: decodedBody(data) };
        },
        uninstall() {
            axios.defaults.adapter = originalAdapter;
        },
    };
}
