/**
* Convert the given array buffer into a Base64URL-encoded string. Ideal for converting various
* credential response ArrayBuffers to string for sending back to the server as JSON.
*
* Helper method to compliment `base64URLStringToBuffer`
*/
function bufferToBase64URLString(buffer) {
	const bytes = new Uint8Array(buffer);
	let str = "";
	for (const charCode of bytes) str += String.fromCharCode(charCode);
	return btoa(str).replace(/\+/g, "-").replace(/\//g, "_").replace(/=/g, "");
}
/**
* Convert from a Base64URL-encoded string to an Array Buffer. Best used when converting a
* credential ID from a JSON string to an ArrayBuffer, like in allowCredentials or
* excludeCredentials
*
* Helper method to compliment `bufferToBase64URLString`
*/
function base64URLStringToBuffer(base64URLString) {
	const base64 = base64URLString.replace(/-/g, "+").replace(/_/g, "/");
	/**
	* Pad with '=' until it's a multiple of four
	* (4 - (85 % 4 = 1) = 3) % 4 = 3 padding
	* (4 - (86 % 4 = 2) = 2) % 4 = 2 padding
	* (4 - (87 % 4 = 3) = 1) % 4 = 1 padding
	* (4 - (88 % 4 = 0) = 4) % 4 = 0 padding
	*/
	const padLength = (4 - base64.length % 4) % 4;
	const padded = base64.padEnd(base64.length + padLength, "=");
	const binary = atob(padded);
	const buffer = new ArrayBuffer(binary.length);
	const bytes = new Uint8Array(buffer);
	for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
	return buffer;
}
/**
* Determine if the browser is capable of Webauthn
*/
function browserSupportsWebAuthn() {
	return _browserSupportsWebAuthnInternals.stubThis(globalThis?.PublicKeyCredential !== void 0 && typeof globalThis.PublicKeyCredential === "function");
}
/**
* Make it possible to stub the return value during testing
* @ignore Don't include this in docs output
*/
var _browserSupportsWebAuthnInternals = { stubThis: (value) => value };
function toPublicKeyCredentialDescriptor(descriptor) {
	const { id } = descriptor;
	return {
		...descriptor,
		id: base64URLStringToBuffer(id),
		/**
		* `descriptor.transports` is an array of our `AuthenticatorTransportFuture` that includes newer
		* transports that TypeScript's DOM lib is ignorant of. Convince TS that our list of transports
		* are fine to pass to WebAuthn since browsers will recognize the new value.
		*/
		transports: descriptor.transports
	};
}
/**
* A simple test to determine if a hostname is a properly-formatted domain name
*
* A "valid domain" is defined here: https://url.spec.whatwg.org/#valid-domain
*
* Regex was originally sourced from here, then remixed to add punycode support:
* https://www.oreilly.com/library/view/regular-expressions-cookbook/9781449327453/ch08s15.html
*/
function isValidDomain(hostname) {
	return hostname === "localhost" || /^((xn--[a-z0-9-]+|[a-z0-9]+(-[a-z0-9]+)*)\.)+([a-z]{2,}|xn--[a-z0-9-]+)$/i.test(hostname);
}
/**
* A custom Error used to return a more nuanced error detailing _why_ one of the eight documented
* errors in the spec was raised after calling `navigator.credentials.create()` or
* `navigator.credentials.get()`:
*
* - `AbortError`
* - `ConstraintError`
* - `InvalidStateError`
* - `NotAllowedError`
* - `NotSupportedError`
* - `SecurityError`
* - `TypeError`
* - `UnknownError`
*
* Error messages were determined through investigation of the spec to determine under which
* scenarios a given error would be raised.
*/
var WebAuthnError = class extends Error {
	constructor({ message, code, cause, name }) {
		super(message, { cause });
		Object.defineProperty(this, "code", {
			enumerable: true,
			configurable: true,
			writable: true,
			value: void 0
		});
		this.name = name ?? cause.name;
		this.code = code;
	}
};
/**
* Attempt to intuit _why_ an error was raised after calling `navigator.credentials.create()`
*/
function identifyRegistrationError({ error, options }) {
	const { publicKey } = options;
	if (!publicKey) throw Error("options was missing required publicKey property");
	if (error.name === "AbortError") {
		if (options.signal instanceof AbortSignal) return new WebAuthnError({
			message: "Registration ceremony was sent an abort signal",
			code: "ERROR_CEREMONY_ABORTED",
			cause: error
		});
	} else if (error.name === "ConstraintError") {
		if (publicKey.authenticatorSelection?.requireResidentKey === true) return new WebAuthnError({
			message: "Discoverable credentials were required but no available authenticator supported it",
			code: "ERROR_AUTHENTICATOR_MISSING_DISCOVERABLE_CREDENTIAL_SUPPORT",
			cause: error
		});
		else if (options.mediation === "conditional" && publicKey.authenticatorSelection?.userVerification === "required") return new WebAuthnError({
			message: "User verification was required during automatic registration but it could not be performed",
			code: "ERROR_AUTO_REGISTER_USER_VERIFICATION_FAILURE",
			cause: error
		});
		else if (publicKey.authenticatorSelection?.userVerification === "required") return new WebAuthnError({
			message: "User verification was required but no available authenticator supported it",
			code: "ERROR_AUTHENTICATOR_MISSING_USER_VERIFICATION_SUPPORT",
			cause: error
		});
	} else if (error.name === "InvalidStateError") return new WebAuthnError({
		message: "The authenticator was previously registered",
		code: "ERROR_AUTHENTICATOR_PREVIOUSLY_REGISTERED",
		cause: error
	});
	else if (error.name === "NotAllowedError")
 /**
	* Pass the error directly through. Platforms are overloading this error beyond what the spec
	* defines and we don't want to overwrite potentially useful error messages.
	*/
	return new WebAuthnError({
		message: error.message,
		code: "ERROR_PASSTHROUGH_SEE_CAUSE_PROPERTY",
		cause: error
	});
	else if (error.name === "NotSupportedError") {
		if (publicKey.pubKeyCredParams.filter((param) => param.type === "public-key").length === 0) return new WebAuthnError({
			message: "No entry in pubKeyCredParams was of type \"public-key\"",
			code: "ERROR_MALFORMED_PUBKEYCREDPARAMS",
			cause: error
		});
		return new WebAuthnError({
			message: "No available authenticator supported any of the specified pubKeyCredParams algorithms",
			code: "ERROR_AUTHENTICATOR_NO_SUPPORTED_PUBKEYCREDPARAMS_ALG",
			cause: error
		});
	} else if (error.name === "SecurityError") {
		const effectiveDomain = globalThis.location.hostname;
		if (!isValidDomain(effectiveDomain)) return new WebAuthnError({
			message: `${globalThis.location.hostname} is an invalid domain`,
			code: "ERROR_INVALID_DOMAIN",
			cause: error
		});
		else if (publicKey.rp.id !== effectiveDomain) return new WebAuthnError({
			message: `The RP ID "${publicKey.rp.id}" is invalid for this domain`,
			code: "ERROR_INVALID_RP_ID",
			cause: error
		});
	} else if (error.name === "TypeError") {
		if (publicKey.user.id.byteLength < 1 || publicKey.user.id.byteLength > 64) return new WebAuthnError({
			message: "User ID was not between 1 and 64 characters",
			code: "ERROR_INVALID_USER_ID_LENGTH",
			cause: error
		});
	} else if (error.name === "UnknownError") return new WebAuthnError({
		message: "The authenticator was unable to process the specified options, or could not create a new credential",
		code: "ERROR_AUTHENTICATOR_GENERAL_ERROR",
		cause: error
	});
	return error;
}
var BaseWebAuthnAbortService = class {
	constructor() {
		Object.defineProperty(this, "controller", {
			enumerable: true,
			configurable: true,
			writable: true,
			value: void 0
		});
	}
	createNewAbortSignal() {
		if (this.controller) {
			const abortError = /* @__PURE__ */ new Error("Cancelling existing WebAuthn API call for new one");
			abortError.name = "AbortError";
			this.controller.abort(abortError);
		}
		const newController = new AbortController();
		this.controller = newController;
		return newController.signal;
	}
	cancelCeremony() {
		if (this.controller) {
			const abortError = /* @__PURE__ */ new Error("Manually cancelling existing WebAuthn API call");
			abortError.name = "AbortError";
			this.controller.abort(abortError);
			this.controller = void 0;
		}
	}
};
/**
* A service singleton to help ensure that only a single WebAuthn ceremony is active at a time.
*
* Users of **@simplewebauthn/browser** shouldn't typically need to use this, but it can help e.g.
* developers building projects that use client-side routing to better control the behavior of
* their UX in response to router navigation events.
*/
var WebAuthnAbortService = new BaseWebAuthnAbortService();
var attachments = ["cross-platform", "platform"];
/**
* If possible coerce a `string` value into a known `AuthenticatorAttachment`
*/
function toAuthenticatorAttachment(attachment) {
	if (!attachment) return;
	if (attachments.indexOf(attachment) < 0) return;
	return attachment;
}
/**
* Begin authenticator "registration" via WebAuthn attestation
*
* @param optionsJSON Output from **@simplewebauthn/server**'s `generateRegistrationOptions()`
* @param useAutoRegister (Optional) Try to silently create a passkey with the password manager that the user just signed in with. Defaults to `false`.
*/
async function startRegistration(options) {
	if (!options.optionsJSON && options.challenge) {
		console.warn("startRegistration() was not called correctly. It will try to continue with the provided options, but this call should be refactored to use the expected call structure instead. See https://simplewebauthn.dev/docs/packages/browser#typeerror-cannot-read-properties-of-undefined-reading-challenge for more information.");
		options = { optionsJSON: options };
	}
	const { optionsJSON, useAutoRegister = false } = options;
	if (!browserSupportsWebAuthn()) throw new Error("WebAuthn is not supported in this browser");
	const publicKey = {
		...optionsJSON,
		challenge: base64URLStringToBuffer(optionsJSON.challenge),
		user: {
			...optionsJSON.user,
			id: base64URLStringToBuffer(optionsJSON.user.id)
		},
		excludeCredentials: optionsJSON.excludeCredentials?.map(toPublicKeyCredentialDescriptor)
	};
	const createOptions = {};
	/**
	* Try to use conditional create to register a passkey for the user with the password manager
	* the user just used to authenticate with. The user won't be shown any prominent UI by the
	* browser.
	*/
	if (useAutoRegister) createOptions.mediation = "conditional";
	createOptions.publicKey = publicKey;
	createOptions.signal = WebAuthnAbortService.createNewAbortSignal();
	let credential;
	try {
		credential = await navigator.credentials.create(createOptions);
	} catch (err) {
		throw identifyRegistrationError({
			error: err,
			options: createOptions
		});
	}
	if (!credential) throw new Error("Registration was not completed");
	const { id, rawId, response, type } = credential;
	let transports = void 0;
	if (typeof response.getTransports === "function") transports = response.getTransports();
	let responsePublicKeyAlgorithm = void 0;
	if (typeof response.getPublicKeyAlgorithm === "function") try {
		responsePublicKeyAlgorithm = response.getPublicKeyAlgorithm();
	} catch (error) {
		warnOnBrokenImplementation("getPublicKeyAlgorithm()", error);
	}
	let responsePublicKey = void 0;
	if (typeof response.getPublicKey === "function") try {
		const _publicKey = response.getPublicKey();
		if (_publicKey !== null) responsePublicKey = bufferToBase64URLString(_publicKey);
	} catch (error) {
		warnOnBrokenImplementation("getPublicKey()", error);
	}
	let responseAuthenticatorData;
	if (typeof response.getAuthenticatorData === "function") try {
		responseAuthenticatorData = bufferToBase64URLString(response.getAuthenticatorData());
	} catch (error) {
		warnOnBrokenImplementation("getAuthenticatorData()", error);
	}
	return {
		id,
		rawId: bufferToBase64URLString(rawId),
		response: {
			attestationObject: bufferToBase64URLString(response.attestationObject),
			clientDataJSON: bufferToBase64URLString(response.clientDataJSON),
			transports,
			publicKeyAlgorithm: responsePublicKeyAlgorithm,
			publicKey: responsePublicKey,
			authenticatorData: responseAuthenticatorData
		},
		type,
		clientExtensionResults: credential.getClientExtensionResults(),
		authenticatorAttachment: toAuthenticatorAttachment(credential.authenticatorAttachment)
	};
}
/**
* Visibly warn when we detect an issue related to a passkey provider intercepting WebAuthn API
* calls
*/
function warnOnBrokenImplementation(methodName, cause) {
	console.warn(`The browser extension that intercepted this WebAuthn API call incorrectly implemented ${methodName}. You should report this error to them.\n`, cause);
}
/**
* Determine if the browser supports conditional UI, so that WebAuthn credentials can
* be shown to the user in the browser's typical password autofill popup.
*/
function browserSupportsWebAuthnAutofill() {
	if (!browserSupportsWebAuthn()) return _browserSupportsWebAuthnAutofillInternals.stubThis(new Promise((resolve) => resolve(false)));
	/**
	* I don't like the `as unknown` here but there's a `declare var PublicKeyCredential` in
	* TS' DOM lib that's making it difficult for me to just go `as PublicKeyCredentialFuture` as I
	* want. I think I'm fine with this for now since it's _supposed_ to be temporary, until TS types
	* have a chance to catch up.
	*/
	const globalPublicKeyCredential = globalThis.PublicKeyCredential;
	if (globalPublicKeyCredential?.isConditionalMediationAvailable === void 0) return _browserSupportsWebAuthnAutofillInternals.stubThis(new Promise((resolve) => resolve(false)));
	return _browserSupportsWebAuthnAutofillInternals.stubThis(globalPublicKeyCredential.isConditionalMediationAvailable());
}
var _browserSupportsWebAuthnAutofillInternals = { stubThis: (value) => value };
/**
* Attempt to intuit _why_ an error was raised after calling `navigator.credentials.get()`
*/
function identifyAuthenticationError({ error, options }) {
	const { publicKey } = options;
	if (!publicKey) throw Error("options was missing required publicKey property");
	if (error.name === "AbortError") {
		if (options.signal instanceof AbortSignal) return new WebAuthnError({
			message: "Authentication ceremony was sent an abort signal",
			code: "ERROR_CEREMONY_ABORTED",
			cause: error
		});
	} else if (error.name === "NotAllowedError")
 /**
	* Pass the error directly through. Platforms are overloading this error beyond what the spec
	* defines and we don't want to overwrite potentially useful error messages.
	*/
	return new WebAuthnError({
		message: error.message,
		code: "ERROR_PASSTHROUGH_SEE_CAUSE_PROPERTY",
		cause: error
	});
	else if (error.name === "SecurityError") {
		const effectiveDomain = globalThis.location.hostname;
		if (!isValidDomain(effectiveDomain)) return new WebAuthnError({
			message: `${globalThis.location.hostname} is an invalid domain`,
			code: "ERROR_INVALID_DOMAIN",
			cause: error
		});
		else if (publicKey.rpId !== effectiveDomain) return new WebAuthnError({
			message: `The RP ID "${publicKey.rpId}" is invalid for this domain`,
			code: "ERROR_INVALID_RP_ID",
			cause: error
		});
	} else if (error.name === "UnknownError") return new WebAuthnError({
		message: "The authenticator was unable to process the specified options, or could not create a new assertion signature",
		code: "ERROR_AUTHENTICATOR_GENERAL_ERROR",
		cause: error
	});
	return error;
}
/**
* Begin authenticator "login" via WebAuthn assertion
*
* @param optionsJSON Output from **@simplewebauthn/server**'s `generateAuthenticationOptions()`
* @param useBrowserAutofill (Optional) Initialize conditional UI to enable logging in via browser autofill prompts. Defaults to `false`.
* @param verifyBrowserAutofillInput (Optional) Ensure a suitable `<input>` element is present when `useBrowserAutofill` is `true`. Defaults to `true`.
*/
async function startAuthentication(options) {
	if (!options.optionsJSON && options.challenge) {
		console.warn("startAuthentication() was not called correctly. It will try to continue with the provided options, but this call should be refactored to use the expected call structure instead. See https://simplewebauthn.dev/docs/packages/browser#typeerror-cannot-read-properties-of-undefined-reading-challenge for more information.");
		options = { optionsJSON: options };
	}
	const { optionsJSON, useBrowserAutofill = false, verifyBrowserAutofillInput = true } = options;
	if (!browserSupportsWebAuthn()) throw new Error("WebAuthn is not supported in this browser");
	let allowCredentials;
	if (optionsJSON.allowCredentials?.length !== 0) allowCredentials = optionsJSON.allowCredentials?.map(toPublicKeyCredentialDescriptor);
	const publicKey = {
		...optionsJSON,
		challenge: base64URLStringToBuffer(optionsJSON.challenge),
		allowCredentials
	};
	const getOptions = {};
	/**
	* Set up the page to prompt the user to select a credential for authentication via the browser's
	* input autofill mechanism.
	*/
	if (useBrowserAutofill) {
		if (!await browserSupportsWebAuthnAutofill()) throw Error("Browser does not support WebAuthn autofill");
		if (document.querySelectorAll("input[autocomplete$='webauthn']").length < 1 && verifyBrowserAutofillInput) throw Error("No <input> with \"webauthn\" as the only or last value in its `autocomplete` attribute was detected");
		getOptions.mediation = "conditional";
		publicKey.allowCredentials = [];
	}
	getOptions.publicKey = publicKey;
	getOptions.signal = WebAuthnAbortService.createNewAbortSignal();
	let credential;
	try {
		credential = await navigator.credentials.get(getOptions);
	} catch (err) {
		throw identifyAuthenticationError({
			error: err,
			options: getOptions
		});
	}
	if (!credential) throw new Error("Authentication was not completed");
	const { id, rawId, response, type } = credential;
	let userHandle = void 0;
	if (response.userHandle) userHandle = bufferToBase64URLString(response.userHandle);
	return {
		id,
		rawId: bufferToBase64URLString(rawId),
		response: {
			authenticatorData: bufferToBase64URLString(response.authenticatorData),
			clientDataJSON: bufferToBase64URLString(response.clientDataJSON),
			signature: bufferToBase64URLString(response.signature),
			userHandle
		},
		type,
		clientExtensionResults: credential.getClientExtensionResults(),
		authenticatorAttachment: toAuthenticatorAttachment(credential.authenticatorAttachment)
	};
}
var a = class extends Error {
	constructor(e, t) {
		super(e), this.name = "PasskeyError", t && "cause" in t && (this.cause = t.cause);
	}
};
var o = class extends a {
	constructor(e) {
		super("Passkeys are not supported in this browser.", e), this.name = "NotSupportedError";
	}
};
var s = class extends a {
	constructor(e) {
		super("The passkey operation was cancelled.", e), this.name = "UserCancelledError";
	}
};
var c = class extends a {
	constructor(e) {
		super("This device is already registered as a passkey.", e), this.name = "PasskeyExistsError";
	}
};
var l = class extends a {
	constructor(e, t) {
		super(e), this.name = "ServerError", this.status = t;
	}
};
var u = class extends a {
	constructor(e, t) {
		super(`Passkeys can't be used on ${e ?? "this domain"}. For local development, use localhost.`, t), this.name = "InvalidDomainError";
	}
};
var d = class extends a {
	constructor(e, t, n) {
		super(t ? `The passkey request was redirected to ${e} instead of returning JSON.` : `The passkey request to ${e} did not return JSON.`, n), this.name = "UnexpectedResponseError", this.url = e, this.redirected = t;
	}
};
var f = (e) => {
	if (e instanceof a) return e;
	if (!(e instanceof Error)) return new a("An unknown error occurred.", { cause: e });
	if (p(e)) return new u(h(), { cause: e });
	switch (e.name) {
		case "NotAllowedError": return new s({ cause: e });
		case "InvalidStateError": return new c({ cause: e });
		case "NotSupportedError": return new o({ cause: e });
		default: return new a(e.message, { cause: e });
	}
};
var p = (e) => m(e) === "ERROR_INVALID_DOMAIN";
var m = (e) => "code" in e && typeof e.code == "string" ? e.code : void 0;
var h = () => typeof globalThis.location?.hostname == "string" && globalThis.location.hostname.length > 0 ? globalThis.location.hostname : void 0;
var g = {};
var _ = (e) => {
	g = {
		...g,
		...e,
		fetch: {
			...g.fetch,
			...e.fetch,
			headers: {
				...g.fetch?.headers,
				...e.fetch?.headers
			}
		}
	};
};
var v = () => typeof document > "u" ? null : y() || b();
var y = () => {
	let e = document.querySelector("meta[name=\"csrf-token\"]");
	if (!e) return null;
	let t = e.getAttribute("content");
	return t ? {
		header: "X-CSRF-TOKEN",
		value: t
	} : null;
};
var b = () => {
	let e = document.cookie.split("; ").find((e) => e.startsWith("XSRF-TOKEN="));
	if (!e) return null;
	let t = e.slice(11);
	return t ? {
		header: "X-XSRF-TOKEN",
		value: decodeURIComponent(t)
	} : null;
};
var x = async (e) => {
	let t = await fetch(e, {
		method: "GET",
		headers: {
			Accept: "application/json",
			...g.fetch?.headers
		},
		credentials: g.fetch?.credentials ?? "same-origin"
	});
	return t.ok || await w(t), C(t);
};
var S = async (e, t) => {
	let n = v(), r = {
		"Content-Type": "application/json",
		Accept: "application/json",
		...g.fetch?.headers
	};
	n && (r[n.header] = n.value);
	let i = await fetch(e, {
		method: "POST",
		headers: r,
		credentials: g.fetch?.credentials ?? "same-origin",
		body: JSON.stringify(t)
	});
	return i.ok || await w(i), C(i);
};
var C = async (e) => {
	try {
		return await e.json();
	} catch (t) {
		throw new d(e.url, e.redirected, { cause: t });
	}
};
var w = async (e) => {
	let t = `Request failed with status ${e.status}`;
	try {
		let n = await e.json();
		n && typeof n == "object" && "message" in n && typeof n.message == "string" && (t = n.message);
	} catch {}
	throw new l(t, e.status);
};
var T = (e) => (typeof e == "function" ? e() : e) ?? !1;
var E = {
	registerOptions: "/user/passkeys/options",
	registerStore: "/user/passkeys",
	verifyOptions: "/passkeys/login/options",
	verifySubmit: "/passkeys/login"
};
var D = {
	configure(e) {
		_(e);
	},
	isSupported() {
		return browserSupportsWebAuthn();
	},
	async isAutofillSupported() {
		return browserSupportsWebAuthnAutofill();
	},
	async register(e) {
		if (!this.isSupported()) throw new o();
		this.cancel();
		try {
			let t = O(e, {
				options: E.registerOptions,
				submit: E.registerStore
			}), { options: n } = await x(t.optionsRoute), r = await startRegistration({ optionsJSON: n }), a = {
				name: e.name,
				credential: r
			};
			return await S(t.submitRoute, a);
		} catch (e) {
			throw f(e);
		}
	},
	async verify(e = {}) {
		if (!this.isSupported()) throw new o();
		this.cancel();
		try {
			let t = O(e, {
				options: E.verifyOptions,
				submit: E.verifySubmit
			}), { options: n } = await x(t.optionsRoute), i = {
				credential: await startAuthentication({ optionsJSON: n }),
				remember: T(e.remember)
			};
			return await S(t.submitRoute, i);
		} catch (e) {
			throw f(e);
		}
	},
	async autofill(e = {}) {
		if (this.isSupported() && await this.isAutofillSupported()) try {
			let t = O(e, {
				options: E.verifyOptions,
				submit: E.verifySubmit
			}), { options: n } = await x(t.optionsRoute), i = {
				credential: await startAuthentication({
					optionsJSON: n,
					useBrowserAutofill: !0
				}),
				remember: T(e.remember)
			};
			return await S(t.submitRoute, i);
		} catch (e) {
			if (e instanceof Error && ["AbortError", "NotAllowedError"].includes(e.name)) return;
			throw f(e);
		}
	},
	cancel() {
		WebAuthnAbortService.cancelCeremony();
	}
};
var O = (e, t) => ({
	optionsRoute: e.routes?.options ?? t.options,
	submitRoute: e.routes?.submit ?? t.submit
});
// resources/js/passkeys.ts
var started = /* @__PURE__ */ new WeakSet();
var busy = false;
function routesOf(element) {
	return {
		options: element.dataset.identityPasskeyOptions ?? "",
		submit: element.dataset.identityPasskeySubmit ?? ""
	};
}
function rememberOf(element) {
	return () => {
		const id = element.dataset.identityPasskeyRemember;
		const box = id === void 0 ? null : document.getElementById(id);
		return box instanceof HTMLInputElement && box.checked;
	};
}
function failed(button, shown) {
	const alert = (button.closest("[data-identity-passkey-scope]") ?? button.parentElement)?.querySelector("[data-identity-passkey-error]");
	if (alert !== null && alert !== void 0) {
		alert.hidden = !shown;
		if (shown) alert.focus();
	}
}
function proceed(button, answer) {
	const form = button.closest("[data-identity-go]");
	const target = answer.redirect ?? form?.dataset.identityGo ?? "/";
	let url;
	try {
		url = new URL(target, window.location.href);
	} catch {
		url = new URL("/", window.location.href);
	}
	if (url.origin !== window.location.origin) url = new URL("/", window.location.href);
	if (button.dataset.identityPasskey === "confirm" && window.Livewire?.navigate !== void 0) window.Livewire.navigate(url.href);
	else window.location.assign(url.href);
}
async function autofill() {
	const button = document.querySelector("[data-identity-passkey=\"login\"]");
	const field = document.querySelector("input[autocomplete~=\"webauthn\"]");
	if (button === null || field === null || started.has(field) || !D.isSupported()) return;
	started.add(field);
	if (!await D.isAutofillSupported()) return;
	const answer = await D.autofill({
		routes: routesOf(button),
		remember: rememberOf(button)
	}).catch(() => void 0);
	if (answer !== void 0) proceed(button, answer);
}
async function register(button) {
	if (busy) return;
	if (!D.isSupported()) {
		for (const notice of document.querySelectorAll("[data-identity-passkey-unsupported]")) notice.hidden = false;
		return;
	}
	const field = document.querySelector(button.dataset.identityPasskeyNameField ?? "");
	const name = (field?.value ?? "").trim();
	failed(button, false);
	if (name === "") {
		failed(button, true);
		field?.focus();
		return;
	}
	busy = true;
	try {
		await D.register({
			name,
			routes: routesOf(button)
		});
		window.Livewire?.dispatch?.("identity-passkey-added");
		failed(button, false);
	} catch (error) {
		if (!(error instanceof Error) || error.name !== "UserCancelledError") failed(button, true);
	} finally {
		busy = false;
	}
}
async function press(button) {
	if (busy) return;
	busy = true;
	failed(button, false);
	try {
		proceed(button, await D.verify({
			routes: routesOf(button),
			remember: rememberOf(button)
		}));
	} catch (error) {
		if (!(error instanceof Error) || error.name !== "UserCancelledError") failed(button, true);
		document.querySelectorAll("input[autocomplete~=\"webauthn\"]").forEach((field) => started.delete(field));
		autofill();
	} finally {
		busy = false;
	}
}
function show$1() {
	if (!D.isSupported()) {
		for (const notice of document.querySelectorAll("[data-identity-passkey-unsupported]")) notice.hidden = false;
		return;
	}
	for (const button of document.querySelectorAll("[data-identity-passkey]")) button.hidden = false;
	autofill();
}
document.addEventListener("click", (event) => {
	const button = event.target?.closest("[data-identity-passkey]");
	if (button !== null && button !== void 0) {
		event.preventDefault();
		button.dataset.identityPasskey === "register" ? register(button) : press(button);
	}
});
document.addEventListener("livewire:navigating", () => D.cancel());
document.addEventListener("livewire:navigated", show$1);
if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", show$1);
else show$1();
// resources/js/identity.ts
var BUSY = [
	"data-studeo-loading",
	"aria-busy",
	"aria-disabled"
];
var DEFAULT_DEBOUNCE = 300;
var submitting = /* @__PURE__ */ new WeakSet();
var latest = /* @__PURE__ */ new WeakMap();
var timers = /* @__PURE__ */ new WeakMap();
function submitButtons(form) {
	return Array.from(form.querySelectorAll("button[type=\"submit\"]"));
}
function setBusy(form) {
	submitting.add(form);
	for (const button of submitButtons(form)) {
		button.setAttribute("data-studeo-loading", "");
		button.setAttribute("aria-busy", "true");
		button.setAttribute("aria-disabled", "true");
	}
}
function reset(form) {
	submitting.delete(form);
	for (const button of submitButtons(form)) for (const name of BUSY) button.removeAttribute(name);
}
function outcome(form, name, seconds) {
	for (const element of form.querySelectorAll("[data-identity-outcome]")) {
		const shown = element.dataset.identityOutcome === name;
		element.hidden = !shown;
		if (shown) {
			const template = element.dataset.identityTemplate;
			if (template !== void 0) element.querySelector("[data-identity-outcome-text]")?.replaceChildren(template.replace(":seconds", String(seconds ?? "")));
			element.focus();
		}
	}
}
function fail(form, messages, fields) {
	const summary = form.querySelector("[data-identity-error-summary]");
	const list = form.querySelector("[data-identity-error-list]");
	for (const input of form.querySelectorAll("input[name]")) if (fields.includes(input.name)) input.setAttribute("aria-invalid", "true");
	else input.removeAttribute("aria-invalid");
	if (summary === null || list === null) return;
	list.replaceChildren(...messages.map((message) => {
		const item = document.createElement("li");
		item.textContent = message;
		return item;
	}));
	summary.hidden = messages.length === 0;
	if (messages.length > 0) summary.focus();
}
function go(form, target) {
	const url = new URL(target, window.location.href);
	if (url.origin !== window.location.origin) {
		HTMLFormElement.prototype.submit.call(form);
		return;
	}
	if (window.Livewire?.navigate !== void 0) window.Livewire.navigate(url.href);
	else window.location.assign(url.href);
}
async function send(form) {
	let response;
	outcome(form, null);
	fail(form, [], []);
	try {
		response = await fetch(form.action, {
			method: "POST",
			body: new FormData(form),
			headers: {
				Accept: "application/json",
				"X-Requested-With": "XMLHttpRequest"
			},
			credentials: "same-origin",
			redirect: "manual"
		});
	} catch {
		HTMLFormElement.prototype.submit.call(form);
		return;
	}
	if (response.status === 201 && form.closest("dialog[data-identity-confirm-dialog]") !== null) {
		form.closest("dialog")?.close("confirmed");
		form.reset();
		reset(form);
		return;
	} else if (response.status === 201 && form.dataset.identityGo !== void 0) {
		go(form, form.dataset.identityGo);
		return;
	} else if (response.status === 200 || response.status === 202) outcome(form, "sent");
	else if (response.status === 422) {
		const errors = (await response.json().catch(() => ({}))).errors ?? {};
		fail(form, Object.values(errors).flat(), Object.keys(errors));
	} else if (response.status === 429) outcome(form, "throttled", Number(response.headers.get("Retry-After") ?? 60));
	else if (response.status === 204 || response.type === "opaqueredirect") {
		window.location.reload();
		return;
	} else {
		HTMLFormElement.prototype.submit.call(form);
		return;
	}
	reset(form);
}
function onSubmit(event) {
	const submitted = event.target?.closest("form");
	if (submitted !== null && submitted !== void 0) for (const block of submitted.querySelectorAll("[data-identity-live]")) window.clearTimeout(timers.get(block));
	const form = event.target?.closest("form[data-identity-form]");
	if (form === null || form === void 0) return;
	if (submitting.has(form)) {
		event.preventDefault();
		return;
	}
	setBusy(form);
	if (form.hasAttribute("data-identity-enhance")) {
		event.preventDefault();
		send(form);
	}
}
function show(block, input, state, answer) {
	let bad = false;
	for (const paragraph of block.querySelectorAll("[data-identity-state]")) {
		const shown = paragraph.dataset.identityState === state;
		paragraph.setAttribute("aria-hidden", shown ? "false" : "true");
		if (shown) {
			bad = paragraph.hasAttribute("data-identity-bad");
			const template = paragraph.dataset.identityTemplate;
			if (template !== void 0) paragraph.textContent = template.replace(":seconds", String(answer?.retry ?? ""));
		}
	}
	for (const item of block.querySelectorAll("[data-identity-rule]")) {
		const met = answer?.met?.[item.dataset.identityRule ?? ""] === true;
		const mark = item.querySelector("[data-identity-mark]");
		const status = item.querySelector("[data-identity-status]");
		item.toggleAttribute("data-identity-met", met);
		if (mark !== null) mark.textContent = met ? "✓" : "○";
		if (status !== null) status.textContent = (met ? item.dataset.identityMetText : item.dataset.identityUnmetText) ?? "";
	}
	if (bad) input.setAttribute("aria-invalid", "true");
	else input.removeAttribute("aria-invalid");
}
async function check(block, event) {
	const input = block.querySelector("input");
	if (input === null) return;
	const value = input.value;
	const needs = block.dataset.identityNeeds;
	const sameAs = block.dataset.identitySameAs;
	const request = (latest.get(block) ?? 0) + 1;
	latest.set(block, request);
	if (value === "" || event?.type === "input" && needs !== void 0 && !value.includes(needs)) {
		show(block, input, null);
		return;
	}
	if (sameAs !== void 0) {
		const other = document.getElementById(sameAs);
		show(block, input, other !== null && other.value === value ? "match" : "mismatch");
		return;
	}
	const id = block.closest("[wire\\:id]")?.getAttribute("wire:id");
	const component = id === null || id === void 0 ? void 0 : window.Livewire?.find(id);
	let answer;
	if (component === void 0) {
		show(block, input, null);
		return;
	}
	try {
		answer = await component.call(block.dataset.identityLive ?? "", value);
	} catch {
		show(block, input, null);
		return;
	}
	if (request === latest.get(block)) show(block, input, answer.state, answer);
}
function schedule(block, event) {
	window.clearTimeout(timers.get(block));
	timers.set(block, window.setTimeout(() => void check(block, event), Number(block.dataset.identityDebounce ?? DEFAULT_DEBOUNCE)));
}
function onInput(event) {
	const own = event.target?.closest("[data-identity-live]");
	if (own !== null && own !== void 0 && own.dataset.identitySameAs === void 0) schedule(own, event);
	for (const block of document.querySelectorAll("[data-identity-live][data-identity-same-as]")) schedule(block, event);
}
function onFocusOut(event) {
	const block = event.target?.closest("[data-identity-live]");
	if (block === null || block === void 0) return;
	window.clearTimeout(timers.get(block));
	const related = event.relatedTarget;
	const confirming = document.querySelector("dialog[data-identity-confirm-dialog]")?.open === true;
	const toConfirm = related instanceof Element && related.closest("dialog[data-identity-confirm-dialog]") !== null;
	const toSubmit = related instanceof HTMLButtonElement && related.type === "submit" && related.form === block.closest("form");
	if (confirming || toConfirm || toSubmit) return;
	check(block, event);
}
/**
* A button with `data-identity-copy="<selector>"` copies the text of that element to the clipboard (one line for each item of a list) and says so for two
* seconds: its label (`data-identity-copy-label`) shows the text of `data-identity-copied-label`.
*/
function onCopy(event) {
	const button = event.target?.closest("[data-identity-copy]");
	const source = button ? document.querySelector(button.dataset.identityCopy ?? "") : null;
	if (!button || !source) return;
	const items = [...source.querySelectorAll("li")].map((item) => (item.textContent ?? "").trim());
	const text = items.length > 0 ? items.join("\n") : (source.textContent ?? "").trim();
	navigator.clipboard.writeText(text).then(() => said(button));
}
/**
* A button with `data-identity-open="<selector>"` opens the dialog that it names as a modal (the dialog of blade-ui is made a modal only when it is
* open from the start, so a page that opens one later does it with `showModal`).
*/
function onOpen(event) {
	const button = event.target?.closest("[data-identity-open]");
	const dialog = button ? document.querySelector(button.dataset.identityOpen ?? "") : null;
	if (dialog && !dialog.open) dialog.showModal();
}
function said(button) {
	const label = button.querySelector("[data-identity-copy-label]");
	const original = label?.textContent ?? "";
	button.setAttribute("data-identity-copied", "");
	if (label && button.dataset.identityCopiedLabel) label.textContent = button.dataset.identityCopiedLabel;
	window.setTimeout(() => {
		button.removeAttribute("data-identity-copied");
		if (label) label.textContent = original;
	}, 2e3);
}
function onPageShown() {
	document.querySelector("form[data-identity-form] [data-identity-error-summary]:not([hidden])")?.focus();
}
var lastServer = Date.now();
var activeSince = false;
function touchServer() {
	lastServer = Date.now();
	activeSince = false;
}
function keeperSeconds(root, name) {
	return Number(root.dataset[name] ?? 0) * 1e3;
}
function ping(root) {
	touchServer();
	const id = root.querySelector("[wire\\:id]")?.getAttribute("wire:id");
	if (id !== null && id !== void 0) window.Livewire?.find(id)?.call("ping");
}
function keep() {
	const root = document.querySelector("[data-identity-keeper]");
	const dialog = document.querySelector("dialog[data-identity-session-warning]");
	if (root === null || dialog === null) return;
	const sinceServer = Date.now() - lastServer;
	const lifetime = keeperSeconds(root, "lifetime");
	if (dialog.open) {
		if (sinceServer >= lifetime) window.location.reload();
		return;
	}
	if (activeSince && sinceServer >= keeperSeconds(root, "interval")) {
		ping(root);
		return;
	}
	if (sinceServer >= lifetime - keeperSeconds(root, "warnBefore")) dialog.showModal();
}
function startKeeper() {
	for (const type of [
		"pointerdown",
		"pointermove",
		"keydown",
		"scroll"
	]) document.addEventListener(type, () => {
		activeSince = true;
	}, { passive: true });
	window.setInterval(keep, 250);
}
function onAvatarRemove(event) {
	const wrapper = event.target instanceof Element ? event.target.closest("[data-identity-avatar-remove]") : null;
	const method = wrapper?.dataset.identityAvatarRemove;
	const id = wrapper?.closest("[wire\\:id]")?.getAttribute("wire:id");
	if (method !== void 0 && method !== "" && id !== null && id !== void 0) window.Livewire?.find(id)?.call(method);
}
if (document.documentElement.dataset.identityScript === void 0) {
	document.documentElement.dataset.identityScript = "";
	document.addEventListener("submit", onSubmit);
	document.addEventListener("input", onInput);
	document.addEventListener("focusout", onFocusOut);
	document.addEventListener("click", onCopy);
	document.addEventListener("click", onOpen);
	document.addEventListener("studeo-avatar-upload-remove", onAvatarRemove);
	document.addEventListener("livewire:navigated", onPageShown);
	startKeeper();
	window.addEventListener("pageshow", (event) => {
		if (event.persisted) for (const form of document.querySelectorAll("form[data-identity-form]")) reset(form);
	});
	const intercept = () => {
		window.Livewire?.interceptRequest?.(({ request, onError, onSuccess }) => {
			onSuccess(touchServer);
			onError(({ response, preventDefault }) => {
				if (response.status !== 423) return;
				preventDefault();
				const dialog = document.querySelector("dialog[data-identity-confirm-dialog]");
				if (dialog === null) {
					window.location.reload();
					return;
				}
				for (const block of document.querySelectorAll("[data-identity-live]")) window.clearTimeout(timers.get(block));
				const stopped = Array.from(request.messages).flatMap((message) => Array.from(message.actions).map((action) => ({
					component: message.component,
					action
				})));
				dialog.addEventListener("close", () => {
					if (dialog.returnValue === "confirmed") for (const { component, action } of stopped) window.Livewire?.fireAction?.(component, action.name, action.params, action.metadata);
				}, { once: true });
				if (!dialog.open) {
					dialog.returnValue = "";
					dialog.showModal();
					dialog.querySelector("input[name=\"password\"]")?.focus();
				}
			});
		});
	};
	if (window.Livewire === void 0) document.addEventListener("livewire:init", intercept, { once: true });
	else intercept();
	if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", onPageShown);
	else onPageShown();
}
