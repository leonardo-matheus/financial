const $ = (id) => document.getElementById(id);

function fmtRelative(iso) {
    if (!iso) return '';
    const diff = Date.now() - new Date(iso).getTime();
    const min = Math.floor(diff / 60000);
    if (min < 1) return 'agora mesmo';
    if (min < 60) return `há ${min} min`;
    const h = Math.floor(min / 60);
    if (h < 24) return `há ${h}h`;
    return `há ${Math.floor(h / 24)}d`;
}

async function refreshStatus() {
    const cfg = await chrome.storage.local.get([
        'financeapp_url',
        'pairing_secret',
        'last_sync_at',
        'last_error',
        'last_error_at',
    ]);

    $('financeapp_url').value = cfg.financeapp_url || 'http://localhost:8000';
    $('pairing_secret').value = cfg.pairing_secret || '';

    if (!cfg.financeapp_url || !cfg.pairing_secret) {
        $('status-line').textContent = '⚠ Não pareado';
        $('status-line').className = 'warning';
    } else if (cfg.last_error) {
        $('status-line').textContent = '✗ Último envio falhou';
        $('status-line').className = 'error';
    } else if (cfg.last_sync_at) {
        $('status-line').textContent = '✓ Conectado';
        $('status-line').className = 'ok';
    } else {
        $('status-line').textContent = '○ Aguardando primeira captura';
        $('status-line').className = '';
    }

    $('last-sync').textContent = cfg.last_sync_at
        ? `Última captura: ${fmtRelative(cfg.last_sync_at)}`
        : '';

    if (cfg.last_error) {
        $('last-error').textContent = cfg.last_error;
        $('last-error').hidden = false;
    } else {
        $('last-error').hidden = true;
    }
}

$('config-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const url = $('financeapp_url').value.trim();
    const secret = $('pairing_secret').value.trim();

    if (!url || !secret) return;

    await chrome.storage.local.set({
        financeapp_url: url,
        pairing_secret: secret,
        last_error: null,
        last_error_at: null,
    });

    $('status-line').textContent = '✓ Configuração salva';
    $('status-line').className = 'ok';

    setTimeout(refreshStatus, 800);
});

document.addEventListener('DOMContentLoaded', refreshStatus);
