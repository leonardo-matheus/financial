window.addEventListener('financeapp-token-captured', (event) => {
    try {
        chrome.runtime.sendMessage({
            type: 'TOKEN_CAPTURED',
            bearer: event.detail.bearer,
            capturedAt: event.detail.capturedAt,
        });
    } catch (_) {
        // service worker pode estar dormindo — Chrome reativa
    }
});
