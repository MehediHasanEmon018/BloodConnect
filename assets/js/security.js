/*
 * BloodConnect - client side of the CSRF protection.
 * Loaded in <head> of every page (see bc_csrf_meta() in includes/security.php).
 * Adds the session's CSRF token as an "X-CSRF-Token" header to every same-origin
 * fetch() that changes state (POST/PUT/PATCH/DELETE), so existing page code
 * keeps working unchanged. Also shows a friendly message on HTTP 429.
 */
(function () {
    "use strict";

    function token() {
        var m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.getAttribute("content") : "";
    }

    function sameOrigin(url) {
        try { return new URL(url, window.location.href).origin === window.location.origin; }
        catch (e) { return false; }
    }

    window.bcCsrfToken = token;

    var nativeFetch = window.fetch ? window.fetch.bind(window) : null;
    if (nativeFetch) {
        window.fetch = function (input, init) {
            init = init || {};
            var url = (typeof input === "string" || input instanceof URL) ? String(input) : (input && input.url) || "";
            var method = String(init.method || (input && input.method) || "GET").toUpperCase();

            if (method !== "GET" && method !== "HEAD" && method !== "OPTIONS" && sameOrigin(url)) {
                var headers = new Headers(init.headers || (input && input.headers) || {});
                if (!headers.has("X-CSRF-Token")) headers.set("X-CSRF-Token", token());
                init = Object.assign({}, init, { headers: headers, credentials: init.credentials || "same-origin" });
            }
            return nativeFetch(input, init);
        };
    }

    // XMLHttpRequest, in case any page or library uses it
    var open = XMLHttpRequest.prototype.open, send = XMLHttpRequest.prototype.send;
    XMLHttpRequest.prototype.open = function (method, url) {
        this._bcMethod = String(method || "GET").toUpperCase();
        this._bcUrl = url;
        return open.apply(this, arguments);
    };
    XMLHttpRequest.prototype.send = function () {
        if (this._bcMethod && !/^(GET|HEAD|OPTIONS)$/.test(this._bcMethod) && sameOrigin(this._bcUrl)) {
            try { this.setRequestHeader("X-CSRF-Token", token()); } catch (e) { /* already sent */ }
        }
        return send.apply(this, arguments);
    };

    // Classic <form method="post"> without a token field: add one on submit.
    document.addEventListener("submit", function (e) {
        var f = e.target;
        if (!f || String(f.method).toLowerCase() !== "post" || f.querySelector('input[name="_csrf"]')) return;
        var i = document.createElement("input");
        i.type = "hidden"; i.name = "_csrf"; i.value = token();
        f.appendChild(i);
    }, true);
})();
