/**
 * NOS Multi-Tenant Self-Hosted WhatsApp Web Bridge
 * Supports isolated sessions per tenant in auth_info/{tenant_code}/
 */
const http = require('http');
const fs = require('fs');
const path = require('path');
const crypto = require('crypto');
const pino = require('pino');

const PORT = parseInt(process.env.WA_BRIDGE_PORT || '3105', 10);
const HOST = process.env.WA_BRIDGE_HOST || '127.0.0.1';
const BASE_AUTH_DIR = path.join(__dirname, 'auth_info');

function loadBridgeSecret() {
    let secret = String(process.env.NOS_WA_BRIDGE_SECRET || process.env.WA_BRIDGE_SECRET || '').trim();
    if (!secret) {
        try {
            const envFile = path.join(__dirname, '..', '.env');
            const contents = fs.readFileSync(envFile, 'utf8');
            const match = contents.match(/^\s*(?:export\s+)?(?:NOS_WA_BRIDGE_SECRET|WA_BRIDGE_SECRET)\s*=\s*(.*?)\s*$/m);
            if (match) secret = match[1].replace(/^(['"])(.*)\1$/, '$2').trim();
        } catch (_) {}
    }
    if (secret) process.env.NOS_WA_BRIDGE_SECRET = secret;
    return secret;
}

const BRIDGE_SECRET = loadBridgeSecret();
const SEND_MIN_INTERVAL_MS = Math.max(0, parseInt(process.env.WA_BRIDGE_SEND_MIN_INTERVAL_MS || '1500', 10) || 1500);
const SEND_JITTER_MAX_MS = Math.max(0, parseInt(process.env.WA_BRIDGE_SEND_JITTER_MAX_MS || '2000', 10) || 2000);
const RECONNECT_BASE_MS = 4000;
const RECONNECT_MAX_MS = 120000;
const sessions = new Map();

function hasValidBridgeSecret(req) {
    if (!BRIDGE_SECRET || BRIDGE_SECRET.length < 16) return false;
    const supplied = String(req.headers['x-bridge-secret'] || '');
    if (!supplied) return false;
    const expectedHash = crypto.createHash('sha256').update(BRIDGE_SECRET).digest();
    const suppliedHash = crypto.createHash('sha256').update(supplied).digest();
    return crypto.timingSafeEqual(expectedHash, suppliedHash);
}

function sleep(ms) {
    return new Promise((resolve) => setTimeout(resolve, ms));
}

function enqueueTenantSend(session, taskFn) {
    const run = session.sendQueue.then(async () => {
        const jitter = SEND_JITTER_MAX_MS > 0 ? crypto.randomInt(0, SEND_JITTER_MAX_MS + 1) : 0;
        const targetDelay = SEND_MIN_INTERVAL_MS + jitter;
        const elapsed = Date.now() - session.lastSentAt;
        if (session.lastSentAt > 0 && elapsed < targetDelay) {
            await sleep(targetDelay - elapsed);
        }
        try {
            return await taskFn();
        } finally {
            session.lastSentAt = Date.now();
        }
    });
    session.sendQueue = run.catch(() => {});
    return run;
}

function sanitizeTenant(t) {
    const clean = String(t || 'mabojongjati').toLowerCase().replace(/[^a-z0-9_-]/g, '');
    return clean || 'mabojongjati';
}

function getSession(tenant) {
    const key = sanitizeTenant(tenant);
    if (!sessions.has(key)) {
        sessions.set(key, {
            tenant: key,
            sock: null,
            state: 'idle',
            qr: null,
            user: null,
            lastError: null,
            isConnecting: false,
            authDir: path.join(BASE_AUTH_DIR, key),
            sendQueue: Promise.resolve(),
            lastSentAt: 0,
            reconnectAttempts: 0,
            reconnectTimer: null,
        });
    }
    return sessions.get(key);
}

async function startWaSocket(tenant) {
    const s = getSession(tenant);
    if (s.isConnecting) return;
    s.isConnecting = true;
    s.state = 'connecting';
    s.lastError = null;

    try {
        if (!fs.existsSync(s.authDir)) {
            fs.mkdirSync(s.authDir, { recursive: true });
        }
        const baileys = await import('@whiskeysockets/baileys');
        const makeWASocket = baileys.default?.default || baileys.default || baileys.makeWASocket;
        const useMultiFileAuthState = baileys.useMultiFileAuthState;
        const DisconnectReason = baileys.DisconnectReason;
        const fetchLatestBaileysVersion = baileys.fetchLatestBaileysVersion;

        const { state, saveCreds } = await useMultiFileAuthState(s.authDir);
        let version = [2, 3000, 1015901307];
        try {
            if (typeof fetchLatestBaileysVersion === 'function') {
                const vRes = await fetchLatestBaileysVersion();
                if (vRes && vRes.version) version = vRes.version;
            }
        } catch (_) {}

        s.sock = makeWASocket({
            version,
            auth: state,
            printQRInTerminal: false,
            logger: pino({ level: 'silent' }),
            browser: ['NOS SaaS (' + s.tenant + ')', 'Chrome', '1.0.0'],
            syncFullHistory: false,
        });

        s.sock.ev.on('creds.update', saveCreds);

        s.sock.ev.on('connection.update', (update) => {
            const { connection, lastDisconnect, qr } = update;
            if (qr) {
                s.qr = qr;
                s.state = 'qr_ready';
            }
            if (connection === 'open') {
                if (s.reconnectTimer) {
                    clearTimeout(s.reconnectTimer);
                    s.reconnectTimer = null;
                }
                s.reconnectAttempts = 0;
                s.qr = null;
                s.state = 'connected';
                s.user = s.sock.user || { id: 'Linked Device' };
                s.lastError = null;
            } else if (connection === 'close') {
                const statusCode = lastDisconnect?.error?.output?.statusCode;
                const shouldReconnect = statusCode !== DisconnectReason?.loggedOut;
                s.qr = null;
                s.user = null;
                s.state = 'disconnected';
                s.lastError = lastDisconnect?.error?.message || 'Koneksi terputus';
                if (shouldReconnect) {
                    const delayMs = Math.min(RECONNECT_MAX_MS, RECONNECT_BASE_MS * Math.pow(2, s.reconnectAttempts));
                    s.reconnectAttempts += 1;
                    if (s.reconnectTimer) clearTimeout(s.reconnectTimer);
                    s.reconnectTimer = setTimeout(() => {
                        s.reconnectTimer = null;
                        startWaSocket(s.tenant);
                    }, delayMs);
                }
            }
        });
    } catch (err) {
        s.state = 'disconnected';
        s.lastError = err && err.message ? err.message : String(err);
    } finally {
        s.isConnecting = false;
    }
}

function readJsonBody(req) {
    return new Promise((resolve) => {
        let body = '';
        req.on('data', (chunk) => { body += chunk; if (body.length > 1e6) req.destroy(); });
        req.on('end', () => {
            try { resolve(body ? JSON.parse(body) : {}); } catch (_) { resolve({}); }
        });
    });
}

function sendJson(res, code, data) {
    res.writeHead(code, { 'Content-Type': 'application/json; charset=utf-8' });
    res.end(JSON.stringify(data));
}

const server = http.createServer(async (req, res) => {
    if (!BRIDGE_SECRET || BRIDGE_SECRET.length < 16) {
        return sendJson(res, 503, { ok: false, error: 'Secret bridge belum dikonfigurasi.' });
    }
    if (!hasValidBridgeSecret(req)) {
        return sendJson(res, 401, { ok: false, error: 'Secret bridge tidak valid.' });
    }

    const parsed = new URL(req.url || '/', `http://${HOST}:${PORT}`);
    const url = parsed.pathname;
    const queryTenant = parsed.searchParams.get('tenant');

    if (req.method === 'GET' && url === '/status') {
        const s = getSession(queryTenant);
        return sendJson(res, 200, {
            ok: true,
            tenant: s.tenant,
            state: s.state,
            qr: s.qr,
            user: s.user,
            last_error: s.lastError,
            uptime: Math.round(process.uptime()),
        });
    }

    if (req.method === 'POST' && url === '/connect') {
        const body = await readJsonBody(req);
        const s = getSession(body.tenant || queryTenant);
        startWaSocket(s.tenant);
        return sendJson(res, 200, { ok: true, tenant: s.tenant, state: s.state, message: 'Memulai sesi WhatsApp Web Bridge...' });
    }

    if (req.method === 'POST' && url === '/logout') {
        const body = await readJsonBody(req);
        const s = getSession(body.tenant || queryTenant);
        if (s.reconnectTimer) {
            clearTimeout(s.reconnectTimer);
            s.reconnectTimer = null;
        }
        s.reconnectAttempts = 0;
        try { if (s.sock) await s.sock.logout(); } catch (_) {}
        s.sock = null; s.qr = null; s.user = null; s.state = 'idle';
        try {
            if (fs.existsSync(s.authDir)) fs.rmSync(s.authDir, { recursive: true, force: true });
            fs.mkdirSync(s.authDir, { recursive: true });
        } catch (_) {}
        return sendJson(res, 200, { ok: true, tenant: s.tenant, state: s.state, message: 'Perangkat WhatsApp berhasil diputus.' });
    }

    if (req.method === 'POST' && url === '/send') {
        const body = await readJsonBody(req);
        const s = getSession(body.tenant || queryTenant);
        let rawTo = String(body.to || body.phone || '').replace(/[^0-9]/g, '');
        if (rawTo.startsWith('0')) {
            rawTo = '62' + rawTo.slice(1);
        }
        const message = String(body.message || '').trim();
        if (!rawTo || !message) {
            return sendJson(res, 400, { ok: false, error: 'Nomor tujuan dan isi pesan wajib diisi.' });
        }
        if (s.state !== 'connected' || !s.sock) {
            return sendJson(res, 503, { ok: false, error: `WhatsApp Mandiri (${s.tenant}) belum tertaut (state: ${s.state}).` });
        }
        try {
            const jid = rawTo + '@s.whatsapp.net';
            const result = await enqueueTenantSend(s, async () => {
                if (s.state !== 'connected' || !s.sock) {
                    const err = new Error(`WhatsApp Mandiri (${s.tenant}) belum tertaut (state: ${s.state}).`);
                    err.statusCode = 503;
                    throw err;
                }
                return s.sock.sendMessage(jid, { text: message });
            });
            return sendJson(res, 200, { ok: true, tenant: s.tenant, message_id: result?.key?.id || null });
        } catch (err) {
            const status = err && err.statusCode ? err.statusCode : 500;
            return sendJson(res, status, { ok: false, error: err?.message || String(err) });
        }
    }

    return sendJson(res, 404, { ok: false, error: 'Endpoint tidak ditemukan' });
});

if (!BRIDGE_SECRET || BRIDGE_SECRET.length < 16) {
    console.error('[NOS Multi-Tenant WA Bridge] WARNING: NOS_WA_BRIDGE_SECRET is missing or < 16 chars; HTTP operations will fail-closed (503/401).');
}

server.listen(PORT, HOST, () => {
    console.log(`[NOS Multi-Tenant WA Bridge] Listening on http://${HOST}:${PORT}`);
    try {
        if (fs.existsSync(BASE_AUTH_DIR)) {
            for (const entry of fs.readdirSync(BASE_AUTH_DIR)) {
                const creds = path.join(BASE_AUTH_DIR, entry, 'creds.json');
                if (fs.existsSync(creds)) {
                    startWaSocket(entry);
                }
            }
        }
    } catch (_) {}
});
