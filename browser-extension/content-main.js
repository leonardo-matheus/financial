(() => {
    let lastTokenHash = null;

    function simpleHash(s) {
        let h = 0;
        for (let i = 0; i < s.length; i++) {
            h = ((h << 5) - h + s.charCodeAt(i)) | 0;
        }
        return h;
    }

    function tryDispatch(authHeader) {
        if (typeof authHeader !== 'string') return;
        if (!authHeader.startsWith('Bearer ')) return;

        const bearer = authHeader.substring(7);
        if (bearer.length < 50) return;

        const hash = simpleHash(bearer);
        if (hash === lastTokenHash) return;
        lastTokenHash = hash;

        window.dispatchEvent(new CustomEvent('financeapp-token-captured', {
            detail: { bearer, capturedAt: new Date().toISOString() },
        }));
    }

    // --- Intercepta window.fetch ----------------------------------------------
    const originalFetch = window.fetch;
    window.fetch = function (input, init) {
        try {
            const url = typeof input === 'string' ? input : input?.url;
            if (url && url.includes('my-api.pluggy.ai')) {
                let auth = null;
                if (init && init.headers) {
                    if (init.headers instanceof Headers) {
                        auth = init.headers.get('Authorization') || init.headers.get('authorization');
                    } else {
                        auth = init.headers.Authorization || init.headers.authorization;
                    }
                }
                if (!auth && input && typeof input === 'object' && input.headers instanceof Headers) {
                    auth = input.headers.get('Authorization') || input.headers.get('authorization');
                }
                tryDispatch(auth);
            }
        } catch (_) { /* never break the page */ }
        return originalFetch.apply(this, arguments);
    };

    // --- Intercepta XMLHttpRequest --------------------------------------------
    const XHR = XMLHttpRequest.prototype;
    const originalOpen = XHR.open;
    const originalSetHeader = XHR.setRequestHeader;

    XHR.open = function (method, url) {
        this._faUrl = url;
        return originalOpen.apply(this, arguments);
    };

    XHR.setRequestHeader = function (name, value) {
        try {
            if (this._faUrl && this._faUrl.includes('my-api.pluggy.ai')) {
                if (name.toLowerCase() === 'authorization') {
                    tryDispatch(value);
                }
            }
        } catch (_) { /* never break the page */ }
        return originalSetHeader.apply(this, arguments);
    };
})();
