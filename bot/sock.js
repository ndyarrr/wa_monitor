// Tempat nyimpen instance sock supaya bisa diakses dari mana aja
let _sock = null;
let _sseClients = [];

export function setSock(s) { _sock = s; }
export function getSock() { return _sock; }

export function addSSEClient(res) {
    _sseClients.push(res);
}

export function removeSSEClient(res) {
    _sseClients = _sseClients.filter(c => c !== res);
}

export function broadcastSSE(event, data) {
    _sseClients.forEach(client => {
        client.write(`event: ${event}\n`);
        client.write(`data: ${JSON.stringify(data)}\n\n`);
    });
}