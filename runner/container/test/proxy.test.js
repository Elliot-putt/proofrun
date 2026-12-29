import assert from 'node:assert/strict';
import http from 'node:http';
import net from 'node:net';
import { test } from 'node:test';
import { startProxy } from '../src/proxy.js';

const listen = (server) => new Promise((resolve) => server.listen(0, '127.0.0.1', () => resolve(server.address().port)));

const get = (proxyPort, url) =>
    new Promise((resolve, reject) => {
        http.get({ host: '127.0.0.1', port: proxyPort, path: url }, (response) => {
            let body = '';
            response.on('data', (chunk) => (body += chunk));
            response.on('end', () => resolve({ status: response.statusCode, body }));
        }).on('error', reject);
    });

const connect = (proxyPort, target) =>
    new Promise((resolve) => {
        const socket = net.connect(proxyPort, '127.0.0.1', () => socket.write(`CONNECT ${target} HTTP/1.1\r\n\r\n`));
        socket.once('data', (data) => {
            socket.destroy();
            resolve(data.toString().split('\r\n')[0]);
        });
    });

test('only allowed hosts can be reached', async () => {
    const site = http.createServer((request, response) => response.end('hello'));
    const port = await listen(site);
    const blocked = [];
    const proxy = await startProxy([`127.0.0.1:${port}`], (host) => blocked.push(host));

    assert.deepEqual(await get(proxy.port, `http://127.0.0.1:${port}/`), { status: 200, body: 'hello' });
    assert.equal((await get(proxy.port, 'http://evil.example/')).status, 403);
    assert.equal(await connect(proxy.port, 'evil.example:443'), 'HTTP/1.1 403 Forbidden');
    assert.equal(await connect(proxy.port, `127.0.0.1:${port}`), 'HTTP/1.1 200 Connection Established');
    assert.deepEqual(blocked, ['evil.example', 'evil.example:443']);

    proxy.close();
    site.close();
});
