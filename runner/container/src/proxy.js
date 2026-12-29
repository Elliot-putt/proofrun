import http from 'node:http';
import net from 'node:net';

export function hostAllowed(host, allowed) {
    return allowed.includes(host.toLowerCase());
}

export async function startProxy(allowed, onBlocked = () => {}) {
    const sockets = new Set();

    const refuse = (host) => {
        onBlocked(host);
    };

    const server = http.createServer((request, response) => {
        let target;

        try {
            target = new URL(request.url);
        } catch {
            response.writeHead(400).end();

            return;
        }

        if (target.protocol !== 'http:' || !hostAllowed(target.host, allowed)) {
            refuse(target.host);
            response.writeHead(403, { 'content-type': 'text/plain' }).end(`Blocked by the runner: ${target.host} is not an allowed host.`);

            return;
        }

        const upstream = http.request(
            target,
            { method: request.method, headers: { ...request.headers, host: target.host } },
            (answer) => {
                response.writeHead(answer.statusCode, answer.headers);
                answer.pipe(response);
            },
        );

        upstream.on('error', () => (response.headersSent ? response.destroy() : response.writeHead(502).end()));
        request.pipe(upstream);
    });

    const tunnel = (request, client, head, payload) => {
        const [, hostname, port] = /^(\[[^\]]+\]|[^:]+):(\d+)$/.exec(request.url) ?? [];
        const host = port === '443' || port === '80' ? hostname : `${hostname}:${port}`;

        client.on('error', () => {});

        if (!hostname || !hostAllowed(host, allowed)) {
            refuse(request.url);
            client.end('HTTP/1.1 403 Forbidden\r\n\r\n');

            return;
        }

        const upstream = net.connect(Number(port), hostname.replace(/^\[|\]$/g, ''), () => {
            payload(upstream, head);
            upstream.pipe(client);
            client.pipe(upstream);
        });

        sockets.add(upstream);
        upstream.on('error', () => client.destroy());
        upstream.on('close', () => sockets.delete(upstream));
    };

    server.on('connect', (request, client, head) =>
        tunnel(request, client, head, (upstream) => {
            client.write('HTTP/1.1 200 Connection Established\r\n\r\n');
            upstream.write(head);
        }),
    );

    server.on('upgrade', (request, client, head) => {
        const target = new URL(request.url, `http://${request.headers.host}`);

        request.url = `${target.hostname}:${target.port || 80}`;
        tunnel(request, client, head, (upstream) => {
            const headers = Object.entries(request.headers).map(([name, value]) => `${name}: ${value}`);

            upstream.write(`GET ${target.pathname}${target.search} HTTP/1.1\r\n${headers.join('\r\n')}\r\n\r\n`);
            upstream.write(head);
        });
    });

    server.on('connection', (socket) => {
        sockets.add(socket);
        socket.on('close', () => sockets.delete(socket));
    });

    await new Promise((resolve) => server.listen(0, '127.0.0.1', resolve));

    return {
        port: server.address().port,
        close() {
            server.close();
            sockets.forEach((socket) => socket.destroy());
        },
    };
}
