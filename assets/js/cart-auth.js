/**
 * Shared Store API cart auth for guests.
 *
 * WooCommerce Store API uses Cart-Token without setting a browser session cookie.
 * Full page loads (Kasse / Warenkorb) then start an empty cookie session unless we
 * hand over the token via ?session= (WC_Session_Handler::init_session_from_request).
 */
(function () {
	var STORAGE_KEY = "fairflock_wc_cart_token";
	var NONCE_KEY = "fairflock_wc_store_nonce";

	function readStorage(key) {
		try {
			return window.sessionStorage.getItem(key) || "";
		} catch (e) {
			return "";
		}
	}

	function writeStorage(key, value) {
		try {
			if (value) {
				window.sessionStorage.setItem(key, value);
			} else {
				window.sessionStorage.removeItem(key);
			}
		} catch (e) {
			/* private mode / blocked */
		}
	}

	function getAuth() {
		var auth = window.fairflockCartAuth;
		if (!auth || typeof auth !== "object") {
			auth = { nonce: "", token: "" };
			window.fairflockCartAuth = auth;
		}
		if (!auth.token) {
			auth.token = readStorage(STORAGE_KEY);
		}
		if (!auth.nonce) {
			auth.nonce = readStorage(NONCE_KEY);
		}
		return auth;
	}

	function setAuth(next) {
		var auth = getAuth();
		if (next && typeof next === "object") {
			if (typeof next.nonce === "string") {
				auth.nonce = next.nonce;
			}
			if (typeof next.token === "string") {
				auth.token = next.token;
			}
		}
		writeStorage(STORAGE_KEY, auth.token || "");
		writeStorage(NONCE_KEY, auth.nonce || "");
		window.fairflockCartAuth = auth;
		return auth;
	}

	function captureFromResponse(res) {
		if (!res || !res.headers) {
			return getAuth();
		}
		var n = res.headers.get("Nonce") || res.headers.get("nonce") || "";
		var t = res.headers.get("Cart-Token") || res.headers.get("cart-token") || "";
		return setAuth({
			nonce: n || undefined,
			token: t || undefined
		});
	}

	function withSessionParam(url) {
		var auth = getAuth();
		var token = auth.token || "";
		if (!token || !url) {
			return url;
		}
		try {
			var base = window.location.origin || "";
			var parsed = new URL(String(url), base || undefined);
			if (parsed.searchParams.get("session")) {
				return parsed.toString();
			}
			parsed.searchParams.set("session", token);
			return parsed.toString();
		} catch (e) {
			var sep = String(url).indexOf("?") >= 0 ? "&" : "?";
			if (/[?&]session=/.test(String(url))) {
				return url;
			}
			return String(url) + sep + "session=" + encodeURIComponent(token);
		}
	}

	function isCartOrCheckoutPath(pathname) {
		var path = String(pathname || "").replace(/\/+$/, "") || "/";
		var cartPath = "";
		var checkoutPath = "";
		try {
			if (window.fairflockCartUrl) {
				cartPath = new URL(window.fairflockCartUrl, window.location.origin).pathname.replace(/\/+$/, "") || "/";
			}
			if (window.fairflockCheckoutUrl) {
				checkoutPath =
					new URL(window.fairflockCheckoutUrl, window.location.origin).pathname.replace(/\/+$/, "") || "/";
			}
		} catch (e) {
			/* ignore */
		}
		if (cartPath && path === cartPath) return true;
		if (checkoutPath && path === checkoutPath) return true;
		if (/(^|\/)(cart|warenkorb|checkout|kasse)(\/|$)/i.test(path)) return true;
		return false;
	}

	function ensureSessionOnCartPages() {
		var auth = getAuth();
		if (!auth.token) return;
		if (!isCartOrCheckoutPath(window.location.pathname)) return;
		try {
			var url = new URL(window.location.href);
			if (url.searchParams.get("session")) return;
			url.searchParams.set("session", auth.token);
			window.location.replace(url.toString());
		} catch (e) {
			/* ignore */
		}
	}

	function bindCheckoutLinks() {
		document.addEventListener(
			"click",
			function (e) {
				var a = e.target && e.target.closest ? e.target.closest("a[href]") : null;
				if (!a) return;
				var href = a.getAttribute("href") || "";
				if (!href || href.charAt(0) === "#") return;
				var auth = getAuth();
				if (!auth.token) return;
				try {
					var parsed = new URL(href, window.location.origin);
					if (parsed.origin !== window.location.origin) return;
					if (!isCartOrCheckoutPath(parsed.pathname)) return;
					if (parsed.searchParams.get("session")) return;
					e.preventDefault();
					parsed.searchParams.set("session", auth.token);
					window.location.assign(parsed.toString());
				} catch (err) {
					/* ignore */
				}
			},
			true
		);
	}

	window.fairflockCartAuthApi = {
		get: getAuth,
		set: setAuth,
		capture: captureFromResponse,
		withSession: withSessionParam,
		headers: function (extra) {
			var auth = getAuth();
			var headers = Object.assign(
				{
					Accept: "application/json"
				},
				extra || {}
			);
			if (auth.nonce) headers.Nonce = auth.nonce;
			if (auth.token) headers["Cart-Token"] = auth.token;
			return headers;
		}
	};

	getAuth();
	bindCheckoutLinks();

	if (document.readyState === "loading") {
		document.addEventListener("DOMContentLoaded", ensureSessionOnCartPages);
	} else {
		ensureSessionOnCartPages();
	}
})();
