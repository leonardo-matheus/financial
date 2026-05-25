async function setBadge(text, color) {
    try {
        await chrome.action.setBadgeText({ text });
        if (color) {
            await chrome.action.setBadgeBackgroundColor({ color });
        }
    } catch (_) { /* sem badge se popup fechado */ }
}

async function sendTokenToFinanceApp(bearer, capturedAt) {
    const cfg = await chrome.storage.local.get(['financeapp_url', 'pairing_secret']);

    if (!cfg.financeapp_url || !cfg.pairing_secret) {
        await setBadge('!', '#ff4757');
        await chrome.storage.local.set({
            last_error: 'Extensão não pareada. Abra o popup e configure URL + secret.',
            last_error_at: new Date().toISOString(),
        });
        return;
    }

    try {
        const url = `${cfg.financeapp_url.replace(/\/$/, '')}/api/pluggy-bridge/token`;
        const resp = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Pluggy-Bridge-Secret': cfg.pairing_secret,
            },
            body: JSON.stringify({ bearer, captured_at: capturedAt }),
        });

        if (resp.ok) {
            await chrome.storage.local.set({
                last_sync_at: capturedAt,
                last_error: null,
                last_error_at: null,
            });
            await setBadge('OK', '#00d4a8');
        } else {
            const body = await resp.text().catch(() => '');
            await chrome.storage.local.set({
                last_error: `HTTP ${resp.status}: ${body.substring(0, 200)}`,
                last_error_at: new Date().toISOString(),
            });
            await setBadge('!', '#ff4757');
        }
    } catch (e) {
        await chrome.storage.local.set({
            last_error: `Erro de rede: ${e.message}`,
            last_error_at: new Date().toISOString(),
        });
        await setBadge('!', '#ff4757');
    }
}

chrome.runtime.onMessage.addListener((msg) => {
    if (msg && msg.type === 'TOKEN_CAPTURED') {
        sendTokenToFinanceApp(msg.bearer, msg.capturedAt);
    }
});
