(function(global, factory) {
	typeof exports === "object" && typeof module !== "undefined" ? factory(exports) : typeof define === "function" && define.amd ? define(["exports"], factory) : (global = typeof globalThis !== "undefined" ? globalThis : global || self, factory(global.TALLKit = {}));
})(this, function(exports) {
	Object.defineProperty(exports, Symbol.toStringTag, { value: "Module" });
	// \0rolldown/runtime.js
	var __defProp = Object.defineProperty;
	var __exportAll = (all, flags) => {
		let target = Object.setPrototypeOf({}, null);
		for (var name in all) __defProp(target, name, {
			get: all[name],
			enumerable: true
		});
		if (!(flags & 1)) __defProp(target, Symbol.toStringTag, { value: "Module" });
		return flags & 2 ? target : Object.preventExtensions(target);
	};
	// resources/js/utils/naming.js
	var PREFIX = "tallkit";
	function eventName(name) {
		return `${PREFIX}:${name}`;
	}
	function storageKey(...parts) {
		return parts.every((part) => part !== null && part !== void 0 && part !== "") ? [PREFIX, ...parts].join(".") : null;
	}
	function globalKey(name) {
		return `__${PREFIX}${name}`;
	}
	function dataKey(name) {
		return `data-${PREFIX}-${name}`;
	}
	function dataSelector(name, value) {
		return value !== null && value !== void 0 && value !== "" ? `[${dataKey(name)}="${CSS.escape(String(value))}"]` : `[${dataKey(name)}]`;
	}
	function queryData(root, name, value) {
		return root?.querySelector(dataSelector(name, value)) ?? null;
	}
	function queryAllData(root, name, value) {
		return Array.from(root?.querySelectorAll(dataSelector(name, value)) ?? []);
	}
	var encoder = new TextEncoder();
	function shortHash(value) {
		let hash = 0x811c9dc5;
		for (const byte of encoder.encode(String(value))) {
			hash ^= byte;
			hash = Math.imul(hash, 16777619);
		}
		return (hash >>> 0).toString(36).padStart(7, "0");
	}
	var asciiMap = new Map(Object.entries({
		a: "àáâãäåÀÁÂÃÄÅ",
		c: "çÇ",
		e: "èéêëÈÉÊË",
		i: "ìíîïÌÍÎÏ",
		n: "ñÑ",
		o: "òóôõöÒÓÔÕÖ",
		u: "ùúûüÙÚÛÜ",
		y: "ýÿÝ"
	}).flatMap(([ascii, chars]) => [...chars].map((char) => [char, ascii])));
	function slug(value) {
		return [...value].map((char) => asciiMap.get(char) ?? char).join("").replace(/[A-Z]/g, (char) => char.toLowerCase()).replace(/[^a-z0-9]+/g, "-").replace(/^-|-$/g, "");
	}
	var slugPart = (value) => value === "" || /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(value) ? value : slug(value);
	function idPart(value) {
		const text = String(value);
		const dashed = /[.[\]]/.test(text) ? text.replace(/[.[\]]+/g, "-").replace(/^-+|-+$/g, "") : text;
		const part = slugPart(dashed);
		return part !== "" && part === dashed ? part : [part, shortHash(text)].filter((piece) => piece !== "").join("-");
	}
	var randomPart = () => Math.random().toString(36).slice(2, 10).padEnd(8, "0");
	function joinId(prefix, name, suffix) {
		return [
			PREFIX,
			slugPart(String(prefix ?? "")),
			name,
			slugPart(String(suffix ?? ""))
		].filter((part) => part !== "").join("-");
	}
	function elementId(prefix, name, suffix) {
		return joinId(prefix, idPart(name), suffix);
	}
	function randomId(prefix, suffix) {
		return joinId(prefix, randomPart(), suffix);
	}
	// resources/js/utils/script-options.js
	var PAGE_OPTIONS = {
		timezone: "timezone",
		locale: "locale",
		decimalSeparator: "decimal-separator",
		thousandsSeparator: "thousands-separator"
	};
	var LEGACY_NAMES = { timezone: "data-timezone" };
	var ownOption = (script, name) => script?.getAttribute(dataKey(name)) ?? script?.getAttribute(`data-${name}`) ?? null;
	var tagOptions = null;
	var options = null;
	var names = (key) => [dataKey(PAGE_OPTIONS[key]), LEGACY_NAMES[key]].filter(Boolean);
	function read(script) {
		const tooltipJson = script?.getAttribute(dataKey("tooltip-defaults")) ?? ownOption(script, "tooltip");
		let tooltip = null;
		try {
			tooltip = tooltipJson ? JSON.parse(tooltipJson) : null;
		} catch {
			console.warn("[tallkit] The tooltip defaults on the script tag are not valid JSON.");
		}
		return {
			loadAlpine: ownOption(script, "load-alpine") !== "false",
			tooltip,
			...Object.fromEntries(Object.keys(PAGE_OPTIONS).map((key) => [key, names(key).map((name) => script?.getAttribute(name)).find((value) => value != null) ?? null]))
		};
	}
	function readPage(key) {
		for (const name of names(key)) {
			const value = globalThis.document?.querySelector?.(`script[${name}]`)?.getAttribute(name);
			if (value != null) return value;
		}
		return null;
	}
	function readScriptOptions(script) {
		const own = read(script);
		if (script) [tagOptions, options] = [own, null];
		return own;
	}
	function scriptOptions() {
		if (options) return options;
		const own = tagOptions ?? read(null);
		const missing = Object.keys(PAGE_OPTIONS).filter((key) => own[key] === null);
		return options = {
			...own,
			...Object.fromEntries(missing.map((key) => [key, readPage(key)]))
		};
	}
	// resources/js/utils/locale.js
	var canonicals = /* @__PURE__ */ new Map();
	function canonicalLocale(locale) {
		try {
			return Intl.getCanonicalLocales(String(locale).replaceAll("_", "-"))[0] ?? null;
		} catch {
			return null;
		}
	}
	function canonical(locale) {
		if (!canonicals.has(locale)) {
			const tag = canonicalLocale(locale);
			canonicals.set(locale, tag && Intl.NumberFormat.supportedLocalesOf(tag).length ? tag : null);
		}
		return canonicals.get(locale);
	}
	function resolveLocale(locale = null) {
		const page = scriptOptions().locale;
		return locale && canonical(locale) || page && canonical(page) || typeof document !== "undefined" && document.documentElement.lang && canonical(document.documentElement.lang) || typeof navigator !== "undefined" && navigator.language && canonical(navigator.language) || "en-US";
	}
	// resources/js/utils/number.js
	function toNumber(value, fallback = null) {
		const parsed = Number.parseFloat(value);
		return Number.isFinite(parsed) ? parsed : fallback;
	}
	function clamp(value, min, max) {
		return Math.max(min, Math.min(value, max));
	}
	function decimalPlaces(value) {
		const [, fraction = "", exponent = "0"] = /^-?\d*(?:\.(\d+))?(?:e([+-]?\d+))?$/i.exec(String(value)) ?? [];
		return Math.max(0, fraction.length - Number(exponent));
	}
	function stepNumber(value, { step = 1, min = null, max = null, direction = 1, times = 1 } = {}) {
		const size = toNumber(step) > 0 ? toNumber(step) : 1;
		const low = toNumber(min, -1e400);
		const high = toNumber(max, 1e400);
		const base = Number.isFinite(low) ? low : 0;
		const position = (toNumber(value, 0) - base) / size;
		const rounded = Math.round(position);
		const aligned = Math.abs(position - rounded) < 1e-9;
		const count = direction > 0 ? (aligned ? rounded : Math.floor(position)) + times : (aligned ? rounded : Math.ceil(position)) - times;
		const places = Math.max(decimalPlaces(size), decimalPlaces(base));
		return clamp(Number((base + count * size).toFixed(places)), low, high);
	}
	function configuredNumberSeparators() {
		const { decimalSeparator, thousandsSeparator } = scriptOptions();
		return {
			decimal: decimalSeparator,
			thousands: thousandsSeparator
		};
	}
	function numberSeparators(locale = resolveLocale()) {
		const { decimal, thousands } = configuredNumberSeparators();
		const own = localeSeparators(locale);
		return {
			decimal: decimal ?? own.decimal,
			thousands: thousands ?? own.thousands
		};
	}
	var numberFormatters = /* @__PURE__ */ new Map();
	function numberFormatter(locale, options = {}) {
		const key = `${locale ?? ""}|${JSON.stringify(options)}`;
		if (!numberFormatters.has(key)) numberFormatters.set(key, new Intl.NumberFormat(locale ?? void 0, options));
		return numberFormatters.get(key);
	}
	var separators = /* @__PURE__ */ new Map();
	function localeSeparators(locale) {
		if (!separators.has(locale)) {
			const parts = numberFormatter(locale).formatToParts(1000.1);
			separators.set(locale, {
				decimal: parts.find((part) => part.type === "decimal")?.value ?? ".",
				thousands: parts.find((part) => part.type === "group")?.value ?? ","
			});
		}
		return separators.get(locale);
	}
	function formatNumber(value, options = {}) {
		const format = numberFormatter(resolveLocale(), options);
		const { decimal, thousands } = configuredNumberSeparators();
		if (decimal === null && thousands === null) return format.format(value);
		return format.formatToParts(value).map((part) => part.type === "decimal" && decimal !== null ? decimal : part.type === "group" && thousands !== null ? thousands : part.value).join("");
	}
	function formatElapsed(total) {
		const seconds = Math.max(0, Math.floor(toNumber(total, 0)));
		const pad = (value) => String(value).padStart(2, "0");
		return `${pad(Math.floor(seconds / 3600))}:${pad(Math.floor(seconds % 3600 / 60))}:${pad(seconds % 60)}`;
	}
	// resources/js/utils/timer.js
	function toMilliseconds(value, fallback = 0) {
		const parsed = toNumber(value);
		if (parsed === null) return fallback;
		return Math.max(/\d\s*s$/i.test(String(value).trim()) ? parsed * 1e3 : parsed, 0);
	}
	function startTimeout(callback, milliseconds, defaultMilliseconds = 500) {
		return setTimeout(callback, toMilliseconds(milliseconds, defaultMilliseconds));
	}
	function startInterval(callback, milliseconds, defaultMilliseconds = 500) {
		return setInterval(callback, toMilliseconds(milliseconds, defaultMilliseconds));
	}
	function debounce(callback, delay = 300) {
		let timeout;
		const debounced = (...args) => {
			clearTimeout(timeout);
			timeout = setTimeout(() => callback(...args), delay);
		};
		debounced.cancel = () => clearTimeout(timeout);
		return debounced;
	}
	function readingDuration(title = "", message = "") {
		const text = `${title} ${message}`.trim();
		const min = 3e3;
		const max = 9e3;
		let time = 1e3 + ((title?.length ?? 0) * 1.2 + (message?.length ?? 0) * 1.6) / 16 * 1e3;
		const lines = text.split("\n").length;
		time += lines * 300;
		return clamp(time, min, max);
	}
	var secondListeners = /* @__PURE__ */ new Set();
	var secondTimer = null;
	function everySecond(callback) {
		secondListeners.add(callback);
		secondTimer ??= setInterval(() => secondListeners.forEach((listener) => listener()), 1e3);
		return () => {
			secondListeners.delete(callback);
			if (!secondListeners.size) {
				clearInterval(secondTimer);
				secondTimer = null;
			}
		};
	}
	// resources/js/utils/animation.js
	function prefersReducedMotion() {
		return window.matchMedia?.("(prefers-reduced-motion: reduce)").matches ?? false;
	}
	function transitionDuration(element) {
		const style = window.getComputedStyle(element);
		const durations = style.transitionDuration.split(",");
		const delays = style.transitionDelay.split(",");
		return durations.reduce((max, duration, index) => {
			const delay = delays[index] ?? delays[delays.length - 1] ?? "0s";
			return Math.max(max, toMilliseconds(duration) + toMilliseconds(delay));
		}, 0);
	}
	function waitTransitionEnd(el, timeout, margin, callback) {
		let fallbackId = null;
		const onTransitionEnd = (event) => {
			if (event.target === el) finish();
		};
		const stop = () => {
			clearTimeout(fallbackId);
			el.removeEventListener("transitionend", onTransitionEnd);
		};
		const finish = () => {
			stop();
			callback();
		};
		el.addEventListener("transitionend", onTransitionEnd);
		fallbackId = setTimeout(finish, timeout + margin);
		return stop;
	}
	function afterTransition(el, callback) {
		let stopWaiting = null;
		let frameId = requestAnimationFrame(() => {
			frameId = null;
			const timeout = transitionDuration(el);
			if (timeout === 0) return callback();
			stopWaiting = waitTransitionEnd(el, timeout, 50, callback);
		});
		return () => {
			if (frameId !== null) cancelAnimationFrame(frameId);
			stopWaiting?.();
		};
	}
	function runTransition(el, options = {}) {
		const applyClasses = (remove = [], add = []) => {
			if (remove.length) el.classList.remove(...remove);
			if (add.length) el.classList.add(...add);
		};
		const timeout = transitionDuration(el);
		if (prefersReducedMotion() || timeout === 0) {
			applyClasses(options.from, options.to);
			options.start?.();
			options.finish?.();
			options.onDone?.();
			return () => {};
		}
		applyClasses(options.to, options.from);
		options.start?.();
		let frameId = requestAnimationFrame(() => {
			frameId = null;
			el.offsetHeight;
			applyClasses(options.from, options.to);
			options.finish?.();
		});
		const cancelFrame = () => {
			if (frameId !== null) cancelAnimationFrame(frameId);
			frameId = null;
		};
		const stopWaiting = waitTransitionEnd(el, timeout, Math.max(timeout * .1, 50), () => {
			cancelFrame();
			options.onDone?.();
		});
		return () => {
			cancelFrame();
			stopWaiting();
		};
	}
	function fadeOut(el, options = {}) {
		return runTransition(el, {
			from: ["opacity-100"],
			to: ["opacity-0"],
			...options
		});
	}
	function collapse(el, options = {}) {
		const style = window.getComputedStyle(el);
		const height = el.offsetHeight;
		const marginTop = style.marginTop;
		const marginBottom = style.marginBottom;
		const paddingTop = style.paddingTop;
		const paddingBottom = style.paddingBottom;
		el.style.height = `${height}px`;
		el.style.overflow = "hidden";
		el.style.marginTop = marginTop;
		el.style.marginBottom = marginBottom;
		el.style.paddingTop = paddingTop;
		el.style.paddingBottom = paddingBottom;
		el.style.opacity = "1";
		el.offsetHeight;
		return runTransition(el, {
			...options,
			start() {
				el.style.willChange = "height, margin, padding, opacity";
				options.start?.();
			},
			finish() {
				el.style.height = "0px";
				el.style.marginTop = "0px";
				el.style.marginBottom = "0px";
				el.style.paddingTop = "0px";
				el.style.paddingBottom = "0px";
				el.style.opacity = "0";
				options.finish?.();
			},
			onDone() {
				el.style.removeProperty("height");
				el.style.removeProperty("overflow");
				el.style.removeProperty("margin-top");
				el.style.removeProperty("margin-bottom");
				el.style.removeProperty("padding-top");
				el.style.removeProperty("padding-bottom");
				el.style.removeProperty("opacity");
				el.style.removeProperty("will-change");
				options.onDone?.();
			}
		});
	}
	// resources/js/utils/announce.js
	var regions$1 = {};
	var pending$1 = {};
	var timers = {};
	function announce(text, priority = "polite") {
		if (!text || typeof document === "undefined") return;
		let region = regions$1[priority];
		const host = [...document.querySelectorAll("dialog:modal")].pop() ?? document.body;
		if (!region) {
			region = regions$1[priority] = document.createElement("div");
			region.setAttribute("aria-live", priority);
			region.setAttribute("aria-atomic", "true");
			region.setAttribute(dataKey("announcer"), priority);
			region.style.cssText = "position:absolute;width:1px;height:1px;margin:-1px;padding:0;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0";
		}
		if (region.parentNode !== host) host.appendChild(region);
		pending$1[priority] = [...pending$1[priority] ?? [], String(text)];
		region.textContent = "";
		clearTimeout(timers[priority]);
		timers[priority] = setTimeout(() => {
			const parts = pending$1[priority];
			region.textContent = parts.length > 1 ? parts.map((part) => /[.!?…]$/.test(part) ? part : `${part}.`).join(" ") : parts[0];
			pending$1[priority] = [];
		}, 50);
	}
	// resources/js/utils/assets.js
	var scripts = /* @__PURE__ */ new Map();
	var pageNonce = () => document.querySelector("script[nonce]")?.nonce || null;
	async function loadScript(src, { integrity, crossorigin } = {}) {
		if (Array.isArray(src)) return src.reduce((p, s, i) => p.then(async (events) => [...events, await loadScript(s, {
			integrity: [].concat(integrity)[i],
			crossorigin
		})]), Promise.resolve([]));
		if (scripts.has(src)) return scripts.get(src);
		const promise = new Promise((resolve, reject) => {
			const existing = findElement("script", "src", src);
			if (existing) {
				waitForExisting(existing, resolve, (e) => {
					scripts.delete(src);
					reject(e);
				});
				return;
			}
			const script = document.createElement("script");
			const nonce = pageNonce();
			script.src = src;
			if (integrity) script.integrity = integrity;
			if (integrity || crossorigin) script.crossOrigin = crossorigin ?? "anonymous";
			if (nonce) script.nonce = nonce;
			script.onload = resolve;
			script.onerror = (e) => {
				scripts.delete(src);
				script.remove();
				reject(new Error(`Failed to load ${src}`, { cause: e }));
			};
			document.head.appendChild(script);
		});
		scripts.set(src, promise);
		return promise;
	}
	async function loadRemoteAssets(check, scriptSrc, styleHref, extra = {}) {
		if (!check() || [].concat(scriptSrc).some((src) => scripts.has(src))) {
			await Promise.all([loadScript(scriptSrc), styleHref && loadStyle(styleHref)]);
			if (!check()) throw new Error(`${[].concat(scriptSrc).join(", ")} loaded without defining the library`);
		}
		await Promise.all([loadScript(extra.scripts ?? []), loadStyle(extra.styles ?? [])]);
	}
	var modules = /* @__PURE__ */ new Map();
	async function loadRemoteModule(src) {
		if (Array.isArray(src)) return Promise.all(src.map((s) => loadRemoteModule(s)));
		if (modules.has(src)) return modules.get(src);
		const promise = import(
			/* @vite-ignore */
			src
).catch((e) => {
			modules.delete(src);
			throw e;
		});
		modules.set(src, promise);
		return promise;
	}
	var styles = /* @__PURE__ */ new Map();
	async function loadStyle(href, { integrity, crossorigin } = {}) {
		if (Array.isArray(href)) return Promise.all(href.map((s, i) => loadStyle(s, {
			integrity: [].concat(integrity)[i],
			crossorigin
		})));
		if (styles.has(href)) return styles.get(href);
		const promise = new Promise((resolve, reject) => {
			const existing = findElement("link[rel=\"stylesheet\"]", "href", href);
			if (existing) {
				waitForExisting(existing, resolve, (e) => {
					styles.delete(href);
					reject(e);
				});
				return;
			}
			const link = document.createElement("link");
			const nonce = pageNonce();
			link.rel = "stylesheet";
			link.href = href;
			if (integrity) link.integrity = integrity;
			if (integrity || crossorigin) link.crossOrigin = crossorigin ?? "anonymous";
			if (nonce) link.nonce = nonce;
			link.onload = resolve;
			link.onerror = (e) => {
				styles.delete(href);
				link.remove();
				reject(new Error(`Failed to load ${href}`, { cause: e }));
			};
			document.head.appendChild(link);
		});
		styles.set(href, promise);
		return promise;
	}
	function findElement(selector, attribute, value) {
		return Array.from(document.querySelectorAll(selector)).find((el) => el.getAttribute(attribute) === value) ?? null;
	}
	function waitForExisting(el, resolve, reject) {
		if (document.readyState === "complete") {
			resolve(new Event("load"));
			return;
		}
		const done = (event) => {
			el.removeEventListener("load", done);
			el.removeEventListener("error", fail);
			window.removeEventListener("load", done);
			resolve(event);
		};
		const fail = (event) => {
			el.removeEventListener("load", done);
			el.removeEventListener("error", fail);
			window.removeEventListener("load", done);
			reject(event);
		};
		el.addEventListener("load", done);
		el.addEventListener("error", fail);
		window.addEventListener("load", done);
	}
	// resources/js/utils/bind.js
	function bind(el, bindings) {
		const elements = el instanceof Element ? [el] : el;
		Array.from(elements ?? []).filter((element) => element instanceof Element).forEach((element, index) => {
			window.Alpine.bind(element, typeof bindings === "function" ? bindings(element, index) : bindings);
		});
	}
	// resources/js/utils/object.js
	var isPlainObject = (value) => value !== null && typeof value === "object" && [Object.prototype, null].includes(Object.getPrototypeOf(value));
	function mergeOptions(base, extra) {
		if (!isPlainObject(base) || !isPlainObject(extra)) return extra === void 0 ? base : extra;
		const merged = { ...base };
		for (const [key, value] of Object.entries(extra)) merged[key] = key in merged ? mergeOptions(merged[key], value) : value;
		return merged;
	}
	// resources/js/utils/storage.js
	var STORAGES = {
		local: "localStorage",
		session: "sessionStorage"
	};
	function getBrowserStorage(type = "local") {
		try {
			return STORAGES[type] ? window[STORAGES[type]] : null;
		} catch {
			return null;
		}
	}
	function browserStorage(type = "local") {
		const store = () => getBrowserStorage(type);
		const getText = (key, fallback = null) => {
			const s = store();
			if (!key || !s) return fallback;
			try {
				return s.getItem(key) ?? fallback;
			} catch {
				return fallback;
			}
		};
		const setText = (key, text) => {
			const s = store();
			if (!key || !s) return false;
			try {
				s.setItem(key, String(text));
				return true;
			} catch {
				return false;
			}
		};
		const remove = (key) => {
			const s = store();
			if (!key || !s) return;
			try {
				s.removeItem(key);
			} catch {}
		};
		const get = (key, fallback = null) => {
			const text = getText(key);
			if (text === null) return fallback;
			try {
				return JSON.parse(text);
			} catch {
				return fallback;
			}
		};
		const set = (key, value) => {
			try {
				return setText(key, JSON.stringify(value));
			} catch {
				return false;
			}
		};
		const getPart = (key, part, fallback = null) => {
			const stored = get(key);
			return isPlainObject(stored) && part in stored ? stored[part] : fallback;
		};
		const setPart = (key, part, value) => {
			const stored = get(key);
			return set(key, {
				...isPlainObject(stored) ? stored : {},
				[part]: value
			});
		};
		const removePart = (key, part) => {
			const stored = get(key);
			if (!isPlainObject(stored) || !(part in stored)) return;
			const { [part]: removed, ...rest } = stored;
			if (Object.keys(rest).length) set(key, rest);
			else remove(key);
		};
		const keys = (prefix = "") => {
			const s = store();
			if (!s) return [];
			try {
				return Array.from({ length: s.length }, (_, index) => s.key(index)).filter((key) => key?.startsWith(prefix));
			} catch {
				return [];
			}
		};
		return {
			getText,
			setText,
			remove,
			get,
			set,
			getPart,
			setPart,
			removePart,
			keys
		};
	}
	var local = browserStorage("local");
	var storedText = local.getText;
	var setStoredText = local.setText;
	var getStoredPart = local.getPart;
	var setStoredPart = local.setPart;
	var removeStoredPart = local.removePart;
	// resources/js/utils/cache.js
	function createCache(name, { ttl = 36e5, persist = true, storage = "local" } = {}) {
		const memory = /* @__PURE__ */ new Map();
		const store = persist ? browserStorage(storage) : null;
		const isFresh = (entry) => entry !== null && typeof entry === "object" && Date.now() <= entry.exp;
		return {
			getStorageKey(key) {
				return storageKey("cache", name, key);
			},
			get(key) {
				const mem = memory.get(key);
				if (mem) {
					if (isFresh(mem)) return mem.data;
					memory.delete(key);
				}
				if (!store) return null;
				const stored = store.get(this.getStorageKey(key));
				if (stored === null) return null;
				if (!isFresh(stored)) {
					store.remove(this.getStorageKey(key));
					return null;
				}
				memory.set(key, stored);
				return stored.data;
			},
			set(key, data) {
				const entry = {
					data,
					exp: Date.now() + ttl
				};
				memory.set(key, entry);
				if (store) {
					this.prune();
					store.set(this.getStorageKey(key), entry);
				}
			},
			prune() {
				if (!store) return;
				for (const key of store.keys(`${storageKey("cache", name)}.`)) if (!isFresh(store.get(key))) store.remove(key);
			}
		};
	}
	// resources/js/utils/string.js
	function parseCommaList(value) {
		if (!value) return [];
		if (Array.isArray(value)) return value.filter(Boolean);
		return String(value).split(",").map((v) => v.trim()).filter(Boolean);
	}
	function escapeHtml(str) {
		if (str == null) return "";
		return String(str).replace(/[&<>"']/g, (char) => ({
			"&": "&amp;",
			"<": "&lt;",
			">": "&gt;",
			"\"": "&quot;",
			"'": "&#39;"
		})[char]);
	}
	function safeUrl(url) {
		if (url === null || url === void 0 || String(url).trim() === "") return null;
		try {
			const { protocol } = new URL(String(url), window.location.href);
			return protocol === "http:" || protocol === "https:" ? String(url) : null;
		} catch {
			return null;
		}
	}
	var ucfirst = (value) => {
		const [first = "", ...rest] = value;
		return first.toUpperCase() + rest.join("");
	};
	var escapeRegExp = (value) => value.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
	function format$1(text, values = {}) {
		if (text == null) return "";
		const replace = {};
		for (const [key, raw] of Object.entries(values ?? {})) {
			const value = raw == null ? "" : String(raw);
			replace[`:${ucfirst(key)}`] = ucfirst(value);
			replace[`:${key.toUpperCase()}`] = value.toUpperCase();
			replace[`:${key}`] = value;
		}
		const keys = Object.keys(replace).sort((a, b) => b.length - a.length);
		return keys.length ? String(text).replace(new RegExp(keys.map(escapeRegExp).join("|"), "g"), (match) => replace[match]) : String(text);
	}
	// resources/js/utils/choice.js
	var condition = /^\s*[{[]\s*([-?\d|*,.]*)\s*[}\]](.*)$/s;
	var categories = [
		"zero",
		"one",
		"two",
		"few",
		"many",
		"other"
	];
	function matches(range, number) {
		if (range.includes(",")) {
			const [from, to] = range.split(",", 2);
			if (to === "*" && number >= Number(from) || from === "*" && number <= Number(to)) return true;
			if (number >= Number(from) && number <= Number(to)) return true;
		}
		return range !== "" && Number(range) === number;
	}
	var plurals = /* @__PURE__ */ new Map();
	function pluralRules(locale) {
		const key = resolveLocale(locale);
		if (!plurals.has(key)) {
			const rules = new Intl.PluralRules(key);
			const used = rules.resolvedOptions().pluralCategories;
			plurals.set(key, {
				rules,
				order: categories.filter((category) => used.includes(category))
			});
		}
		return plurals.get(key);
	}
	function pluralIndex(number, locale) {
		const { rules, order } = pluralRules(locale);
		return order.indexOf(rules.select(Math.abs(number)));
	}
	function choice(text, count, values = {}, locale = null) {
		if (text == null) return "";
		const number = Number(count);
		const segments = String(text).split("|");
		let line = segments.map((segment) => segment.match(condition)).find((match) => match && matches(match[1], number))?.[2].trim();
		if (line === void 0) {
			const forms = segments.map((segment) => segment.replace(condition, "$2"));
			line = forms.length === 1 ? forms[0] : forms[Math.min(pluralIndex(number, locale), forms.length - 1)];
		}
		return format$1(line, {
			count,
			...values
		});
	}
	// resources/js/utils/clipboard.js
	async function copyText(value, anchor) {
		const text = String(value);
		try {
			if (navigator.clipboard?.writeText) {
				await navigator.clipboard.writeText(text);
				return true;
			}
		} catch {}
		const active = document.activeElement;
		const area = document.createElement("textarea");
		area.value = text;
		area.setAttribute("readonly", "");
		area.setAttribute("aria-hidden", "true");
		area.tabIndex = -1;
		Object.assign(area.style, {
			position: "fixed",
			top: "0",
			left: "0",
			opacity: "0",
			pointerEvents: "none"
		});
		(anchor?.parentElement ?? document.body).appendChild(area);
		area.focus({ preventScroll: true });
		area.select();
		area.setSelectionRange(0, text.length);
		try {
			return document.execCommand("copy");
		} catch {
			return false;
		} finally {
			area.remove();
			active?.focus?.({ preventScroll: true });
		}
	}
	// resources/js/utils/color.js
	var HEX_RE = /^#([0-9a-f]{3}|[0-9a-f]{4}|[0-9a-f]{6}|[0-9a-f]{8})$/i;
	var RGB_RE = /^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*(?:,\s*([\d.]+%?)\s*)?\)$/i;
	var HSL_RE = /^hsla?\(\s*([\d.]+)\s*,\s*([\d.]+)%\s*,\s*([\d.]+)%\s*(?:,\s*([\d.]+%?)\s*)?\)$/i;
	function clamp255(value) {
		return clamp(Math.round(Number(value)), 0, 255);
	}
	function clampAlpha(value) {
		return clamp(Number.isFinite(value) ? value : 1, 0, 1);
	}
	function roundAlpha(value) {
		return parseFloat(clampAlpha(value).toFixed(2));
	}
	function parseAlpha(value) {
		if (value === void 0) return 1;
		return clampAlpha(value.endsWith("%") ? parseFloat(value) / 100 : parseFloat(value));
	}
	function hexToRgba(hex) {
		const short = hex.length === 3 || hex.length === 4;
		const r = short ? hex[0] + hex[0] : hex.slice(0, 2);
		const g = short ? hex[1] + hex[1] : hex.slice(2, 4);
		const b = short ? hex[2] + hex[2] : hex.slice(4, 6);
		const a = short ? hex.length === 4 ? hex[3] + hex[3] : null : hex.length === 8 ? hex.slice(6, 8) : null;
		return {
			r: parseInt(r, 16),
			g: parseInt(g, 16),
			b: parseInt(b, 16),
			a: a === null ? 1 : parseInt(a, 16) / 255
		};
	}
	function hslToRgb(h, s, l) {
		h = (h % 360 + 360) % 360;
		s = clampAlpha(s / 100);
		l = clampAlpha(l / 100);
		const c = (1 - Math.abs(2 * l - 1)) * s;
		const x = c * (1 - Math.abs(h / 60 % 2 - 1));
		const m = l - c / 2;
		const [r, g, b] = h < 60 ? [
			c,
			x,
			0
		] : h < 120 ? [
			x,
			c,
			0
		] : h < 180 ? [
			0,
			c,
			x
		] : h < 240 ? [
			0,
			x,
			c
		] : h < 300 ? [
			x,
			0,
			c
		] : [
			c,
			0,
			x
		];
		return {
			r: Math.round((r + m) * 255),
			g: Math.round((g + m) * 255),
			b: Math.round((b + m) * 255)
		};
	}
	function rgbToHsl(r, g, b) {
		r /= 255;
		g /= 255;
		b /= 255;
		const max = Math.max(r, g, b);
		const min = Math.min(r, g, b);
		const l = (max + min) / 2;
		const d = max - min;
		let h = 0;
		let s = 0;
		if (d !== 0) {
			s = d / (1 - Math.abs(2 * l - 1));
			switch (max) {
				case r:
					h = (g - b) / d % 6;
					break;
				case g:
					h = (b - r) / d + 2;
					break;
				default: h = (r - g) / d + 4;
			}
			h = Math.round(h * 60);
			if (h < 0) h += 360;
		}
		return [
			h,
			Math.round(s * 100),
			Math.round(l * 100)
		];
	}
	function toHex({ r, g, b, a }, includeAlpha) {
		const hex = [
			r,
			g,
			b
		].map((v) => clamp255(v).toString(16).padStart(2, "0")).join("");
		if (!includeAlpha) return `#${hex}`;
		return `#${hex}${Math.round(clampAlpha(a) * 255).toString(16).padStart(2, "0")}`;
	}
	function parseColor(input) {
		if (typeof input !== "string") return null;
		const value = input.trim();
		if (!value) return null;
		let m;
		if (m = value.match(HEX_RE)) return hexToRgba(m[1].toLowerCase());
		if (m = value.match(RGB_RE)) return {
			r: clamp255(m[1]),
			g: clamp255(m[2]),
			b: clamp255(m[3]),
			a: parseAlpha(m[4])
		};
		if (m = value.match(HSL_RE)) {
			const { r, g, b } = hslToRgb(parseFloat(m[1]), parseFloat(m[2]), parseFloat(m[3]));
			return {
				r,
				g,
				b,
				a: parseAlpha(m[4])
			};
		}
		return parseCssColor(value);
	}
	var CONTEXTUAL = /^(currentColor|inherit|initial|unset|revert|revert-layer)$|var\(|env\(|attr\(/i;
	var pixel = null;
	function parseCssColor(value) {
		if (CONTEXTUAL.test(value) || typeof document === "undefined" || !window.CSS?.supports?.("color", value)) return null;
		try {
			pixel ??= document.createElement("canvas").getContext("2d", { willReadFrequently: true });
			if (!pixel) return null;
			pixel.fillStyle = "#000";
			pixel.fillStyle = value;
			const onBlack = pixel.fillStyle;
			pixel.fillStyle = "#fff";
			pixel.fillStyle = value;
			if (pixel.fillStyle !== onBlack) return null;
			pixel.clearRect(0, 0, 1, 1);
			pixel.fillRect(0, 0, 1, 1);
			const [r, g, b, alpha] = pixel.getImageData(0, 0, 1, 1).data;
			return {
				r,
				g,
				b,
				a: roundAlpha(alpha / 255)
			};
		} catch {
			return null;
		}
	}
	function formatColor({ r, g, b, a = 1 }, format = "hex") {
		const alpha = clampAlpha(a);
		switch (format) {
			case "hexa": return toHex({
				r,
				g,
				b,
				a: alpha
			}, true);
			case "rgb": return `rgb(${clamp255(r)}, ${clamp255(g)}, ${clamp255(b)})`;
			case "rgba": return `rgba(${clamp255(r)}, ${clamp255(g)}, ${clamp255(b)}, ${roundAlpha(alpha)})`;
			case "hsl": {
				const [h, s, l] = rgbToHsl(r, g, b);
				return `hsl(${h}, ${s}%, ${l}%)`;
			}
			case "hsla": {
				const [h, s, l] = rgbToHsl(r, g, b);
				return `hsla(${h}, ${s}%, ${l}%, ${roundAlpha(alpha)})`;
			}
			default: return toHex({
				r,
				g,
				b
			}, false);
		}
	}
	function normalizeColor(input, format = "hex") {
		const hsl = format.startsWith("hsl") && typeof input === "string" ? input.trim().match(HSL_RE) : null;
		if (hsl) {
			const h = (parseFloat(hsl[1]) % 360 + 360) % 360;
			const s = clamp(parseFloat(hsl[2]), 0, 100);
			const l = clamp(parseFloat(hsl[3]), 0, 100);
			return format === "hsla" ? `hsla(${h}, ${s}%, ${l}%, ${roundAlpha(parseAlpha(hsl[4]))})` : `hsl(${h}, ${s}%, ${l}%)`;
		}
		const parsed = parseColor(input);
		return parsed ? formatColor(parsed, format) : null;
	}
	// resources/js/utils/color-scheme.js
	var isDarkMode = () => document.documentElement.classList.contains("dark");
	function isDarkAt(el) {
		const value = el ? getComputedStyle(el).getPropertyValue("--tallkit-dark").trim() : "";
		return value === "" ? isDarkMode() : value === "1";
	}
	function onColorSchemeChange(callback) {
		let dark = isDarkMode();
		const observer = new MutationObserver(() => {
			if (isDarkMode() === dark) return;
			dark = isDarkMode();
			callback(dark);
		});
		observer.observe(document.documentElement, {
			attributes: true,
			attributeFilter: ["class"]
		});
		return () => observer.disconnect();
	}
	var week_info_default = {
		cldr: "48.0",
		regions: {
			"AF": 6,
			"AG": 0,
			"AS": 0,
			"BD": 0,
			"BH": 6,
			"BR": 0,
			"BS": 0,
			"BT": 0,
			"BW": 0,
			"BZ": 0,
			"CA": 0,
			"CO": 0,
			"DJ": 6,
			"DM": 0,
			"DO": 0,
			"DZ": 6,
			"EG": 6,
			"ET": 0,
			"GT": 0,
			"GU": 0,
			"HK": 0,
			"HN": 0,
			"ID": 0,
			"IL": 0,
			"IN": 0,
			"IQ": 6,
			"IR": 6,
			"IS": 0,
			"JM": 0,
			"JO": 6,
			"JP": 0,
			"KE": 0,
			"KH": 0,
			"KR": 0,
			"KW": 6,
			"LA": 0,
			"LY": 6,
			"MH": 0,
			"MM": 0,
			"MO": 0,
			"MT": 0,
			"MV": 5,
			"MX": 0,
			"MZ": 0,
			"NI": 0,
			"NP": 0,
			"OM": 6,
			"PA": 0,
			"PE": 0,
			"PH": 0,
			"PK": 0,
			"PR": 0,
			"PT": 0,
			"PY": 0,
			"QA": 6,
			"SA": 0,
			"SD": 6,
			"SG": 0,
			"SV": 0,
			"SY": 6,
			"TH": 0,
			"TT": 0,
			"TW": 0,
			"UM": 0,
			"US": 0,
			"VE": 0,
			"VI": 0,
			"WS": 0,
			"YE": 0,
			"ZA": 0,
			"ZW": 0
		},
		languages: {
			"aa": 0,
			"ae": 6,
			"af": 0,
			"am": 0,
			"ar": 6,
			"as": 0,
			"bh": 0,
			"bn": 0,
			"ch": 0,
			"cr": 0,
			"dv": 5,
			"dz": 0,
			"en": 0,
			"fa": 6,
			"gn": 0,
			"gu": 0,
			"he": 0,
			"hi": 0,
			"id": 0,
			"ik": 0,
			"in": 0,
			"is": 0,
			"iu": 0,
			"iw": 0,
			"ja": 0,
			"jv": 0,
			"jw": 0,
			"ki": 0,
			"km": 0,
			"kn": 0,
			"ko": 0,
			"ks": 0,
			"lo": 0,
			"mh": 0,
			"ml": 0,
			"mr": 0,
			"mt": 0,
			"my": 0,
			"nd": 0,
			"ne": 0,
			"nr": 0,
			"nv": 0,
			"oj": 0,
			"om": 0,
			"or": 0,
			"pa": 0,
			"ps": 6,
			"pt": 0,
			"qu": 0,
			"sa": 0,
			"sd": 0,
			"sm": 0,
			"sn": 0,
			"ss": 0,
			"st": 0,
			"su": 0,
			"ta": 0,
			"te": 0,
			"th": 0,
			"ti": 0,
			"tl": 0,
			"tn": 0,
			"ts": 0,
			"ur": 0,
			"ve": 0,
			"xh": 0,
			"zu": 0
		}
	};
	// resources/js/utils/datetime.js
	var dateTimeFormatters = /* @__PURE__ */ new Map();
	function dateTimeFormatter(locale, options = {}, fallbackOptions = options) {
		const key = `${locale ?? ""}|${JSON.stringify(options)}`;
		if (!dateTimeFormatters.has(key)) {
			let formatter;
			try {
				formatter = new Intl.DateTimeFormat(locale ?? void 0, options);
			} catch (error) {
				if (fallbackOptions === null) throw error;
				formatter = new Intl.DateTimeFormat(void 0, fallbackOptions);
			}
			dateTimeFormatters.set(key, formatter);
		}
		return dateTimeFormatters.get(key);
	}
	function padDatePart(n) {
		return String(n).padStart(2, "0");
	}
	function formatIsoDate(date) {
		return `${String(date.getFullYear()).padStart(4, "0")}-${padDatePart(date.getMonth() + 1)}-${padDatePart(date.getDate())}`;
	}
	function inAppTimeZone(value) {
		const text = String(value ?? "").trim();
		if (!/^\d{4}-\d{2}-\d{2}[T\s]\d{2}:\d{2}.*(z|[+-]\d{2}:?\d{2})$/i.test(text)) return text;
		const timeZone = scriptOptions().timezone;
		if (!timeZone) return text;
		const date = new Date(text.replace(" ", "T").replace(/(\.\d{3})\d+/, "$1"));
		if (Number.isNaN(date.getTime())) return text;
		let parts;
		try {
			parts = Object.fromEntries(dateTimeFormatter("en-CA", {
				timeZone,
				year: "numeric",
				month: "2-digit",
				day: "2-digit",
				hour: "2-digit",
				minute: "2-digit",
				hourCycle: "h23"
			}, null).formatToParts(date).map((part) => [part.type, part.value]));
		} catch {
			return text;
		}
		return `${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}`;
	}
	function normalizeIsoDate(value) {
		const match = /^(\d{4})-(\d{2})-(\d{2})(?:$|[T\s])/.exec(inAppTimeZone(value));
		if (!match) return null;
		const [, y, m, d] = match.map(Number);
		const date = new Date(y, m - 1, d);
		if (date.getFullYear() !== y || date.getMonth() !== m - 1 || date.getDate() !== d) return null;
		return `${match[1]}-${match[2]}-${match[3]}`;
	}
	function parseIsoDate(iso) {
		iso = normalizeIsoDate(iso);
		if (!iso) return null;
		const [y, m, d] = iso.split("-").map(Number);
		return new Date(y, m - 1, d);
	}
	function startOfMonth(date) {
		return new Date(date.getFullYear(), date.getMonth(), 1);
	}
	function addMonths(date, n) {
		return new Date(date.getFullYear(), date.getMonth() + n, 1);
	}
	function endOfMonth(date) {
		return new Date(date.getFullYear(), date.getMonth() + 1, 0);
	}
	function startOfWeek(date, startDay = 0) {
		const offset = (date.getDay() - startDay + 7) % 7;
		return new Date(date.getFullYear(), date.getMonth(), date.getDate() - offset);
	}
	function addDays(iso, n) {
		const date = parseIsoDate(iso);
		date.setDate(date.getDate() + n);
		return formatIsoDate(date);
	}
	function isSameMonth(a, b) {
		return a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth();
	}
	function diffDays(isoA, isoB) {
		return Math.round((parseIsoDate(isoB) - parseIsoDate(isoA)) / 864e5);
	}
	function isoWeekNumber(date) {
		const d = new Date(Date.UTC(date.getFullYear(), date.getMonth(), date.getDate()));
		const dayNum = d.getUTCDay() || 7;
		d.setUTCDate(d.getUTCDate() + 4 - dayNum);
		const yearStart = new Date(Date.UTC(d.getUTCFullYear(), 0, 1));
		return Math.ceil(((d - yearStart) / 864e5 + 1) / 7);
	}
	function localeFirstDayOfWeek(locale = null) {
		const [language, ...subtags] = (locale && canonicalLocale(locale) || resolveLocale()).split("-");
		const region = subtags.find((subtag, index) => /^([a-z]{2}|\d{3})$/i.test(subtag) && !subtags.slice(0, index).some((part) => part.length === 1));
		return region ? week_info_default.regions[region.toUpperCase()] ?? 1 : week_info_default.languages[language.toLowerCase()] ?? 1;
	}
	var EDITABLE_DATE = {
		year: "numeric",
		month: "2-digit",
		day: "2-digit",
		calendar: "gregory",
		numberingSystem: "latn"
	};
	var dateOrders = /* @__PURE__ */ new Map();
	function localeDateOrder(locale) {
		if (dateOrders.has(locale)) return dateOrders.get(locale);
		let order = [
			"month",
			"day",
			"year"
		];
		try {
			const types = dateTimeFormatter(locale, EDITABLE_DATE, null).formatToParts(new Date(2e3, 0, 2)).filter((part) => [
				"day",
				"month",
				"year"
			].includes(part.type)).map((part) => part.type);
			if (types.length === 3) order = types;
		} catch {}
		dateOrders.set(locale, order);
		return order;
	}
	function formatTypedDate(iso, locale) {
		const date = parseIsoDate(iso);
		if (!date) return "";
		return dateTimeFormatter(locale, EDITABLE_DATE).format(date);
	}
	function typedDatePattern(locale, { day = "dd", month = "mm", year = "yyyy" } = {}) {
		const letters = {
			day,
			month,
			year
		};
		return dateTimeFormatter(locale, EDITABLE_DATE).formatToParts(new Date(2e3, 0, 2)).map((part) => letters[part.type] ?? part.value).join("");
	}
	function parseTypedDate(text, locale) {
		if (!text) return null;
		const digits = String(text).match(/\d+/g);
		if (!digits || digits.length < 3) return null;
		const order = /^\s*\d{4}\D/.test(String(text)) ? [
			"year",
			"month",
			"day"
		] : localeDateOrder(locale);
		const values = {};
		order.forEach((type, index) => {
			values[type] = digits[index];
		});
		if (!values.day || !values.month || !values.year) return null;
		const day = Number(values.day);
		const month = Number(values.month);
		let year = Number(values.year);
		if (values.year.length === 2) year += year < 70 ? 2e3 : 1900;
		const date = new Date(year, month - 1, day);
		if (date.getFullYear() !== year || date.getMonth() !== month - 1 || date.getDate() !== day) return null;
		return formatIsoDate(date);
	}
	function timeToMinutes(hhmm) {
		const [h, m] = hhmm.split(":").map(Number);
		return h * 60 + m;
	}
	function parseTypedTime(token) {
		let text = inAppTimeZone(token).toLowerCase().replace(/\./g, "");
		if (!text) return null;
		const dateTime = /^\d{4}-\d{2}-\d{2}[t ](.+)$/.exec(text);
		if (dateTime) text = dateTime[1].replace(/(z|[+-]\d{2}:?\d{2})$/, "");
		const match = /^(\d{1,2}):(\d{2})(?::\d{2}(?:\d+)?)?\s*(am|pm)?$/.exec(text) ?? /^(\d{1,2})h(\d{2})?$/.exec(text) ?? /^(\d{1,2})(\d{2})\s*(am|pm)?$/.exec(text) ?? /^(\d{1,2})()\s*(am|pm)$/.exec(text);
		if (!match) return null;
		let h = Number(match[1]);
		const m = Number(match[2] || 0);
		const meridiem = match[3];
		if (meridiem) {
			if (h < 1 || h > 12) return null;
			if (meridiem === "pm" && h < 12) h += 12;
			if (meridiem === "am" && h === 12) h = 0;
		}
		if (h > 23 || m > 59) return null;
		return `${padDatePart(h)}:${padDatePart(m)}`;
	}
	var RELATIVE_UNITS = [
		["year", 31557600],
		["month", 2629800],
		["week", 604800],
		["day", 86400],
		["hour", 3600],
		["minute", 60],
		["second", 1]
	];
	function relativeTimeParts(seconds) {
		const whole = Math.trunc(seconds);
		const size = Math.abs(whole);
		const [unit, length] = RELATIVE_UNITS.find(([, length]) => size >= length) ?? ["second", 1];
		const value = Math.floor(size / length);
		return {
			unit,
			value: whole < 0 ? value : -value || 0
		};
	}
	var relativeFormatters = /* @__PURE__ */ new Map();
	function formatRelativeTime(seconds, locale = null) {
		const { unit, value } = relativeTimeParts(seconds);
		const tag = resolveLocale(locale);
		const numeric = value === 0 ? "auto" : "always";
		const key = `${tag}|${numeric}`;
		if (!relativeFormatters.has(key)) relativeFormatters.set(key, new Intl.RelativeTimeFormat(tag, { numeric }));
		return relativeFormatters.get(key).format(value, unit);
	}
	// resources/js/utils/direction.js
	function isRtl(el = document.documentElement) {
		return el.dir === "rtl" || getComputedStyle(el).direction === "rtl";
	}
	// resources/js/utils/editorjs.js
	var KEPT_BLOCKS = ["code", "raw"];
	function sanitizeValue(value, sanitize, key = "") {
		if (typeof value === "string") {
			if (["embed", "source"].includes(key)) return /^https?:/i.test(value) ? value : "";
			if (/url$/i.test(key)) return /^(https?:|data:image\/)/i.test(value) ? value : "";
			return sanitize(value);
		}
		if (Array.isArray(value)) return value.map((item) => sanitizeValue(item, sanitize));
		if (value && typeof value === "object") return Object.fromEntries(Object.entries(value).map(([name, item]) => [name, sanitizeValue(item, sanitize, name)]));
		return value;
	}
	function hostOf(url) {
		try {
			return new URL(url).hostname;
		} catch {
			return null;
		}
	}
	function isServiceEmbed({ service, embed } = {}, services) {
		if (!embed) return false;
		if (!services) return true;
		const host = hostOf(services[service]?.embedUrl);
		return host !== null && hostOf(embed) === host;
	}
	function sanitizeEditorjsData(data, sanitize, services) {
		return {
			...data,
			blocks: data.blocks.map((block) => KEPT_BLOCKS.includes(block?.type) ? block : {
				...block,
				data: sanitizeValue(block?.data, sanitize)
			}).filter((block) => block.type !== "embed" || isServiceEmbed(block.data, services))
		};
	}
	// resources/js/utils/escape-key.js
	var handled = /* @__PURE__ */ new WeakMap();
	function isEscapeHandled(event, within = null) {
		const by = handled.get(event);
		if (!by) return false;
		return !(within && by.transient && within.contains(by.trigger));
	}
	var layers = [];
	function onEscape(event) {
		if (event.key !== "Escape" || event.isComposing) return;
		while (layers.length && layers[layers.length - 1].popoverElement?.isConnected === false) layers.pop();
		if (!layers.length) window.removeEventListener("keydown", onEscape, true);
		let top = layers[layers.length - 1];
		if (!top) return;
		for (let index = layers.length - 2; top.transient && index >= 0; index--) {
			top.close();
			top = layers[index];
		}
		handled.set(event, {
			transient: !!top.transient,
			trigger: top.ariaTrigger ?? null
		});
		const focusWasInside = top.popoverElement?.contains(document.activeElement);
		top.close();
		if (focusWasInside) top.ariaTrigger?.focus?.();
	}
	function pushEscapeLayer(layer) {
		removeEscapeLayer(layer);
		layers.push(layer);
		if (layers.length === 1) window.addEventListener("keydown", onEscape, true);
	}
	function removeEscapeLayer(layer) {
		const index = layers.indexOf(layer);
		if (index !== -1) layers.splice(index, 1);
		if (!layers.length) window.removeEventListener("keydown", onEscape, true);
	}
	// resources/js/utils/event.js
	function emit(el, name, detail = {}, { later = false, bubbles = false, cancelable = false } = {}) {
		if (!el) return null;
		const event = new CustomEvent(name, {
			detail,
			bubbles,
			cancelable
		});
		if (later) {
			queueMicrotask(() => el.dispatchEvent(event));
			return null;
		}
		el.dispatchEvent(event);
		return event;
	}
	function listenWhileConnected(root, target, type, handler, options = {}) {
		if (!target) return () => {};
		const controller = new AbortController();
		target.addEventListener(type, handler, {
			...options,
			signal: controller.signal
		});
		window.Alpine.onElRemoved(root, () => controller.abort());
		return () => controller.abort();
	}
	function onFormReset(root, form, callback) {
		return listenWhileConnected(root, form, "reset", () => setTimeout(() => {
			if (root.isConnected) callback();
		}));
	}
	// resources/js/utils/fetch.js
	async function fetchWithRetry(fn, { retries = 1, delay = 500, signal = null } = {}) {
		const failed = /* @__PURE__ */ new WeakSet();
		const request = (...args) => fetch(...args).catch((e) => {
			if (e instanceof TypeError) failed.add(e);
			throw e;
		});
		for (let attempt = 0;; attempt++) try {
			return await fn(request);
		} catch (e) {
			if (attempt >= retries || signal?.aborted || !(failed.has(e) || e?.name === "TimeoutError")) throw e;
			await new Promise((resolve, reject) => {
				const abort = () => {
					clearTimeout(timer);
					reject(signal.reason);
				};
				const timer = setTimeout(() => {
					signal?.removeEventListener("abort", abort);
					resolve();
				}, delay * (attempt + 1));
				signal?.addEventListener("abort", abort, { once: true });
			});
		}
	}
	function getCsrfToken() {
		const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
		return match ? decodeURIComponent(match[1]) : null;
	}
	function csrfHeaders(url) {
		if (new URL(url, window.location.href).origin !== window.location.origin) return {};
		const token = getCsrfToken();
		if (token) return { "X-XSRF-TOKEN": token };
		const meta = document.querySelector("meta[name=\"csrf-token\"]")?.content;
		return meta ? { "X-CSRF-TOKEN": meta } : {};
	}
	// resources/js/utils/file.js
	function formatFileSize(bytes, decimals = 1) {
		const units = [
			"B",
			"KB",
			"MB",
			"GB",
			"TB"
		];
		let exponent = bytes > 0 ? Math.min(Math.floor(Math.log(bytes) / Math.log(1024)), units.length - 1) : 0;
		if (exponent < units.length - 1 && Number((bytes / 1024 ** exponent).toFixed(exponent ? decimals : 0)) >= 1024) exponent++;
		return `${formatNumber(bytes > 0 ? bytes / Math.pow(1024, exponent) : 0, { maximumFractionDigits: exponent === 0 ? 0 : decimals })} ${units[exponent]}`;
	}
	function formatUploadSize(kilobytes) {
		const units = [
			"KB",
			"MB",
			"GB",
			"TB"
		];
		let size = kilobytes;
		let index = 0;
		for (; size / 1024 >= 1 && index < units.length - 1; index++) size /= 1024;
		size = size < 10 ? Math.floor(size * 10) / 10 : Math.floor(size);
		return `${formatNumber(size, { maximumFractionDigits: 1 })} ${units[index]}`;
	}
	function fileType(name, type, fileTypes = {}) {
		if (type?.startsWith("image/")) return "image";
		if (type?.startsWith("video/")) return "video";
		if (type?.startsWith("audio/")) return "audio";
		const extension = name?.includes(".") ? name.split(".").pop().toLowerCase() : "";
		return Object.keys(fileTypes).find((kind) => fileTypes[kind].includes(extension)) ?? "unknown";
	}
	async function readTextPrefix(response, maxBytes) {
		const decoder = new TextDecoder();
		const reader = response.body?.getReader();
		if (!reader) {
			const text = await response.text();
			return {
				text: text.slice(0, maxBytes),
				truncated: text.length > maxBytes
			};
		}
		let text = "";
		let read = 0;
		for (;;) {
			const { done, value } = await reader.read();
			if (done) return {
				text: text + decoder.decode(),
				truncated: false
			};
			const room = maxBytes - read;
			if (value.byteLength > room) {
				reader.cancel().catch(() => {});
				return {
					text: text + decoder.decode(value.subarray(0, room), { stream: true }),
					truncated: true
				};
			}
			read += value.byteLength;
			text += decoder.decode(value, { stream: true });
		}
	}
	// resources/js/utils/focus.js
	var FOCUSABLE = [
		"a[href]",
		"area[href]",
		"button:not(:disabled)",
		"input:not(:disabled):not([type=\"hidden\"])",
		"select:not(:disabled)",
		"textarea:not(:disabled)",
		"summary",
		"[tabindex]",
		"[contenteditable]:not([contenteditable=\"false\"])"
	].map((selector) => `${selector}:not([tabindex="-1"])`).join(",");
	function isRendered(el) {
		return el.getClientRects().length > 0;
	}
	function focusTargetOutside(el, { backward = false } = {}) {
		const candidates = Array.from((el.closest("dialog:modal") ?? document).querySelectorAll(FOCUSABLE)).filter((node) => !el.contains(node) && !node.closest("[hidden], [inert]") && isRendered(node));
		const following = () => candidates.find((node) => el.compareDocumentPosition(node) & Node.DOCUMENT_POSITION_FOLLOWING);
		const preceding = () => candidates.findLast((node) => el.compareDocumentPosition(node) & Node.DOCUMENT_POSITION_PRECEDING);
		return (backward ? preceding() ?? following() : following() ?? preceding()) ?? null;
	}
	function watchScrollRegion(el, label) {
		if (!el) return () => {};
		const mark = () => {
			const scrolls = el.scrollWidth > el.clientWidth;
			const own = el.hasAttribute(dataKey("scroll-region"));
			if (scrolls && !own && !el.hasAttribute("tabindex")) {
				el.setAttribute("tabindex", "0");
				el.setAttribute("role", "region");
				el.setAttribute("aria-label", label);
				el.setAttribute(dataKey("scroll-region"), "");
			} else if (!scrolls && own) [
				"tabindex",
				"role",
				"aria-label",
				dataKey("scroll-region")
			].forEach((name) => el.removeAttribute(name));
		};
		mark();
		window.addEventListener("resize", mark);
		return () => window.removeEventListener("resize", mark);
	}
	// resources/js/utils/shortcut.js
	var SYSTEM_MODIFIERS = [
		"mod",
		"ctrl",
		"cmd",
		"super",
		"meta",
		"alt"
	];
	function isApplePlatform(navigator = window.navigator) {
		const platform = navigator?.userAgentData?.platform || navigator?.platform || navigator?.userAgent || "";
		return /mac|iphone|ipad|ipod/i.test(platform);
	}
	function resolveShortcut(shortcut, apple = isApplePlatform()) {
		return String(shortcut ?? "").split(".").map((key) => key === "mod" ? apple ? "meta" : "ctrl" : key).join(".");
	}
	function hasSystemModifier(shortcut) {
		return String(shortcut ?? "").split(".").some((key) => SYSTEM_MODIFIERS.includes(key));
	}
	function markPlatform(root = document.documentElement) {
		root?.setAttribute(dataKey("platform"), isApplePlatform() ? "apple" : "other");
	}
	function isShortcut(value) {
		return typeof value === "string" && /^(?:(?:mod|ctrl|cmd|super|meta|alt|shift)\.)+[a-z0-9-]+$/.test(value);
	}
	var APPLE_KEYS = {
		enter: "↩",
		tab: "⇥",
		backspace: "⌫",
		delete: "⌦"
	};
	var OTHER_KEYS = {
		enter: "Enter",
		tab: "Tab",
		backspace: "Backspace",
		delete: "Del"
	};
	var KEYS$1 = {
		slash: "/",
		period: ".",
		comma: ",",
		equal: "=",
		minus: "-",
		underscore: "_",
		space: "Space",
		spacebar: "Space",
		esc: "Esc",
		escape: "Esc",
		up: "↑",
		"arrow-up": "↑",
		down: "↓",
		"arrow-down": "↓",
		left: "←",
		"arrow-left": "←",
		right: "→",
		"arrow-right": "→"
	};
	function shortcutKeys(shortcut, apple = isApplePlatform()) {
		const modifiers = /* @__PURE__ */ new Set();
		const keys = [];
		for (let key of String(shortcut ?? "").toLowerCase().split(".")) {
			key = key === "mod" ? apple ? "meta" : "ctrl" : key === "cmd" || key === "super" ? "meta" : key;
			if ([
				"ctrl",
				"alt",
				"shift",
				"meta"
			].includes(key)) modifiers.add(key);
			else if (key !== "") keys.push((apple ? APPLE_KEYS : OTHER_KEYS)[key] ?? KEYS$1[key] ?? (key.length === 1 ? key.toUpperCase() : key.replace(/-/g, " ").replace(/\b\w/g, (c) => c.toUpperCase())));
		}
		const names = apple ? {
			ctrl: "⌃",
			alt: "⌥",
			shift: "⇧",
			meta: "⌘"
		} : {
			ctrl: "Ctrl",
			alt: "Alt",
			shift: "Shift",
			meta: "Meta"
		};
		return [...Object.keys(names).filter((key) => modifiers.has(key)).map((key) => names[key]), ...keys].join(apple ? "" : " ");
	}
	function bindShortcut(el, shortcut, callback) {
		const typable = !hasSystemModifier(shortcut);
		bind(el, { [`@keydown.${resolveShortcut(shortcut)}.document`](event) {
			if (typable && isTypingIn(event.target)) return;
			if (callback(event) === false) return;
			event.preventDefault();
		} });
	}
	var NON_TEXT_INPUTS = [
		"checkbox",
		"radio",
		"button",
		"submit",
		"reset",
		"range",
		"color",
		"file",
		"image"
	];
	function isTypingIn(target) {
		if (!(target instanceof Element)) return false;
		if (target.isContentEditable || target.closest("[contenteditable]:not([contenteditable=\"false\"])")) return true;
		if (target.matches("textarea, select")) return true;
		return target.matches("input") && !NON_TEXT_INPUTS.includes(target.type);
	}
	// resources/js/utils/link.js
	function followLink(el, newTab = false) {
		if (!el?.href) return;
		if (newTab || el.target === "_blank") {
			window.open(el.href, "_blank", "noopener");
			return;
		}
		window.location.assign(el.href);
	}
	function linkTarget(e, apple = isApplePlatform()) {
		if (e.button !== 0 || apple && e.ctrlKey) return null;
		return e.ctrlKey || e.metaKey || e.shiftKey ? "_blank" : "_self";
	}
	function decode(text, plus = false) {
		const bytes = [];
		const raw = plus ? text.replace(/\+/g, " ") : text;
		for (let i = 0; i < raw.length; i++) if (raw[i] === "%" && /^[0-9a-f]{2}$/i.test(raw.slice(i + 1, i + 3))) {
			bytes.push(parseInt(raw.slice(i + 1, i + 3), 16));
			i += 2;
		} else bytes.push(...new TextEncoder().encode(raw[i]));
		return new TextDecoder().decode(new Uint8Array(bytes));
	}
	function trimPath(path) {
		return decode(path).replace(/^\/+|\/+$/g, "") || "/";
	}
	var isList = (value) => typeof value === "object" && value !== null;
	function nextIndex(list) {
		const indexes = Object.keys(list).filter((key) => /^(0|[1-9]\d*)$/.test(key));
		return String(indexes.length ? Math.max(...indexes.map(Number)) + 1 : 0);
	}
	function parseQuery$1(query) {
		const result = Object.create(null);
		for (const pair of query.split("&")) {
			const at = pair.indexOf("=");
			let name = decode(at < 0 ? pair : pair.slice(0, at), true).replace(/^ +/, "");
			const value = decode(at < 0 ? "" : pair.slice(at + 1), true);
			const open = name.indexOf("[");
			const keys = [];
			if (open < 0 || !name.includes("]", open)) keys.push(name.replace(/[ .[]/g, "_"));
			else {
				keys.push(name.slice(0, open).replace(/[ .]/g, "_"));
				name = name.slice(open);
				while (name.startsWith("[") && name.includes("]")) {
					const close = name.indexOf("]");
					keys.push(name.slice(1, close));
					name = name.slice(close + 1);
				}
			}
			if (keys[0] === "") continue;
			let target = result;
			keys.forEach((key, index) => {
				if (key === "" && index > 0) key = nextIndex(target);
				if (index === keys.length - 1) {
					target[key] = value;
					return;
				}
				if (!isList(target[key])) target[key] = Object.create(null);
				target = target[key];
			});
		}
		return result;
	}
	var NUMERIC = /^[ \t\n\r\v\f]*[+-]?(\d+(\.\d*)?|\.\d+)([eE][+-]?\d+)?[ \t\n\r\v\f]*$/;
	function looselyEqual(a, b) {
		if (isList(a) !== isList(b)) return false;
		if (!isList(a)) return a === b || NUMERIC.test(a) && NUMERIC.test(b) && Number(a) === Number(b);
		const keys = Object.keys(a);
		return keys.length === Object.keys(b).length && keys.every((key) => key in b && looselyEqual(a[key], b[key]));
	}
	function hrefParts(href, actual) {
		if (/^([a-z][a-z0-9+.-]*:)?\/\//i.test(href)) {
			const url = new URL(href, actual);
			return {
				hostname: url.hostname,
				path: url.pathname,
				query: url.search.slice(1)
			};
		}
		const [, path, query = ""] = href.match(/^(?:[a-z][a-z0-9+.-]*:)?([^?#]*)(?:\?([^#]*))?/i);
		return {
			hostname: null,
			path,
			query
		};
	}
	function isCurrentHref(href, exact = false, query = true, current = window.location.href) {
		if (!href || href.startsWith("#")) return false;
		let wanted, actual;
		try {
			actual = new URL(current);
			wanted = hrefParts(href, actual);
		} catch {
			return false;
		}
		if (wanted.hostname !== null && wanted.hostname.toLowerCase() !== actual.hostname.toLowerCase()) return false;
		if (wanted.path === "" && wanted.hostname === null) return false;
		const path = trimPath(wanted.path);
		const now = trimPath(actual.pathname);
		if (!(now === path || !exact && path !== "/" && now.startsWith(`${path}/`))) return false;
		if (query === false) return true;
		const actualValues = parseQuery$1(actual.search.slice(1));
		return Object.entries(parseQuery$1(wanted.query)).every(([key, value]) => isList(value) ? looselyEqual(value, actualValues[key] ?? null) : !isList(actualValues[key] ?? []) && actualValues[key] === value);
	}
	// resources/js/utils/livewire.js
	function hasLivewire() {
		return !!window.Livewire;
	}
	function onLivewireHook(name, handler) {
		const off = window.Livewire?.hook(name, handler);
		return typeof off === "function" ? off : () => {};
	}
	var onLivewireCommit = (handler) => onLivewireHook("commit", handler);
	var onLivewireMorphed = (handler) => onLivewireHook("morphed", handler);
	var onLivewireMorphUpdating = (handler) => onLivewireHook("morph.updating", handler);
	function onDocument(type, callback) {
		document.addEventListener(type, callback);
		return () => document.removeEventListener(type, callback);
	}
	var onLivewireNavigating = (callback) => onDocument("livewire:navigating", callback);
	var onLivewireNavigated = (callback) => onDocument("livewire:navigated", callback);
	var elementMorphs = /* @__PURE__ */ new WeakMap();
	var subtreeMorphs = /* @__PURE__ */ new WeakMap();
	var subtrees = 0;
	var runningMorphs = false;
	function runMorphs(args) {
		if (!args.toEl || !args.el?.getAttribute) return;
		elementMorphs.get(args.el)?.forEach((callback) => callback(args));
		if (!subtrees) return;
		for (let node = args.el; node; node = node.parentElement) subtreeMorphs.get(node)?.forEach((callback) => callback(args));
	}
	function registerMorph(registry, key, callback) {
		if (!runningMorphs && window.Livewire) {
			runningMorphs = true;
			onLivewireMorphUpdating(runMorphs);
		}
		let callbacks = registry.get(key);
		if (!callbacks) registry.set(key, callbacks = /* @__PURE__ */ new Set());
		callbacks.add(callback);
		return () => {
			callbacks.delete(callback);
			if (!callbacks.size && registry.get(key) === callbacks) registry.delete(key);
		};
	}
	var onElementMorph = (el, callback) => registerMorph(elementMorphs, el, callback);
	function onSubtreeMorph(root, callback) {
		const stop = registerMorph(subtreeMorphs, root, callback);
		let stopped = false;
		subtrees++;
		return () => {
			if (stopped) return;
			stopped = true;
			subtrees--;
			stop();
		};
	}
	function keepAttributes(names) {
		return ({ el, toEl }) => {
			if (!toEl.setAttribute) return;
			for (const name of typeof names === "function" ? names(el, toEl) : names) {
				const value = el.getAttribute(name);
				if (value !== null) toEl.setAttribute(name, value);
			}
		};
	}
	function keepAttributesOnMorph(elements, names) {
		const keep = keepAttributes(names);
		const stops = [elements].flat().filter(Boolean).map((el) => onElementMorph(el, keep));
		return () => stops.forEach((stop) => stop());
	}
	function keepAttributesInside(root, match, names) {
		const keep = keepAttributes(names);
		return onSubtreeMorph(root, (args) => {
			if (match(args.el)) keep(args);
		});
	}
	var idKeepers = /* @__PURE__ */ new WeakMap();
	var keepingIds = false;
	function incomingPath(root, node) {
		const path = [];
		for (let el = node; el !== root; el = el.parentElement) {
			if (!el?.parentElement) return null;
			path.unshift(el);
		}
		return path;
	}
	function incomingNode(root, toRoot, node, edge) {
		const path = incomingPath(root, node);
		if (!path) return null;
		let to = toRoot;
		for (const [depth, el] of path.entries()) {
			const parent = el.parentElement;
			if (depth === 0 && edge === "last") to = to.lastElementChild;
			else if (depth === 0 && edge === "first") to = to.firstElementChild;
			else {
				if (to.children.length !== parent.children.length) return null;
				to = to.children[Array.prototype.indexOf.call(parent.children, el)];
			}
			if (!to || to.tagName !== el.tagName) return null;
			if (depth === 0 && edge === "last" && !to.hasAttribute("popover")) return null;
		}
		return to;
	}
	function keepIds({ el, toEl }) {
		const nodes = idKeepers.get(el);
		if (!nodes || !toEl?.children) return;
		for (const [node, edge] of nodes()) {
			if (!node?.id || !el.contains(node)) continue;
			const incoming = node === el ? toEl : incomingNode(el, toEl, node, edge);
			if (!incoming || incoming.id || toEl.querySelector(`#${CSS.escape(node.id)}`)) continue;
			incoming.id = node.id;
		}
	}
	function keepIdsOnMorph(root, nodes) {
		if (!keepingIds && window.Livewire) {
			keepingIds = true;
			onLivewireMorphUpdating(keepIds);
		}
		idKeepers.set(root, nodes);
		return () => {
			if (idKeepers.get(root) === nodes) idKeepers.delete(root);
		};
	}
	var syncingCurrentLinks = false;
	function installCurrentLinkSync() {
		if (syncingCurrentLinks) return;
		syncingCurrentLinks = true;
		let navigating = false;
		onLivewireNavigating(() => navigating = true);
		onLivewireNavigated(() => {
			if (!navigating) return;
			for (const link of document.querySelectorAll(`[x-persist] a[href]${dataSelector("current")}`)) {
				const match = link.getAttribute(dataKey("current")).split(" ");
				if (isCurrentHref(link.getAttribute("href"), match.includes("exact"), !match.includes("path"))) {
					link.setAttribute("data-current", "");
					link.setAttribute("aria-current", "page");
				} else {
					link.removeAttribute("data-current");
					link.removeAttribute("aria-current");
				}
			}
		});
	}
	var syncingIgnoredFields = false;
	function installIgnoredFieldSync() {
		if (syncingIgnoredFields || !window.Livewire) return;
		syncingIgnoredFields = true;
		const attributes = [
			"aria-invalid",
			"data-invalid",
			"aria-describedby",
			"disabled",
			"readonly",
			"aria-readonly",
			"aria-required",
			dataKey("required-message")
		];
		onLivewireMorphUpdating(({ el, toEl }) => {
			if (!toEl?.querySelectorAll) return;
			const self = !el?.hasAttribute?.("wire:ignore");
			if (self && !(el?.hasAttribute?.("wire:ignore.self") && el.hasAttribute(dataKey("control")))) return;
			const pairs = [[el, toEl]];
			for (const to of self ? [] : toEl.querySelectorAll("[id]")) {
				const from = el.querySelector(`#${CSS.escape(to.id)}`);
				if (from) pairs.push([from, to]);
			}
			for (const [from, to] of pairs) for (const name of attributes) {
				let value = to.getAttribute(name);
				if (from._tallkitMarks?.keys.size && (name === "aria-invalid" || name === "data-invalid")) {
					if (name === "aria-invalid") from._tallkitMarks.server = value === "true";
					continue;
				}
				if (name === "aria-describedby") {
					const tips = (from.getAttribute(name) ?? "").split(" ").filter((id) => id && document.getElementById(id)?.closest(dataSelector("tooltip-descriptions")));
					if (tips.length) value = [.../* @__PURE__ */ new Set([...(value ?? "").split(" ").filter(Boolean), ...tips])].join(" ");
				}
				if (value === null) from.removeAttribute(name);
				else if (from.getAttribute(name) !== value) from.setAttribute(name, value);
			}
		});
	}
	// resources/js/utils/field.js
	function setFieldValue(el, value) {
		if (!el) return;
		el.value = value?.toString() ?? "";
		el.dispatchEvent(new Event("input", { bubbles: true }));
		el.dispatchEvent(new Event("change", { bubbles: true }));
	}
	function setFieldChecked(el, checked) {
		if (!el || el.checked === checked) return;
		el.checked = checked;
		el.dispatchEvent(new Event("input", { bubbles: true }));
		el.dispatchEvent(new Event("change", { bubbles: true }));
	}
	function findInField(el, childKey, ancestorKey = "field") {
		return queryData(el?.closest(dataSelector(ancestorKey)), childKey);
	}
	function findFieldInput(el) {
		return findInField(el, "input", "field-control");
	}
	var labelTargets = /* @__PURE__ */ new Map();
	function onLabelClick(e) {
		const label = e.target?.closest?.("label");
		const target = label?.htmlFor ? document.getElementById(label.htmlFor) : null;
		const focus = target && labelTargets.get(target);
		if (!focus) return;
		e.preventDefault();
		focus();
	}
	function focusLabelledTarget(label) {
		if (!label?.id) return false;
		for (const [target, focus] of labelTargets) if (target.getAttribute("aria-labelledby")?.split(/\s+/).includes(label.id)) {
			focus();
			return true;
		}
		return false;
	}
	function hasLabelFocus(target) {
		return labelTargets.has(target);
	}
	function focusOnLabelClick(target, focus) {
		if (!target?.id) return () => {};
		if (labelTargets.size === 0) document.addEventListener("click", onLabelClick);
		labelTargets.set(target, focus);
		return () => {
			labelTargets.delete(target);
			if (labelTargets.size === 0) document.removeEventListener("click", onLabelClick);
		};
	}
	function setValidityMessage(el, key, message) {
		if (!el?.setCustomValidity) return;
		const messages = el._tallkitValidity ??= {};
		if (message) messages[key] = message;
		else delete messages[key];
		el.setCustomValidity(messages.typed ?? Object.values(messages)[0] ?? "");
	}
	var keepingMarks = false;
	function keepMarksOnMorph() {
		if (keepingMarks || !window.Livewire) return;
		keepingMarks = true;
		onLivewireMorphUpdating(({ el, toEl }) => {
			const marks = el?._tallkitMarks;
			if (!marks?.keys.size || !toEl?.setAttribute) return;
			marks.server = toEl.getAttribute("aria-invalid") === "true";
			toEl.setAttribute("aria-invalid", "true");
			toEl.setAttribute("data-invalid", "");
		});
	}
	function markInvalid(el, key) {
		if (!el) return;
		el._tallkitMarks ??= {
			keys: /* @__PURE__ */ new Set(),
			server: el.getAttribute("aria-invalid") === "true"
		};
		el._tallkitMarks.keys.add(key);
		el.setAttribute("aria-invalid", "true");
		el.setAttribute("data-invalid", "");
		keepMarksOnMorph();
	}
	function unmarkInvalid(el, key) {
		const marks = el?._tallkitMarks;
		if (!marks?.keys.delete(key) || marks.keys.size) return;
		delete el._tallkitMarks;
		if (marks.server) return;
		el.removeAttribute("aria-invalid");
		el.removeAttribute("data-invalid");
	}
	function isClientInvalid(el) {
		return !!el?._tallkitMarks?.keys.size && !el._tallkitMarks.server;
	}
	function typedError(el, message) {
		if (!el) return;
		if (!message) {
			setValidityMessage(el, "typed", null);
			unmarkInvalid(el, "typed");
			return;
		}
		if (el.validationMessage !== message) announce(message, "assertive");
		setValidityMessage(el, "typed", message);
		markInvalid(el, "typed");
	}
	function requireValue(root, isEmpty) {
		const control = () => {
			const found = queryData(root, "control");
			return found?.matches("input") ? found : queryData(found, "input") ?? found;
		};
		const proxy = () => queryData(root, "required-proxy");
		let checked = null;
		const sync = () => {
			const target = proxy() ?? control();
			const message = control()?.getAttribute(dataKey("required-message")) || null;
			const empty = !!message && isEmpty();
			if (checked && checked !== target && checked._tallkitValidity?.required) setValidityMessage(checked, "required", null);
			checked = target;
			const off = !message || !!control()?.hasAttribute("disabled");
			if (proxy() && proxy().disabled !== off) proxy().disabled = off;
			if (message || target?._tallkitValidity?.required) setValidityMessage(target, "required", empty ? message : null);
			if (!empty) unmarkInvalid(control(), "required");
		};
		root.addEventListener("invalid", (event) => {
			const target = control();
			if (event.target !== proxy() || !target) return;
			const box = target.getBoundingClientRect();
			const style = event.target.style;
			Object.assign(style, {
				width: `${box.width}px`,
				height: `${box.height}px`,
				translate: "none",
				clip: "auto",
				clipPath: "none",
				opacity: "0",
				pointerEvents: "none"
			});
			const own = event.target.getBoundingClientRect();
			style.translate = `${box.left - own.left}px ${box.top - own.top}px`;
			markInvalid(target, "required");
			if (Array.from(event.target.form?.elements ?? []).find((el) => el.willValidate && !el.validity.valid) === event.target) announce(event.target.validationMessage, "assertive");
		}, true);
		const named = [
			"aria-label",
			"aria-labelledby",
			"aria-describedby"
		];
		root.addEventListener("focusin", (event) => {
			const target = control();
			if (event.target !== proxy() || !target) return;
			event.target.removeAttribute("aria-hidden");
			event.target.setAttribute("aria-invalid", "true");
			event.target.setAttribute("aria-required", "true");
			for (const name of named) if (target.hasAttribute(name)) event.target.setAttribute(name, target.getAttribute(name));
		});
		root.addEventListener("focusout", (event) => {
			if (event.target !== proxy()) return;
			event.target.setAttribute("aria-hidden", "true");
			for (const name of [
				"aria-invalid",
				"aria-required",
				...named
			]) event.target.removeAttribute(name);
		});
		root.addEventListener("keydown", (event) => {
			if (event.target !== proxy() || [
				"Tab",
				"Shift",
				"Control",
				"Alt",
				"Meta"
			].includes(event.key)) return;
			const target = control();
			if (!target) return;
			event.preventDefault();
			target.focus();
			if ([
				"Enter",
				" ",
				"ArrowDown"
			].includes(event.key)) target.click();
		});
		if (typeof MutationObserver !== "undefined") {
			const observer = new MutationObserver(sync);
			observer.observe(root, {
				subtree: true,
				attributes: true,
				attributeFilter: [dataKey("required-message"), "disabled"]
			});
			window.Alpine?.onElRemoved?.(root, () => observer.disconnect());
		}
		return sync;
	}
	// resources/js/utils/model.js
	function wireModel(element) {
		if (!element) return null;
		for (const attr of element.attributes) if (attr.name.startsWith("wire:model")) {
			const modifier = attr.name.includes(".") ? attr.name.split(".").slice(1).join(".") : "";
			return {
				name: attr.value,
				modifier
			};
		}
		return null;
	}
	function modelModifiers(modifier) {
		const mods = String(modifier ?? "").split(".").filter(Boolean);
		const liveAt = mods.indexOf("live");
		const live = liveAt !== -1;
		const lazy = !live && mods.includes("lazy");
		const local = live ? mods.slice(0, liveAt) : mods;
		const network = live ? mods.slice(liveAt + 1) : lazy ? ["change"] : [];
		const debounceAt = network.indexOf("debounce");
		return {
			live,
			lazy,
			syncOn: local.includes("blur") ? "blur" : local.includes("change") || local.includes("lazy") ? "change" : "input",
			commitOn: network.includes("blur") ? "blur" : network.includes("change") ? "change" : null,
			debounce: debounceAt === -1 ? 150 : toMilliseconds(network[debounceAt + 1], 150)
		};
	}
	function hasBlurModel(field) {
		return !!field && [...field.attributes].some((attr) => /^(wire:model|x-model)\b/.test(attr.name) && /\.blur\b/.test(attr.name));
	}
	function blurOnFocusLeave(root, field, onBlur = () => field.dispatchEvent(new Event("blur"))) {
		if (!root || !field) return () => {};
		const onFocusOut = (e) => {
			if (e.target === field) return;
			if (e.relatedTarget && root.contains(e.relatedTarget)) return;
			onBlur();
		};
		root.addEventListener("focusout", onFocusOut);
		return () => root.removeEventListener("focusout", onFocusOut);
	}
	var currencies_default = {
		currencies: {
			"BRL": {
				"symbol": "R$",
				"delimiter": ",",
				"thousands": ".",
				"position": "prepend",
				"placeholder": "0,00",
				"precision": 2
			},
			"USD": {
				"symbol": "$",
				"delimiter": ".",
				"thousands": ",",
				"position": "prepend",
				"placeholder": "0.00",
				"precision": 2
			},
			"GBP": {
				"symbol": "£",
				"delimiter": ".",
				"thousands": ",",
				"position": "prepend",
				"placeholder": "0.00",
				"precision": 2
			},
			"JPY": {
				"symbol": "¥",
				"delimiter": "",
				"thousands": ",",
				"position": "prepend",
				"placeholder": "0",
				"precision": 0
			},
			"EUR": {
				"symbol": "€",
				"delimiter": ",",
				"thousands": ".",
				"position": "prepend",
				"placeholder": "0,00",
				"precision": 2
			}
		},
		locales: {
			"pt-BR": "BRL",
			"pt-PT": "EUR",
			"en-US": "USD",
			"en": "USD",
			"en-GB": "GBP",
			"ja-JP": "JPY"
		},
		languages: {
			"pt": "BRL",
			"en": "USD",
			"ja": "JPY"
		},
		"default": "EUR"
	};
	// resources/js/utils/money.js
	function moneyCodec({ delimiter = ",", thousands = ".", precision = 2, as = "decimal" } = {}) {
		const toDecimal = (text) => {
			let value = String(text ?? "").trim();
			if (thousands) value = value.split(thousands).join("");
			if (delimiter) value = value.split(delimiter).join(".");
			const negative = value.startsWith("-");
			const [integer = "", fraction = ""] = value.replace(/[^0-9.]/g, "").split(".");
			const digits = integer.replace(/^0+(?=\d)/, "");
			if (digits === "" && fraction === "") return null;
			const kept = fraction.slice(0, precision);
			const decimal = kept ? `${digits || "0"}.${kept}` : digits || "0";
			return negative ? `-${decimal}` : decimal;
		};
		const toValue = (text) => {
			const decimal = toDecimal(text);
			if (decimal === null || as !== "cents") return decimal;
			const [integer, fraction = ""] = decimal.replace("-", "").split(".");
			const digits = (integer + fraction.padEnd(precision, "0")).replace(/^0+(?=\d)/, "");
			const cents = Number(digits);
			const sign = decimal.startsWith("-") ? "-" : "";
			return Number.isSafeInteger(cents) ? sign ? -cents : cents : sign + digits;
		};
		const toDisplay = (amount) => {
			if (amount === null || amount === void 0 || amount === "") return "";
			const text = typeof amount === "number" ? Number.isFinite(amount) ? Math.abs(amount) >= 1e21 ? BigInt(amount).toString() : amount.toFixed(Math.min(precision + 2, 20)) : "" : String(amount).trim();
			const match = /^(-?)(\d*)(?:\.(\d*))?$/.exec(text);
			if (!match || match[2] === "" && !match[3]) return "";
			const [, minus, integer, fraction = ""] = match;
			let scaled = BigInt((integer || "0") + fraction.slice(0, precision).padEnd(precision, "0"));
			if ((fraction[precision] ?? "0") >= "5") scaled += 1n;
			const digits = scaled.toString().padStart(precision + 1, "0");
			const whole = precision ? digits.slice(0, -precision) : digits;
			const decimals = precision ? digits.slice(-precision) : "";
			const grouped = whole.replace(/\B(?=(\d{3})+(?!\d))/g, thousands ?? "");
			return `${minus && scaled !== 0n ? "-" : ""}${grouped}${decimals ? delimiter + decimals : ""}`;
		};
		const fromValue = (value) => {
			if (as !== "cents" || value === null || value === "" || value === void 0) return toDisplay(value);
			const match = /^(-?)(\d+)$/.exec(String(value).trim());
			if (!match) return toDisplay(Number(value) / 10 ** precision);
			const digits = match[2].padStart(precision + 1, "0");
			return toDisplay(`${match[1]}${precision ? `${digits.slice(0, -precision)}.${digits.slice(-precision)}` : digits}`);
		};
		return {
			toValue,
			fromValue
		};
	}
	function currencyFormat(currency = null) {
		const locale = resolveLocale();
		const code = String(currency ?? currencies_default.locales[locale] ?? currencies_default.languages[locale.split("-")[0]] ?? currencies_default.default).toUpperCase();
		const format = currencies_default.currencies[code];
		return format ? {
			code,
			...format
		} : null;
	}
	function formatMoney(amount, options = {}) {
		const { currency = null, cents = false } = typeof options === "string" ? { currency: options } : options ?? {};
		const value = moneyAmount(amount);
		if (value === null) return "";
		const { decimal, thousands } = numberSeparators();
		const format = currencyFormat(currency) ?? {
			symbol: String(currency ?? "").toUpperCase(),
			delimiter: decimal,
			thousands,
			position: "prepend",
			precision: 2
		};
		const text = moneyCodec({
			delimiter: format.delimiter || ".",
			thousands: format.thousands,
			precision: format.precision,
			as: cents ? "cents" : "decimal"
		}).fromValue(value);
		const number = text.replace(/^-/, "");
		const money = format.position === "append" ? `${number}\u00a0${format.symbol}` : `${format.symbol}\u00a0${number}`;
		return text.startsWith("-") ? `-${money}` : money;
	}
	function moneyAmount(amount) {
		if (typeof amount === "bigint") return String(amount);
		if (typeof amount === "number") return Number.isFinite(amount) ? amount : null;
		if (typeof amount !== "string") return null;
		const text = amount.trim();
		if (/^-?(?:\d+\.?\d*|\.\d+)$/.test(text)) return text;
		if (!/^[+-]?(?:\d+\.?\d*|\.\d+)(?:e[+-]?\d+)?$/i.test(text)) return null;
		const number = Number(text);
		return Number.isFinite(number) ? number : null;
	}
	// resources/js/utils/position.js
	function placeNextTo(panel, rect, { position = "bottom", align = "end", margin = 4, rtl = false } = {}) {
		const resolveAlign = (align, pos) => {
			const flip = rtl && pos !== "left" && pos !== "right";
			if (align === "start") return flip ? "right" : "left";
			if (align === "end") return flip ? "left" : "right";
			return align;
		};
		const logical = {
			start: rtl ? "right" : "left",
			end: rtl ? "left" : "right"
		};
		if (!panel.offsetWidth && !panel.offsetHeight) {
			const side = logical[position] ?? (position || "bottom");
			panel.dataset.position = side;
			panel.dataset.align = align === "center" ? "center" : resolveAlign(align || "end", side);
			return false;
		}
		panel.style.position = "absolute";
		panel.style.inset = "auto";
		panel.style.top = "0px";
		panel.style.left = "0px";
		const scrollTop = window.scrollY;
		const scrollLeft = window.scrollX;
		const viewportWidth = document.documentElement.clientWidth || window.innerWidth;
		const viewportHeight = document.documentElement.clientHeight || window.innerHeight;
		const panelHeight = panel.offsetHeight;
		const panelWidth = panel.offsetWidth;
		const getCenterOffset = (pos, align) => {
			align = resolveAlign(align, pos);
			if (align === "left") return 0;
			if (align === "right") return pos === "left" || pos === "right" ? rect.height - panelHeight : rect.width - panelWidth;
			return pos === "left" || pos === "right" ? (rect.height - panelHeight) / 2 : (rect.width - panelWidth) / 2;
		};
		const getCoords = (pos, align) => {
			const center = getCenterOffset(pos, align);
			let top = 0, left = 0;
			switch (pos) {
				case "right":
					left = rect.right + margin + scrollLeft;
					top = rect.top + center + scrollTop;
					break;
				case "left":
					left = rect.left - panelWidth - margin + scrollLeft;
					top = rect.top + center + scrollTop;
					break;
				case "bottom":
					top = rect.bottom + margin + scrollTop;
					left = rect.left + center + scrollLeft;
					break;
				case "top":
					top = rect.top - panelHeight - margin + scrollTop;
					left = rect.left + center + scrollLeft;
			}
			return {
				top,
				left
			};
		};
		const isVisible = ({ top, left }) => top >= scrollTop && left >= scrollLeft && top + panelHeight <= scrollTop + viewportHeight && left + panelWidth <= scrollLeft + viewportWidth;
		const opposites = {
			top: "bottom",
			bottom: "top",
			left: "right",
			right: "left"
		};
		const aligns = [
			"start",
			"left",
			"end",
			"right",
			"center"
		];
		let computedPosition = logical[position] ?? (position || "bottom");
		let computedAlign = align || "end";
		let coords = getCoords(computedPosition, computedAlign);
		let found = false;
		if (!isVisible(coords)) {
			const fallbacks = [opposites[computedPosition], ...[
				"top",
				"bottom",
				"left",
				"right"
			].filter((p) => p !== computedPosition && p !== opposites[computedPosition])];
			for (const pos of [computedPosition, ...fallbacks]) {
				for (const al of [computedAlign, ...aligns.filter((a) => a !== computedAlign)]) {
					const testCoords = getCoords(pos, al);
					if (isVisible(testCoords)) {
						computedPosition = pos;
						computedAlign = al;
						coords = testCoords;
						found = true;
						break;
					}
				}
				if (found) break;
			}
		}
		if (!found && !isVisible(coords)) {
			const gap = 8;
			const fit = (value, size, start, room) => size + 16 > room ? start + gap : clamp(value, start + gap, start + room - size - gap);
			coords = {
				top: fit(coords.top, panelHeight, scrollTop, viewportHeight),
				left: fit(coords.left, panelWidth, scrollLeft, viewportWidth)
			};
		}
		const vertical = computedPosition === "left" || computedPosition === "right";
		const size = vertical ? panelHeight : panelWidth;
		const middle = vertical ? rect.top + rect.height / 2 + scrollTop - coords.top : rect.left + rect.width / 2 + scrollLeft - coords.left;
		const corner = 12;
		const arrowOffset = size < 24 ? size / 2 : clamp(middle, corner, size - corner);
		panel.style.top = `${coords.top}px`;
		panel.style.left = `${coords.left}px`;
		panel.style.setProperty("--tallkit-arrow-offset", `${arrowOffset}px`);
		panel.dataset.position = computedPosition;
		panel.dataset.align = computedAlign === "center" ? "center" : resolveAlign(computedAlign, computedPosition);
		return true;
	}
	// resources/js/utils/refocus.js
	var STORE_KEY = storageKey("refocus");
	var LIFETIME = 3e4;
	var RELOAD_LIFETIME = 1e4;
	var intent = null;
	var pressed = null;
	var moving = false;
	var installed$2 = false;
	var usable = (el) => !!el?.isConnected && !el.closest(`[hidden], [inert], ${dataSelector("dismissed")}`) && isRendered(el);
	var toolbars = () => Array.from(document.querySelectorAll(dataSelector("table-toolbar")));
	function filtersOf(toolbar) {
		return Array.from(toolbar?.querySelectorAll(dataSelector("refocus", "filter")) ?? []);
	}
	function searchBox(name, scope) {
		const toolbar = document.querySelector(dataSelector("table-toolbar-search", name));
		const slots = Array.from(document.querySelectorAll(dataSelector("table-toolbar-search-slot")));
		const slotBox = [...slots.filter((slot) => scope?.contains(slot)), ...slots].map((slot) => Array.from(slot.querySelectorAll("input[type=search], input[type=text], input:not([type])")).find(usable)).find(Boolean);
		return [
			toolbar?.querySelector("input[type=search]"),
			name ? document.querySelector(`input[type=search][name="${CSS.escape(name)}"]`) : null,
			slotBox
		].find(usable);
	}
	function sortControl(column, scope) {
		const controls = Array.from(document.querySelectorAll(dataSelector("refocus-sort", column)));
		return [...controls.filter((el) => scope?.contains(el)), ...controls].find(usable);
	}
	function target({ kind, toolbar: toolbarIndex, index, search, sort, removed, scope }) {
		if (kind === "search") return searchBox(search, scope);
		if (kind === "sort") return sortControl(sort, scope);
		const toolbar = toolbars()[toolbarIndex];
		const left = filtersOf(toolbar).filter((el) => el !== removed && !removed?.contains(el) && usable(el));
		return [
			left[index],
			left[index - 1],
			toolbar?.querySelector(dataSelector("table-toolbar-filters")),
			toolbar?.querySelector("input[type=search]")
		].find(usable);
	}
	function focusLost() {
		const active = document.activeElement;
		return !active || active === document.body || !usable(active) || !!intent.removed?.contains(active);
	}
	function refocus() {
		if (!intent) return;
		if (Date.now() > intent.until) {
			intent = null;
			return;
		}
		if (!focusLost()) return;
		moving = true;
		try {
			target(intent)?.focus();
		} finally {
			moving = false;
		}
	}
	function settle(of, failed) {
		queueMicrotask(() => {
			if (intent !== of) return;
			if (!failed) refocus();
			if (intent === of && (failed || of.kind === "sort" || !of.removed || !usable(of.removed))) intent = null;
		});
	}
	function bindCommit({ succeed, fail }) {
		const of = intent;
		if (!of || of.href) return;
		succeed?.(() => settle(of, false));
		fail?.(() => settle(of, true));
	}
	function forget$1(event) {
		if (intent && !moving && !event.target.closest?.(dataSelector("refocus"))) intent = null;
	}
	function remember(event) {
		const el = event.target.closest?.(dataSelector("refocus"));
		if (event.type === "pointerdown") {
			pressed = el;
			return;
		}
		if (event.type === "pointerup") {
			const same = el && el === pressed;
			pressed = null;
			if (!same) return;
		}
		if (event.type === "keydown") {
			if (!["Enter", " "].includes(event.key) || event.ctrlKey || event.metaKey || event.altKey) return;
			if (event.key === " " && el?.matches("a[href]")) return;
		}
		if (!el) return;
		const kind = el.getAttribute(dataKey("refocus"));
		const toolbar = el.closest(dataSelector("table-toolbar"));
		const usableFilters = filtersOf(toolbar).filter(usable);
		intent = {
			kind,
			toolbar: toolbars().indexOf(toolbar),
			index: Math.max(usableFilters.indexOf(el), 0),
			search: el.getAttribute(dataKey("refocus-search")),
			sort: el.getAttribute(dataKey("refocus-sort")),
			removed: el.closest(dataSelector("badge")) ?? el,
			scope: el.closest(dataSelector("table-container")),
			until: Date.now() + LIFETIME
		};
		const href = el.closest("a[href]")?.href;
		if (href) {
			const { removed, until, scope, ...stored } = intent;
			intent.href = href;
			browserStorage("session").setText(STORE_KEY, JSON.stringify({
				...stored,
				href,
				at: Date.now()
			}));
		}
	}
	function restoreRefocus() {
		const session = browserStorage("session");
		const text = session.getText(STORE_KEY);
		if (!text) return;
		session.remove(STORE_KEY);
		try {
			const { href, at, ...stored } = JSON.parse(text);
			if (href !== window.location.href || Date.now() - at > RELOAD_LIFETIME) return;
			intent = {
				...stored,
				removed: null,
				scope: null,
				until: Date.now() + LIFETIME
			};
			refocus();
			intent = null;
		} catch {}
	}
	function installRefocus() {
		if (installed$2) return;
		installed$2 = true;
		for (const type of [
			"pointerdown",
			"pointerup",
			"keydown",
			"click"
		]) document.addEventListener(type, remember, true);
		for (const type of ["pointerdown", "focusin"]) document.addEventListener(type, forget$1, true);
		onLivewireCommit(bindCommit);
		onLivewireMorphed(() => queueMicrotask(refocus));
		onLivewireNavigated(() => queueMicrotask(restoreRefocus));
		if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", restoreRefocus, { once: true });
		else restoreRefocus();
	}
	// resources/js/utils/submit.js
	var guarding = false;
	function installSubmitGuard() {
		if (guarding) return;
		guarding = true;
		document.addEventListener("submit", (event) => {
			const form = event.target;
			setTimeout(() => {
				if (event.defaultPrevented || !(form instanceof HTMLFormElement)) return;
				const target = event.submitter?.getAttribute("formtarget") || form.getAttribute("target");
				if (target && target !== "_self" || form.hasAttribute(dataKey("allow-resubmit")) || event.submitter?.hasAttribute(dataKey("allow-resubmit"))) return;
				const buttons = [...form.elements].filter((el) => el.matches(`button[type=submit]${dataSelector("button-loading")}:not([disabled])`));
				for (const button of buttons) {
					button.disabled = true;
					button.setAttribute(dataKey("submitting"), "");
				}
				setTimeout(() => {
					for (const button of buttons) {
						if (!button.hasAttribute(dataKey("submitting"))) continue;
						button.disabled = false;
						button.removeAttribute(dataKey("submitting"));
					}
				}, 1e4);
			});
		});
		window.addEventListener("pageshow", (event) => {
			if (!event.persisted) return;
			for (const button of queryAllData(document, "submitting")) {
				button.disabled = false;
				button.removeAttribute(dataKey("submitting"));
			}
		});
	}
	var guardingLoading = false;
	function installClickGuards() {
		if (guardingLoading) return;
		guardingLoading = true;
		document.addEventListener("click", (event) => {
			if (event.target?.matches?.("input:is([type=checkbox], [type=radio])") && event.target.closest("[readonly]")) {
				event.preventDefault();
				return;
			}
			if (event.target?.closest?.(`${dataSelector("button")}[aria-disabled=true]`)) {
				event.preventDefault();
				event.stopImmediatePropagation();
				return;
			}
			const button = event.target?.closest?.(`${dataSelector("button")}${dataSelector("button-loading")}`);
			if (!button || !button.hasAttribute("wire:loading.attr")) return;
			event.preventDefault();
			event.stopImmediatePropagation();
		}, true);
	}
	// resources/js/components/address-form.js
	var address_form_exports = /* @__PURE__ */ __exportAll({ addressForm: () => addressForm });
	var FILLABLE = [
		"address",
		"neighborhood",
		"city",
		"state"
	];
	function failure(message, name = "Error") {
		const error = new Error(message);
		error.name = name;
		return error;
	}
	function addressForm({ timeout = 5e3, url = null, messages = {}, ...options } = {}) {
		const _cache = createCache(url ? `zipcode.${url}` : "zipcode", {
			storage: "session",
			...options
		});
		return {
			_stopMorphHook: null,
			abortController: null,
			debouncedSearch: null,
			$els: {},
			blocked: [],
			filled: {},
			loading: false,
			invalid: false,
			init() {
				this.$els = {
					zipcode: queryData(this.$root, "address-form-zipcode"),
					address: queryData(this.$root, "address-form-address"),
					number: queryData(this.$root, "address-form-number"),
					complement: queryData(this.$root, "address-form-complement"),
					neighborhood: queryData(this.$root, "address-form-neighborhood"),
					city: queryData(this.$root, "address-form-city"),
					state: queryData(this.$root, "address-form-state"),
					error: queryData(this.$root, "address-form-error")
				};
				this.$els.loading = findInField(this.$els.address, "loading");
				const debouncedSearch = this.debouncedSearch = debounce(this.search.bind(this));
				bind(this.$els.zipcode, { ["@input"]() {
					this.abort();
					debouncedSearch(this.$el.value);
				} });
				this._stopMorphHook = onLivewireMorphed(({ el }) => {
					if (!el?.contains?.(this.$root)) return;
					if (this.loading) this.syncLoading();
					if (this.invalid) this.syncError();
				});
				onFormReset(this.$root, this.$root.closest("form"), () => this.reset());
			},
			setLoading(state) {
				if (state === this.loading) return;
				if (state) this.blocked = FILLABLE.map((k) => this.$els[k]).filter((el) => el && !el.inert);
				this.loading = state;
				this.syncLoading();
				if (!state) this.blocked = [];
			},
			syncLoading() {
				this.$els.loading?.classList.toggle("hidden", !this.loading);
				if (this.loading && this.blocked.some((el) => el.contains(document.activeElement))) this.$els.zipcode?.focus();
				this.blocked.forEach((el) => {
					el.inert = this.loading;
					if (this.loading) el.setAttribute("aria-busy", "true");
					else el.removeAttribute("aria-busy");
				});
			},
			setError(state) {
				if (state === this.invalid) return;
				this.invalid = state;
				this.syncError();
			},
			syncError() {
				const { zipcode, error } = this.$els;
				error?.toggleAttribute("hidden", !this.invalid);
				if (!zipcode) return;
				const describedBy = (zipcode.getAttribute("aria-describedby") ?? "").split(/\s+/).filter((id) => id && id !== error?.id);
				if (this.invalid) {
					zipcode.setAttribute("aria-invalid", "true");
					if (error?.id) describedBy.push(error.id);
				} else zipcode.removeAttribute("aria-invalid");
				if (describedBy.length) zipcode.setAttribute("aria-describedby", describedBy.join(" "));
				else zipcode.removeAttribute("aria-describedby");
			},
			focus(el) {
				const active = document.activeElement;
				if (active && active !== document.body && active !== this.$els.zipcode) return;
				el?.focus();
			},
			resolveState(data) {
				const el = this.$els.state;
				if (!el) return "";
				if (el.tagName.toLowerCase() !== "select") return data.uf ?? data.estado ?? "";
				const options = Array.from(el.options ?? []).map((option) => option.value);
				return [data.uf, data.estado].find((value) => value && options.includes(value)) ?? "";
			},
			async request(input, signal, fetch = window.fetch) {
				const controller = new AbortController();
				const abort = () => controller.abort();
				let timedOut = false;
				if (signal.aborted) abort();
				signal.addEventListener("abort", abort, { once: true });
				const timer = setTimeout(() => {
					timedOut = true;
					abort();
				}, timeout);
				try {
					return await fetch(input, { signal: controller.signal });
				} catch (e) {
					throw timedOut ? failure("Timeout", "TimeoutError") : e;
				} finally {
					clearTimeout(timer);
					signal.removeEventListener("abort", abort);
				}
			},
			async viaCep(zipcode, signal, fetch) {
				const res = await this.request(`https://viacep.com.br/ws/${zipcode}/json/`, signal, fetch);
				if (!res.ok) throw failure("ViaCEP error");
				const data = await res.json();
				if (data.erro) throw failure("ViaCEP not found", "NotFoundError");
				return data;
			},
			async brasilApi(zipcode, signal, fetch) {
				const res = await this.request(`https://brasilapi.com.br/api/cep/v1/${zipcode}`, signal, fetch);
				if (!res.ok) throw failure("BrasilAPI error", res.status === 404 ? "NotFoundError" : "Error");
				const data = await res.json();
				return {
					logradouro: data.street,
					bairro: data.neighborhood,
					localidade: data.city,
					uf: data.state
				};
			},
			async custom(zipcode, signal, fetch) {
				const res = await this.request(url.replace("{zipcode}", zipcode), signal, fetch);
				if (!res.ok) throw failure("Zipcode lookup error", res.status === 404 ? "NotFoundError" : "Error");
				const data = await res.json();
				return {
					logradouro: data.address,
					bairro: data.neighborhood,
					localidade: data.city,
					uf: data.state
				};
			},
			async resolveAddress(zipcode, signal) {
				const providers = url ? [this.custom] : [this.viaCep, this.brasilApi];
				let notFound = null;
				let last = null;
				for (const provider of providers) try {
					return await fetchWithRetry((fetch) => provider.call(this, zipcode, signal, fetch), {
						retries: url ? 1 : 0,
						signal
					});
				} catch (e) {
					if (e.name === "AbortError") throw e;
					if (e.name === "NotFoundError") notFound = e;
					last = e;
				}
				throw notFound ?? last;
			},
			setFilled(el, value) {
				setFieldValue(el, value);
				if (hasBlurModel(el)) el.dispatchEvent(new Event("blur"));
			},
			clearFilled() {
				FILLABLE.forEach((key) => {
					const el = this.$els[key];
					if (el && key in this.filled && el.value === this.filled[key]) this.setFilled(el, "");
				});
				this.filled = {};
			},
			fill(data) {
				const values = {
					address: data.logradouro,
					neighborhood: data.bairro,
					city: data.localidade,
					state: this.resolveState(data)
				};
				this.clearFilled();
				Object.entries(values).forEach(([key, value]) => {
					const el = this.$els[key];
					if (!el || !value) return;
					this.setFilled(el, value);
					this.filled[key] = el.value;
				});
				announce(messages.filled);
				this.focus(values.address ? this.$els.number : this.$els.address);
			},
			abort() {
				if (!this.abortController) return;
				this.abortController.abort();
				this.abortController = null;
				this.setLoading(false);
			},
			reset() {
				this.debouncedSearch?.cancel();
				this.abort();
				this.setError(false);
				this.filled = {};
			},
			async search(value) {
				const zipcode = value.replace(/\D/g, "");
				this.abort();
				this.setError(false);
				if (zipcode.length !== 8) return;
				emit(this.$root, "loading", { zipcode });
				const cached = _cache.get(zipcode);
				if (cached) {
					this.fill(cached);
					emit(this.$root, "loaded", {
						zipcode,
						data: cached,
						cached: true
					});
					return;
				}
				const controller = new AbortController();
				this.abortController = controller;
				const { signal } = controller;
				this.setLoading(true);
				announce(messages.searching);
				try {
					const data = await this.resolveAddress(zipcode, signal);
					if (signal.aborted) return;
					_cache.set(zipcode, data);
					this.setLoading(false);
					this.fill(data);
					emit(this.$root, "loaded", {
						zipcode,
						data,
						cached: false
					});
				} catch (e) {
					if (e.name === "AbortError" || signal.aborted) return;
					this.setLoading(false);
					emit(this.$root, "error", {
						zipcode,
						error: e
					});
					this.clearFilled();
					if (e.name !== "NotFoundError") {
						announce(messages.failed);
						this.focus(this.$els.address);
						return;
					}
					this.setError(true);
					announce(this.$els.error?.textContent.trim());
					this.focus(this.$els.zipcode);
				} finally {
					if (!signal.aborted) this.setLoading(false);
					if (this.abortController === controller) this.abortController = null;
				}
			},
			destroy() {
				this.debouncedSearch?.cancel();
				this.abortController?.abort();
				this._stopMorphHook?.();
			}
		};
	}
	// resources/js/mixins/dismissible.js
	var DISMISSED_TEXT = Symbol(`${PREFIX}DismissedText`);
	var DISMISSED_HTML = Symbol(`${PREFIX}DismissedHtml`);
	var skippingDismissed = false;
	function keepDismissed(el) {
		el.hidden = true;
		el.setAttribute(dataKey("dismissed"), "");
		el[DISMISSED_TEXT] = el.textContent;
		if (skippingDismissed || !window.Livewire) return;
		skippingDismissed = true;
		onLivewireMorphUpdating(({ el: target, toEl, skip }) => {
			if (!target?.hasAttribute?.(dataKey("dismissed"))) return;
			const html = toEl?.outerHTML ?? null;
			if (target[DISMISSED_HTML] === void 0 && toEl?.textContent === target[DISMISSED_TEXT]) target[DISMISSED_HTML] = html;
			if (html !== null && html !== target[DISMISSED_HTML]) {
				target.removeAttribute(dataKey("dismissed"));
				target.hidden = false;
				delete target[DISMISSED_HTML];
				delete target[DISMISSED_TEXT];
				emit(target, "restored");
				return;
			}
			skip();
		});
	}
	var DISMISSIBLE_KEY = globalKey("Dismissible");
	function closestDismissible(el) {
		for (let node = el; node; node = node.parentElement) if (node[DISMISSIBLE_KEY]) return node;
		return null;
	}
	function dismissible(animation) {
		return {
			cancelDismiss: null,
			isDismissing: false,
			_dismissTimeout: null,
			init() {
				this.$root[DISMISSIBLE_KEY] = true;
				bind(this.$root, {
					["@click"]: (event) => {
						const trigger = event.target.closest?.(dataSelector("dismissible"));
						if (!trigger || !this.$root.contains(trigger)) return;
						if (closestDismissible(trigger) !== this.$root) return;
						event.preventDefault();
						event.stopPropagation();
						this.dismiss("manual");
					},
					[`@${eventName("dismiss")}`]: (e) => {
						const detail = e.detail || {};
						this.dismiss(detail.reason || "programmatic");
					}
				});
			},
			beforeDismiss() {},
			dismiss(reason = "programmatic") {
				if (this.isDismissing) return;
				if (emit(this.$root, "before-dismiss", { reason }, { cancelable: true })?.defaultPrevented) return;
				this.isDismissing = true;
				this.beforeDismiss();
				const refocusing = this.$root.querySelector(dataSelector("refocus")) !== null;
				const focusTarget = !refocusing && this.$root.contains(document.activeElement) ? focusTargetOutside(this.$root) : null;
				this.cancelDismiss?.();
				this.cancelDismiss = null;
				const onDone = () => {
					this.isDismissing = false;
					this.cancelDismiss = null;
					emit(this.$root, "dismissed", { reason });
					focusTarget?.isConnected && focusTarget.focus({ preventScroll: true });
					if (!this.$root.isConnected) return;
					if (hasLivewire() && this.$root.closest("[wire\\:id]")) keepDismissed(this.$root);
					else this.$root.remove();
					if (refocusing) refocus();
				};
				if (animation === "fade") this.cancelDismiss = fadeOut(this.$root, { onDone });
				else if (animation === "collapse") this.cancelDismiss = collapse(this.$root, { onDone });
				else onDone();
				if (this._dismissTimeout) clearTimeout(this._dismissTimeout);
				this._dismissTimeout = setTimeout(() => {
					this.isDismissing = false;
					this._dismissTimeout = null;
				}, Math.max(transitionDuration(this.$root) * 1.5, 500));
			},
			destroy() {
				this.cancelDismiss?.();
				this.cancelDismiss = null;
				this.isDismissing = false;
				if (this._dismissTimeout) {
					clearTimeout(this._dismissTimeout);
					this._dismissTimeout = null;
				}
			}
		};
	}
	// resources/js/components/alert-component.js
	var alert_component_exports = /* @__PURE__ */ __exportAll({ alertComponent: () => alertComponent });
	var navigating = false;
	onLivewireNavigating(() => navigating = true);
	onLivewireNavigated(() => navigating = false);
	function alertComponent({ duration: given = 0, pauseOnHover = false } = {}) {
		const _dismissible = dismissible("collapse");
		let duration = 0;
		return {
			..._dismissible,
			timeoutId: null,
			remaining: 0,
			startedAt: 0,
			pauseReasons: /* @__PURE__ */ new Set(),
			progressValue: 100,
			progressAnimation: null,
			visibilityHandler: null,
			state: "idle",
			init() {
				_dismissible.init.call(this);
				const live = this.$root.getAttribute("aria-live");
				const text = this.$root.textContent.replace(/\s+/g, " ").trim();
				if (document.readyState === "complete" && !navigating && ["polite", "assertive"].includes(live) && (this.$root.checkVisibility?.() ?? true) && !this.$root.parentElement?.closest(dataSelector("alert"))) announce(text, live);
				duration = given === true ? readingDuration("", text) : toMilliseconds(given);
				this.remaining = duration;
				this.startTimer();
				this.visibilityHandler = this.handleVisibility.bind(this);
				document.addEventListener("visibilitychange", this.visibilityHandler);
				if (document.hidden) this.pause("visibility");
				bind(this.$root, {
					...pauseOnHover ? {
						["@pointerenter"]: (event) => event.pointerType === "mouse" && this.pause("hover"),
						["@pointerleave"]: (event) => event.pointerType === "mouse" && this.resume("hover")
					} : {},
					["@focusin"]: () => this.pause("focus"),
					["@focusout"]: (event) => {
						if (!this.$root.contains(event.relatedTarget)) this.resume("focus");
					},
					[`@${eventName("pause")}`]: () => this.pause("external"),
					[`@${eventName("resume")}`]: () => this.resume("external"),
					["@restored.self"]: () => this.$nextTick(() => this.restart())
				});
			},
			startTimer() {
				if (!duration || this.remaining <= 0 || this.timeoutId || this.state === "dismissing") return;
				this.state = "running";
				this.startedAt = Date.now();
				this.timeoutId = startTimeout(() => this.dismiss("timeout"), this.remaining, duration);
				this.trackProgress();
			},
			trackProgress() {
				const bar = queryData(queryData(this.$root, "alert-progress"), "progress-bar");
				if (!bar?.animate) return;
				if (this.progressAnimation?.playState === "paused") {
					this.progressAnimation.play();
					return;
				}
				this.stopProgress();
				this.progressAnimation = bar.animate([{ width: `${this.remaining / duration * 100}%` }, { width: "0%" }], {
					duration: this.remaining,
					easing: "linear",
					fill: "forwards"
				});
			},
			stopProgress() {
				this.progressAnimation?.cancel();
				this.progressAnimation = null;
			},
			pause(reason = "manual") {
				this.pauseReasons.add(reason);
				if (!this.timeoutId) return;
				const elapsed = Date.now() - this.startedAt;
				this.remaining = Math.max(this.remaining - elapsed, 0);
				clearTimeout(this.timeoutId);
				this.timeoutId = null;
				this.state = "paused";
				this.progressAnimation?.pause();
			},
			resume(reason = "manual") {
				if (!this.pauseReasons.delete(reason)) return;
				if (this.pauseReasons.size > 0) return;
				if (this.state !== "paused" || this.remaining <= 0) return;
				this.startTimer();
			},
			restart() {
				if (this.timeoutId) clearTimeout(this.timeoutId);
				this.timeoutId = null;
				this.remaining = duration;
				this.state = "idle";
				this.pauseReasons.clear();
				this.stopProgress();
				this.startTimer();
				if (document.hidden) this.pause("visibility");
			},
			handleVisibility() {
				if (document.hidden) this.pause("visibility");
				else this.resume("visibility");
			},
			beforeDismiss() {
				this.state = "dismissing";
				this.remaining = 0;
				this.progressAnimation?.pause();
				if (this.timeoutId) {
					clearTimeout(this.timeoutId);
					this.timeoutId = null;
				}
			},
			destroy() {
				this.stopProgress();
				if (this.timeoutId) {
					clearTimeout(this.timeoutId);
					this.timeoutId = null;
				}
				if (this.visibilityHandler) {
					document.removeEventListener("visibilitychange", this.visibilityHandler);
					this.visibilityHandler = null;
				}
				_dismissible.destroy.call(this);
				this.pauseReasons.clear();
				this.state = "idle";
			}
		};
	}
	// resources/js/mixins/data-options.js
	function dataOptions() {
		return { getDataOptions(el) {
			return window.Alpine.evaluate(el, el.getAttribute("data-options") || "{}");
		} };
	}
	// resources/js/mixins/server-options.js
	function serverOptions() {
		return {
			_serverOptionsText: null,
			_stopServerOptions: null,
			serverOptionsElement() {
				const el = this.$root.nextElementSibling;
				return el?.matches?.(`script${dataSelector("options")}`) ? el : null;
			},
			serverOptions() {
				const el = this.serverOptionsElement();
				if (!el) return null;
				this._serverOptionsText = el.textContent;
				try {
					return JSON.parse(el.textContent);
				} catch {
					return null;
				}
			},
			followServerOptions(apply) {
				this._serverOptionsText ??= this.serverOptionsElement()?.textContent ?? null;
				this._stopServerOptions = onLivewireCommit(({ component, succeed }) => {
					if (component?.el && !component.el.contains(this.$root)) return;
					succeed(() => this.$nextTick(() => {
						const el = this.serverOptionsElement();
						if (!el || el.textContent === this._serverOptionsText) return;
						const next = this.serverOptions();
						if (next) apply(next);
					}));
				});
			},
			stopFollowingServerOptions() {
				this._stopServerOptions?.();
				this._stopServerOptions = null;
			}
		};
	}
	// resources/js/components/loadable.js
	var loadable_exports = /* @__PURE__ */ __exportAll({ loadable: () => loadable });
	function loadable() {
		return {
			empty: null,
			loaded: null,
			error: null,
			_loadToken: 0,
			_pendingLoad: null,
			_destroyed: false,
			async load(cb, silent = false) {
				if (!silent && !this.$root.hasAttribute("data-silent")) this.start();
				else this._loadToken++;
				const token = this._loadToken;
				try {
					const result = await cb();
					this.complete(0, token);
					if (typeof result === "function" && !this._destroyed) this.$nextTick(result);
				} catch (e) {
					if (e?.name === "AbortError") return;
					this.fail(e, 0, token);
				}
			},
			reset() {
				this.empty = null;
				this.loaded = null;
				this.error = null;
			},
			clear() {
				this.reset();
				this.empty = true;
			},
			start() {
				this._loadToken++;
				this._clearPendingLoad();
				this.reset();
				this.loaded = false;
				emit(this.$root, "started", {}, { later: true });
			},
			complete(milliseconds = 0, token) {
				if (this._destroyed) return;
				token ??= this._loadToken;
				if (token !== this._loadToken) return;
				this._clearPendingLoad();
				this._pendingLoad = startTimeout(() => {
					this._pendingLoad = null;
					if (token !== this._loadToken) return;
					this.reset();
					this.loaded = true;
					emit(this.$root, "completed");
				}, milliseconds, 0);
			},
			fail(error, milliseconds = 0, token) {
				if (this._destroyed) return;
				token ??= this._loadToken;
				if (token !== this._loadToken) return;
				this._clearPendingLoad();
				this._pendingLoad = startTimeout(() => {
					this._pendingLoad = null;
					if (token !== this._loadToken) return;
					this.reset();
					this.error = error;
					emit(this.$root, "failed");
				}, milliseconds, 0);
			},
			_clearPendingLoad() {
				if (this._pendingLoad) {
					clearTimeout(this._pendingLoad);
					this._pendingLoad = null;
				}
			},
			destroy() {
				this._destroyed = true;
				this._clearPendingLoad();
			},
			isDestroyed() {
				return this._destroyed;
			},
			isEmpty() {
				return this.empty === true;
			},
			isLoading() {
				return this.loaded === false;
			},
			isCompleted() {
				return this.loaded === true;
			},
			isError() {
				return this.error !== null;
			}
		};
	}
	// resources/js/components/apexcharts.js
	var apexcharts_exports = /* @__PURE__ */ __exportAll({ apexcharts: () => apexcharts });
	function apexcharts() {
		const _loadable = loadable();
		let chart = null;
		let source = null;
		return {
			..._loadable,
			...dataOptions(),
			...serverOptions(),
			_fixedMode: false,
			_palette: "palette1",
			_stopColorScheme: null,
			getChart() {
				return chart;
			},
			init() {
				this.load(() => loadRemoteAssets(() => !!window.ApexCharts, "https://cdn.jsdelivr.net/npm/apexcharts@5"));
				this.followServerOptions((next) => {
					if (this.isCompleted() && this.$refs.target) this.render(next);
				});
				this._stopColorScheme = onColorSchemeChange(() => {
					if (!chart || this._fixedMode || !source) return;
					chart.destroy();
					chart = null;
					this.render(source);
				});
			},
			render(options = {}) {
				try {
					const merged = mergeOptions(options, this.getDataOptions(this.$refs.target));
					this._fixedMode ||= !!merged.theme?.mode;
					if (!this._fixedMode) {
						this._palette = merged.theme?.palette ?? this._palette;
						merged.theme = {
							...merged.theme,
							palette: this._palette,
							mode: isDarkMode() ? "dark" : "light"
						};
						merged.chart = {
							background: "transparent",
							...merged.chart
						};
					}
					if (chart && Object.keys(source).every((key) => key in options)) chart.updateOptions(merged);
					else {
						chart?.destroy();
						chart = new window.ApexCharts(this.$refs.target, merged);
						chart.render();
					}
					source = options;
					emit(this.$refs.target, "rendered", { chart }, { later: true });
				} catch (e) {
					this.fail(e);
				}
			},
			destroy() {
				_loadable.destroy.call(this);
				this.stopFollowingServerOptions();
				this._stopColorScheme?.();
				chart?.destroy();
				chart = null;
				source = null;
			}
		};
	}
	// resources/js/components/appearance-selector.js
	var appearance_selector_exports = /* @__PURE__ */ __exportAll({ appearanceSelector: () => appearanceSelector });
	function appearanceSelector() {
		return {
			init() {
				bind(this.$root, {
					["@keydown.right.prevent.stop"]: () => this.move(isRtl(this.$root) ? -1 : 1),
					["@keydown.down.prevent.stop"]: () => this.move(1),
					["@keydown.left.prevent.stop"]: () => this.move(isRtl(this.$root) ? 1 : -1),
					["@keydown.up.prevent.stop"]: () => this.move(-1)
				});
				bind(this.$root.querySelectorAll("[data-mode]"), (button) => {
					const mode = button.dataset.mode;
					return {
						["@click"]: () => this.$tallkit.appearance.apply(mode),
						[":aria-checked"]: () => this.$tallkit.appearance.mode === mode,
						[":tabindex"]: () => this.$tallkit.appearance.mode === mode ? 0 : -1
					};
				});
			},
			move(step) {
				const buttons = [...this.$root.querySelectorAll("[data-mode]")];
				if (!buttons.length) return;
				const next = buttons[(buttons.findIndex((button) => button.dataset.mode === this.$tallkit.appearance.mode) + step + buttons.length) % buttons.length];
				this.$tallkit.appearance.apply(next.dataset.mode);
				this.$nextTick(() => next.focus());
			}
		};
	}
	// resources/js/mixins/stickable.js
	function stickable() {
		return {
			_resizeObserver: null,
			init() {
				this.updateOffset();
				this._resizeObserver = new ResizeObserver(() => this.updateOffset());
				this._resizeObserver.observe(document.body);
			},
			updateOffset() {
				this.$el.style.position = "static";
				const top = this.$el.offsetTop;
				this.$el.style.position = "sticky";
				this.$el.style.top = `${top}px`;
				this.$el.style.maxHeight = `calc(100dvh - ${top}px)`;
			},
			destroy() {
				this._resizeObserver?.disconnect();
			}
		};
	}
	// resources/js/components/aside.js
	var aside_exports = /* @__PURE__ */ __exportAll({ aside: () => aside });
	function aside() {
		return { ...stickable() };
	}
	// resources/js/mixins/toggleable.js
	function toggleable() {
		return {
			opened: false,
			init(opened = false) {
				this.opened = Boolean(opened);
			},
			open() {
				this.setOpened(true);
			},
			close() {
				this.setOpened(false);
			},
			setOpened(opened) {
				if (this.opened === opened) return;
				this.opened = opened;
				emit(this.$root, opened ? "opened" : "closed");
			},
			toggle(...args) {
				if (this.isOpened()) this.close(...args);
				else this.open(...args);
			},
			isOpened() {
				return this.opened === true;
			},
			isClosed() {
				return this.opened === false;
			}
		};
	}
	// resources/js/components/popover.js
	var popover_exports = /* @__PURE__ */ __exportAll({ popover: () => popover });
	var LONG_PRESS = 500;
	var claimedEvents = /* @__PURE__ */ new WeakSet();
	function popover({ mode = "hover", position = "bottom", align = "end", matchTriggerWidth = false, margin = 4, delay = 0 } = {}) {
		delay = toMilliseconds(delay);
		const _toggleable = toggleable();
		const usesClick = () => !["manual", "context"].includes(mode) && (window.matchMedia("(hover: none)").matches || mode === "dropdown");
		return {
			..._toggleable,
			_onPanelFocusIn: null,
			_lastFocused: null,
			_onScroll: null,
			_onResize: null,
			_onDialogClose: null,
			popoverElement: null,
			trigger: null,
			ariaTrigger: null,
			resizeObserver: null,
			mutationObserver: null,
			_stopPopoverCommits: null,
			_stopKeepIds: null,
			_syncObserver: null,
			_onBeforeToggle: null,
			_popoverId: null,
			_triggerId: null,
			_menuLabelledBy: null,
			_unbindTrigger: null,
			_stopOutsideClick: null,
			_rAF: null,
			_placed: false,
			_cancelPendingClose: null,
			_hoverCloseTimer: null,
			_hoverOpenTimer: null,
			_pointerOffset: null,
			_contextEvent: null,
			init() {
				_toggleable.init.call(this);
				this._onBeforeToggle = (e) => {
					if (e.newState === "open" && this.isPopoverReadonly()) {
						e.preventDefault();
						return;
					}
					queueMicrotask(() => {
						if (e.newState === "open") this.onOpen();
						else this.onClose();
					});
				};
				this.refreshPopover();
				this._stopPopoverCommits = onLivewireCommit(({ succeed }) => {
					succeed(() => {
						if (!this.popoverElement?.matches(":popover-open")) return;
						if (!this.$root?.isConnected) return;
						this.boundSetPosition();
					});
				});
				this._stopKeepIds = keepIdsOnMorph(this.$root, () => [[this.ariaTrigger, this.trigger === this.$root.firstElementChild ? "first" : null], [this.popoverElement, "last"]]);
				this._syncObserver = new MutationObserver((records) => {
					if (records.some((record) => record.type === "childList" ? !this.popoverElement?.contains(record.target) : record.target === this.ariaTrigger || record.target === this.popoverElement)) this.refreshPopover();
				});
				this._syncObserver.observe(this.$root, {
					childList: true,
					subtree: true,
					attributes: true,
					attributeFilter: [
						"id",
						"tabindex",
						"aria-haspopup",
						"aria-expanded",
						"aria-controls",
						"aria-describedby",
						"aria-label",
						"aria-labelledby"
					]
				});
			},
			resolvePopoverElement() {
				const last = this.$root.lastElementChild;
				return last?.matches("[popover]") ? last : null;
			},
			resolvePopoverTrigger() {
				const first = this.$root.firstElementChild;
				return first !== this.popoverElement ? first : this.$root;
			},
			refreshPopover() {
				if (!this.$root?.isConnected) return;
				const popoverElement = this.resolvePopoverElement();
				const popoverChanged = popoverElement !== this.popoverElement;
				if (popoverChanged) {
					this.releasePopoverElement();
					this.popoverElement = popoverElement;
					this.adoptPopoverElement();
				}
				if (!this.popoverElement) return;
				const trigger = this.resolvePopoverTrigger();
				if (trigger && (trigger !== this.trigger || popoverChanged)) {
					this.trigger = trigger;
					this.ariaTrigger = trigger.matches(dataSelector("control")) ? trigger : queryData(trigger, "control") ?? trigger;
					this.bindPopoverTrigger();
					if (this.isOpened()) this.boundSetPosition();
				}
				this.syncPopoverTrigger();
			},
			releasePopoverElement() {
				if (!this.popoverElement) return;
				this.popoverElement.removeEventListener("beforetoggle", this._onBeforeToggle);
				this.popoverElement.removeEventListener("focusin", this._onPanelFocusIn);
				this._cancelPendingClose?.();
				this.onClose();
			},
			adoptPopoverElement() {
				this._onPanelFocusIn ??= (event) => {
					this._lastFocused = event.target;
				};
				this.popoverElement?.addEventListener("beforetoggle", this._onBeforeToggle);
				this.popoverElement?.addEventListener("focusin", this._onPanelFocusIn);
			},
			popoverRole() {
				return this.popoverElement?.getAttribute("role") ?? this.popoverElement?.querySelector("[role=menu], [role=listbox], [role=dialog]")?.getAttribute("role") ?? null;
			},
			syncPopoverTrigger() {
				const el = this.ariaTrigger;
				const popoverElement = this.popoverElement;
				if (!el || !popoverElement) return;
				if (!popoverElement.id) popoverElement.id = this._popoverId ??= randomId("popover");
				const set = (name, value) => {
					if (el.getAttribute(name) !== value) el.setAttribute(name, value);
				};
				const role = this.popoverRole();
				if (this.triggerTakesPopupAria()) {
					if ([
						"menu",
						"listbox",
						"dialog"
					].includes(role) && !el.hasAttribute("aria-haspopup")) set("aria-haspopup", role === "menu" ? "true" : role);
					set("aria-expanded", this.isOpened() ? "true" : "false");
				}
				const menu = role === "menu" ? popoverElement.matches("[role=menu]") ? popoverElement : popoverElement.querySelector("[role=menu]") : null;
				const labelledBy = menu?.getAttribute("aria-labelledby");
				if (menu && !menu.hasAttribute("aria-label") && (!labelledBy || labelledBy === this._menuLabelledBy)) {
					if (!el.id) el.id = this._triggerId ??= randomId("popover-trigger");
					this._menuLabelledBy = el.id;
					if (labelledBy !== el.id) menu.setAttribute("aria-labelledby", el.id);
				}
				const current = el.getAttribute("aria-controls");
				if (!(current ? document.getElementById(current) : null)) set("aria-controls", popoverElement.id);
				if (mode === "context" && !this.trigger.hasAttribute("tabindex") && ![
					"A",
					"BUTTON",
					"INPUT",
					"SELECT",
					"TEXTAREA"
				].includes(this.trigger.tagName)) this.trigger.setAttribute("tabindex", "0");
			},
			triggerTakesPopupAria() {
				return !!this.ariaTrigger?.matches("a[href], button, select, [role]:not([role=none]):not([role=presentation])");
			},
			setPopoverExpanded(expanded) {
				if (!this.ariaTrigger || !this.triggerTakesPopupAria()) return;
				const value = expanded ? "true" : "false";
				if (this.ariaTrigger.getAttribute("aria-expanded") !== value) this.ariaTrigger.setAttribute("aria-expanded", value);
			},
			bindPopoverTrigger() {
				this.unbindPopoverTrigger();
				const trigger = this.trigger;
				const cleanups = [];
				const on = (target, type, handler) => {
					target.addEventListener(type, handler);
					cleanups.push(() => target.removeEventListener(type, handler));
				};
				if (usesClick()) {
					on(trigger, "click", (event) => this.toggle(!isTypingIn(event.target) && (this.popoverRole() !== "menu" || event.detail === 0)));
					on(trigger, "keydown", (event) => {
						if (!["ArrowDown", "ArrowUp"].includes(event.key) || this.isOpened() && this.popoverRole() !== "menu" && !isTypingIn(event.target)) return;
						event.preventDefault();
						this.open(event.key === "ArrowUp" ? "last" : true);
					});
					const leaves = (event) => {
						const to = event.relatedTarget;
						if (!(to instanceof Element) || !this.isOpened()) return;
						if (this.trigger?.contains(to) || this.popoverElement?.contains(to)) return;
						this.close();
					};
					on(trigger, "focusout", leaves);
					if (this.popoverElement) on(this.popoverElement, "focusout", leaves);
				} else if (mode === "hover") {
					on(trigger, "mouseenter", () => this.hoverOpen());
					on(trigger, "mouseleave", () => this.hoverClose());
					const holdsFocus = (el) => !!el && (this.trigger?.contains(el) || this.popoverElement?.contains(el));
					on(trigger, "focusin", (event) => {
						if (!event.target.matches?.(":focus-visible")) return;
						this.cancelHoverClose();
						this.open(false);
					});
					on(trigger, "focusout", (event) => {
						if (!holdsFocus(event.relatedTarget)) this.close();
					});
					if (this.popoverElement) {
						on(this.popoverElement, "focusout", (event) => {
							if (!holdsFocus(event.relatedTarget)) this.close();
						});
						on(this.popoverElement, "mouseenter", () => {
							this.cancelHoverClose();
							if (this._cancelPendingClose) this.open(false);
						});
						on(this.popoverElement, "mouseleave", () => this.hoverClose());
					}
				} else if (mode === "context") {
					let pressTimer = null;
					let pressStart = null;
					let pressed = false;
					const cancelPress = () => {
						clearTimeout(pressTimer);
						pressTimer = null;
					};
					const openAt = ({ clientX, clientY }) => {
						const rect = trigger.getBoundingClientRect();
						this._pointerOffset = {
							x: clientX - rect.left,
							y: clientY - rect.top
						};
						if (this.isOpened()) this.boundSetPosition();
						else this.open();
					};
					cleanups.push(cancelPress, keepAttributesOnMorph(trigger, ["tabindex"]));
					on(trigger, "contextmenu", (event) => {
						if (claimedEvents.has(event)) return;
						claimedEvents.add(event);
						this._contextEvent = event;
						event.preventDefault();
						cancelPress();
						if (pressed) return;
						openAt(event);
					});
					on(trigger, "pointerdown", (event) => {
						pressed = false;
						cancelPress();
						if (event.pointerType !== "touch" || claimedEvents.has(event)) return;
						claimedEvents.add(event);
						pressStart = {
							clientX: event.clientX,
							clientY: event.clientY
						};
						pressTimer = setTimeout(() => {
							pressTimer = null;
							pressed = true;
							openAt(pressStart);
						}, LONG_PRESS);
					});
					on(trigger, "pointermove", (event) => {
						if (pressTimer && Math.hypot(event.clientX - pressStart.clientX, event.clientY - pressStart.clientY) > 10) cancelPress();
					});
					on(trigger, "pointerup", cancelPress);
					on(trigger, "pointercancel", cancelPress);
					on(trigger, "click", (event) => {
						if (!pressed) return;
						pressed = false;
						event.preventDefault();
						event.stopPropagation();
					});
					on(trigger, "keydown", (event) => {
						if (event.key !== "ContextMenu" && !(event.shiftKey && event.key === "F10")) return;
						if (claimedEvents.has(event)) return;
						claimedEvents.add(event);
						event.preventDefault();
						this._pointerOffset = null;
						if (this.isOpened()) this.boundSetPosition();
						else this.open();
					});
					if (this.popoverElement) on(this.popoverElement, "focusout", (event) => {
						const to = event.relatedTarget;
						if (to instanceof Element && this.isOpened() && !this.popoverElement.contains(to)) this.close();
					});
				}
				on(trigger, eventName("open"), () => {
					this._pointerOffset = null;
					this.open();
				});
				on(trigger, eventName("close"), () => this.close());
				this._unbindTrigger = () => cleanups.forEach((cleanup) => cleanup());
			},
			unbindPopoverTrigger() {
				this.cancelHoverOpen();
				this.cancelHoverClose();
				this._unbindTrigger?.();
				this._unbindTrigger = null;
			},
			hoverOpen() {
				this.cancelHoverClose();
				this.cancelHoverOpen();
				if (!delay || this.isOpened() || this._cancelPendingClose) {
					this.open(false);
					return;
				}
				this._hoverOpenTimer = setTimeout(() => {
					this._hoverOpenTimer = null;
					this.open(false);
				}, delay);
			},
			cancelHoverOpen() {
				clearTimeout(this._hoverOpenTimer);
				this._hoverOpenTimer = null;
			},
			hoverClose() {
				this.cancelHoverOpen();
				this.cancelHoverClose();
				this._hoverCloseTimer = setTimeout(() => this.close(), 100);
			},
			cancelHoverClose() {
				clearTimeout(this._hoverCloseTimer);
				this._hoverCloseTimer = null;
			},
			listenOutsideClick() {
				this.stopOutsideClick();
				const handler = (e) => {
					if (!e.target?.isConnected) return;
					if (usesClick()) {
						if (this.trigger?.contains(e.target)) return;
						if ((this.popoverElement?.hasAttribute("data-keep-open") || e.target.hasAttribute("data-keep-open") || e.target.closest("[data-keep-open]")) && this.popoverElement?.contains(e.target)) return;
					} else if (mode === "context") {
						if (e === this._contextEvent) return;
						if (this.popoverElement?.contains(e.target) && (e.type === "contextmenu" || this.popoverElement.hasAttribute("data-keep-open") || e.target.closest("[data-keep-open]"))) return;
					} else return;
					this.close();
				};
				const types = mode === "context" ? ["click", "contextmenu"] : ["click"];
				types.forEach((type) => document.addEventListener(type, handler));
				this._stopOutsideClick = () => types.forEach((type) => document.removeEventListener(type, handler));
			},
			stopOutsideClick() {
				this._stopOutsideClick?.();
				this._stopOutsideClick = null;
			},
			destroy() {
				this.onClose();
				this.stopOutsideClick();
				this.unbindPopoverTrigger();
				this._stopPopoverCommits?.();
				this._stopKeepIds?.();
				this._syncObserver?.disconnect();
				this.popoverElement?.removeEventListener("beforetoggle", this._onBeforeToggle);
			},
			isPopoverReadonly() {
				return this.ariaTrigger?.getAttribute("aria-readonly") === "true" || !!this.ariaTrigger?.hasAttribute(dataKey("readonly"));
			},
			open(focus = true) {
				if (this.isPopoverReadonly()) return;
				requestAnimationFrame(() => {
					if (!this.popoverElement?.isConnected) this.refreshPopover();
					if (!this.popoverElement?.isConnected) return;
					if (this._cancelPendingClose) {
						this._cancelPendingClose();
						this._cancelPendingClose = null;
						this.onOpen();
					} else if (this.popoverElement.matches(":popover-open")) {
						if (!focus) return;
					} else this.popoverElement.showPopover();
					this.$nextTick(() => requestAnimationFrame(() => {
						if (!this.popoverElement?.matches(":popover-open")) return;
						if (!this._placed) this.setPosition();
						this.popoverElement.querySelector("[role=option][data-active]:not([data-active=\"false\"]), [role=option][aria-selected=\"true\"]")?.scrollIntoView({ block: "nearest" });
						if (!focus) return;
						const items = Array.from(this.popoverElement.querySelectorAll("[role=menuitem], [role=menuitemcheckbox], [role=menuitemradio], [role=option], [role=tab], [role=gridcell][tabindex=\"0\"]")).filter((item) => !item.disabled && item.getAttribute("aria-disabled") !== "true" && isRendered(item));
						const autofocus = Array.from(this.popoverElement.querySelectorAll("[autofocus]")).find((el) => !el.disabled && isRendered(el));
						const selected = focus === "last" ? null : items.find((item) => item.getAttribute("aria-selected") === "true");
						(autofocus ?? selected ?? (focus === "last" ? items.at(-1) : items[0]) ?? this.popoverElement).focus();
					}));
				});
			},
			close() {
				this.cancelHoverOpen();
				requestAnimationFrame(() => {
					if (!this.popoverElement?.isConnected) return;
					if (!this.popoverElement.matches(":popover-open")) return;
					if (this._cancelPendingClose) return;
					this.onClose();
					const cancel = afterTransition(this.popoverElement.firstElementChild ?? this.popoverElement, () => {
						this._cancelPendingClose = null;
						if (this.popoverElement?.isConnected && this.popoverElement.matches(":popover-open")) {
							const active = document.activeElement;
							const lost = (!active || active === document.body) && !!this._lastFocused && this.popoverElement.contains(this._lastFocused) && !isRendered(this._lastFocused);
							const hadFocus = this.popoverElement.contains(active) || lost;
							this._lastFocused = null;
							this.popoverElement.hidePopover();
							if (hadFocus) this.ariaTrigger?.focus?.();
						}
					});
					this._cancelPendingClose = () => {
						cancel();
						this._cancelPendingClose = null;
					};
				});
			},
			onOpen() {
				pushEscapeLayer(this);
				_toggleable.open.call(this);
				this.setPopoverExpanded(true);
				this.listenOutsideClick();
				this._onScroll ??= () => this.boundSetPosition();
				this._onResize ??= () => this.boundSetPosition();
				window.addEventListener("scroll", this._onScroll, true);
				window.addEventListener("resize", this._onResize, true);
				this._onDialogClose ??= (event) => {
					if (event.target instanceof HTMLDialogElement && event.target.contains(this.$root)) this.close();
				};
				document.addEventListener("close", this._onDialogClose, true);
				this._placed = false;
				this.popoverElement.style.visibility = "hidden";
				this.resizeObserver = new ResizeObserver(() => this._placed ? this.boundSetPosition() : this.setPosition());
				this.resizeObserver.observe(this.trigger);
				this.resizeObserver.observe(this.popoverElement);
				this.mutationObserver = new MutationObserver(() => this.boundSetPosition());
				this.mutationObserver.observe(this.trigger, { childList: true });
				this.mutationObserver.observe(this.popoverElement, { childList: true });
				this.setPosition();
			},
			onClose() {
				removeEscapeLayer(this);
				if (this.isClosed()) return;
				_toggleable.close.call(this);
				this.setPopoverExpanded(false);
				this.stopOutsideClick();
				window.removeEventListener("scroll", this._onScroll, true);
				window.removeEventListener("resize", this._onResize, true);
				document.removeEventListener("close", this._onDialogClose, true);
				this.resizeObserver?.disconnect();
				this.resizeObserver = null;
				this.mutationObserver?.disconnect();
				this.mutationObserver = null;
				if (this._rAF) {
					cancelAnimationFrame(this._rAF);
					this._rAF = null;
				}
			},
			setPosition() {
				if (!this.popoverElement?.isConnected) return;
				if (!this.popoverElement.matches(":popover-open")) return;
				if (!this.trigger?.isConnected) return;
				let triggerRect = this.trigger.getBoundingClientRect();
				if (mode === "context" && this._pointerOffset) {
					const x = triggerRect.left + this._pointerOffset.x;
					const y = triggerRect.top + this._pointerOffset.y;
					triggerRect = {
						top: y,
						bottom: y,
						left: x,
						right: x,
						height: 0,
						width: 0
					};
				}
				if (matchTriggerWidth) this.popoverElement.style.width = `${triggerRect.width}px`;
				if (!placeNextTo(this.popoverElement, triggerRect, {
					position,
					align,
					margin,
					rtl: isRtl(this.trigger)
				})) return;
				if (!this._placed) {
					this._placed = true;
					this.popoverElement.style.removeProperty("visibility");
				}
			},
			boundSetPosition() {
				if (this._rAF) return;
				this._rAF = requestAnimationFrame(() => {
					this.setPosition();
					this._rAF = null;
				});
			}
		};
	}
	// node_modules/fuse.js/dist/fuse.mjs
	/**
	* Fuse.js v7.5.0 - Lightweight fuzzy-search (http://fusejs.io)
	*
	* Copyright (c) 2026 Kiro Risk (http://kiro.me)
	* All Rights Reserved. Apache Software License 2.0
	*
	* http://www.apache.org/licenses/LICENSE-2.0
	*/
	function isArray(value) {
		return !Array.isArray ? getTag(value) === "[object Array]" : Array.isArray(value);
	}
	function baseToString(value) {
		if (typeof value == "string") return value;
		if (typeof value === "bigint") return value.toString();
		const result = value + "";
		return result == "0" && 1 / value == -1e400 ? "-0" : result;
	}
	function toString(value) {
		return value == null ? "" : baseToString(value);
	}
	function isString(value) {
		return typeof value === "string";
	}
	function isNumber(value) {
		return typeof value === "number";
	}
	function isBoolean(value) {
		return value === true || value === false || isObjectLike(value) && getTag(value) == "[object Boolean]";
	}
	function isObject(value) {
		return typeof value === "object";
	}
	function isObjectLike(value) {
		return isObject(value) && value !== null;
	}
	function isDefined(value) {
		return value !== void 0 && value !== null;
	}
	function isBlank$2(value) {
		return !value.trim().length;
	}
	function getTag(value) {
		return value == null ? value === void 0 ? "[object Undefined]" : "[object Null]" : Object.prototype.toString.call(value);
	}
	var INCORRECT_INDEX_TYPE = "Incorrect 'index' type";
	var INVALID_DOC_INDEX = "Invalid doc index: must be a non-negative integer within the bounds of the docs array";
	var LOGICAL_SEARCH_INVALID_QUERY_FOR_KEY = (key) => `Invalid value for key ${key}`;
	var PATTERN_LENGTH_TOO_LARGE = (max) => `Pattern length exceeds max of ${max}.`;
	var MISSING_KEY_PROPERTY = (name) => `Missing ${name} property in key`;
	var INVALID_KEY_WEIGHT_VALUE = (key) => `Property 'weight' in key '${key}' must be a positive integer`;
	var FUSE_MATCH_TOKEN_SEARCH_UNSUPPORTED = "Fuse.match does not support useTokenSearch: token search requires corpus-level statistics (df, fieldCount) that a one-off string comparison does not have. Use new Fuse(...).search(...) instead.";
	var hasOwn = Object.prototype.hasOwnProperty;
	var KeyStore = class {
		constructor(keys) {
			this._keys = [];
			this._keyMap = {};
			let totalWeight = 0;
			keys.forEach((key) => {
				const obj = createKey(key);
				this._keys.push(obj);
				this._keyMap[obj.id] = obj;
				totalWeight += obj.weight;
			});
			this._keys.forEach((key) => {
				key.weight /= totalWeight;
			});
		}
		get(keyId) {
			return this._keyMap[keyId];
		}
		keys() {
			return this._keys;
		}
		toJSON() {
			return JSON.stringify(this._keys);
		}
	};
	function createKey(key) {
		let path = null;
		let id = null;
		let src = null;
		let weight = 1;
		let getFn = null;
		if (isString(key) || isArray(key)) {
			src = key;
			path = createKeyPath(key);
			id = createKeyId(key);
		} else {
			if (!hasOwn.call(key, "name")) throw new Error(MISSING_KEY_PROPERTY("name"));
			const name = key.name;
			src = name;
			if (hasOwn.call(key, "weight") && key.weight !== void 0) {
				weight = key.weight;
				if (weight <= 0) throw new Error(INVALID_KEY_WEIGHT_VALUE(createKeyId(name)));
			}
			path = createKeyPath(name);
			id = createKeyId(name);
			getFn = key.getFn ?? null;
		}
		return {
			path,
			id,
			weight,
			src,
			getFn
		};
	}
	function createKeyPath(key) {
		return isArray(key) ? key : key.split(".");
	}
	function createKeyId(key) {
		return isArray(key) ? key.join(".") : key;
	}
	function get(obj, path) {
		const list = [];
		let arr = false;
		const deepGet = (obj, path, index, arrayIndex) => {
			if (!isDefined(obj)) return;
			if (!path[index]) list.push(arrayIndex !== void 0 ? {
				v: obj,
				i: arrayIndex
			} : obj);
			else {
				const value = obj[path[index]];
				if (!isDefined(value)) return;
				if (index === path.length - 1 && (isString(value) || isNumber(value) || isBoolean(value) || typeof value === "bigint")) list.push(arrayIndex !== void 0 ? {
					v: toString(value),
					i: arrayIndex
				} : toString(value));
				else if (isArray(value)) {
					arr = true;
					for (let i = 0, len = value.length; i < len; i += 1) deepGet(value[i], path, index + 1, i);
				} else if (path.length) deepGet(value, path, index + 1, arrayIndex);
			}
		};
		deepGet(obj, isString(path) ? path.split(".") : path, 0);
		return arr ? list : list[0];
	}
	var MatchOptions = {
		includeMatches: false,
		findAllMatches: false,
		minMatchCharLength: 1
	};
	var BasicOptions = {
		isCaseSensitive: false,
		ignoreDiacritics: false,
		includeScore: false,
		keys: [],
		shouldSort: true,
		sortFn: (a, b) => a.score === b.score ? a.idx < b.idx ? -1 : 1 : a.score < b.score ? -1 : 1
	};
	var FuzzyOptions = {
		location: 0,
		threshold: .6,
		distance: 100
	};
	var AdvancedOptions = {
		useExtendedSearch: false,
		useTokenSearch: false,
		tokenize: void 0,
		tokenMatch: "any",
		getFn: get,
		ignoreLocation: false,
		ignoreFieldNorm: false,
		fieldNormWeight: 1
	};
	var Config = Object.freeze({
		...BasicOptions,
		...MatchOptions,
		...FuzzyOptions,
		...AdvancedOptions
	});
	function isWordSeparator(code) {
		return code >= 9 && code <= 13 || code === 32 || code === 160;
	}
	function norm(weight = 1, mantissa = 3) {
		const cache = /* @__PURE__ */ new Map();
		const m = Math.pow(10, mantissa);
		return {
			get(value) {
				let numTokens = 0;
				let inWord = false;
				for (let i = 0; i < value.length; i++) if (!isWordSeparator(value.charCodeAt(i))) {
					if (!inWord) {
						numTokens++;
						inWord = true;
					}
				} else inWord = false;
				if (numTokens === 0) numTokens = 1;
				if (cache.has(numTokens)) return cache.get(numTokens);
				const n = Math.round(m / Math.pow(numTokens, .5 * weight)) / m;
				cache.set(numTokens, n);
				return n;
			},
			clear() {
				cache.clear();
			}
		};
	}
	var FuseIndex = class {
		constructor({ getFn = Config.getFn, fieldNormWeight = Config.fieldNormWeight } = {}) {
			this.norm = norm(fieldNormWeight, 3);
			this.getFn = getFn;
			this.isCreated = false;
			this.docs = [];
			this.keys = [];
			this._keysMap = {};
			this.setIndexRecords();
		}
		setSources(docs = []) {
			this.docs = docs;
		}
		setIndexRecords(records = []) {
			this.records = records;
		}
		setKeys(keys = []) {
			this.keys = keys;
			this._keysMap = {};
			keys.forEach((key, idx) => {
				this._keysMap[key.id] = idx;
			});
		}
		create() {
			if (this.isCreated || !this.docs.length) return;
			this.isCreated = true;
			const len = this.docs.length;
			this.records = new Array(len);
			let recordCount = 0;
			if (isString(this.docs[0])) for (let i = 0; i < len; i++) {
				const record = this._createStringRecord(this.docs[i], i);
				if (record) this.records[recordCount++] = record;
			}
			else for (let i = 0; i < len; i++) this.records[recordCount++] = this._createObjectRecord(this.docs[i], i);
			this.records.length = recordCount;
			this.norm.clear();
		}
		add(doc, docIndex) {
			if (!Number.isInteger(docIndex) || docIndex < 0) throw new Error(INVALID_DOC_INDEX);
			if (isString(doc)) {
				const record = this._createStringRecord(doc, docIndex);
				if (record) this.records.push(record);
				return record;
			}
			const record = this._createObjectRecord(doc, docIndex);
			this.records.push(record);
			return record;
		}
		removeAt(idx) {
			if (!Number.isInteger(idx) || idx < 0) throw new Error(INVALID_DOC_INDEX);
			for (let i = 0, len = this.records.length; i < len; i += 1) if (this.records[i].i === idx) {
				this.records.splice(i, 1);
				break;
			}
			for (let i = 0, len = this.records.length; i < len; i += 1) if (this.records[i].i > idx) this.records[i].i -= 1;
		}
		removeAll(indices) {
			const toRemove = /* @__PURE__ */ new Set();
			for (const v of indices) if (Number.isInteger(v) && v >= 0) toRemove.add(v);
			if (toRemove.size === 0) return;
			this.records = this.records.filter((r) => !toRemove.has(r.i));
			const sorted = Array.from(toRemove).sort((a, b) => a - b);
			for (const record of this.records) {
				let lo = 0;
				let hi = sorted.length;
				while (lo < hi) {
					const mid = lo + hi >>> 1;
					if (sorted[mid] < record.i) lo = mid + 1;
					else hi = mid;
				}
				record.i -= lo;
			}
		}
		getValueForItemAtKeyId(item, keyId) {
			return item[this._keysMap[keyId]];
		}
		size() {
			return this.records.length;
		}
		_createStringRecord(doc, docIndex) {
			if (!isDefined(doc) || isBlank$2(doc)) return null;
			return {
				v: doc,
				i: docIndex,
				n: this.norm.get(doc)
			};
		}
		_createObjectRecord(doc, docIndex) {
			const record = {
				i: docIndex,
				$: {}
			};
			for (let keyIndex = 0, keyLen = this.keys.length; keyIndex < keyLen; keyIndex++) {
				const key = this.keys[keyIndex];
				const value = key.getFn ? key.getFn(doc) : this.getFn(doc, key.path);
				if (!isDefined(value)) continue;
				if (isArray(value)) {
					const subRecords = [];
					for (let i = 0, len = value.length; i < len; i += 1) {
						const item = value[i];
						if (!isDefined(item)) continue;
						if (isString(item)) {
							if (!isBlank$2(item)) {
								const subRecord = {
									v: item,
									i,
									n: this.norm.get(item)
								};
								subRecords.push(subRecord);
							}
						} else if (isDefined(item.v)) {
							const text = isString(item.v) ? item.v : toString(item.v);
							if (!isBlank$2(text)) {
								const subRecord = {
									v: text,
									i: item.i,
									n: this.norm.get(text)
								};
								subRecords.push(subRecord);
							}
						}
					}
					record.$[keyIndex] = subRecords;
				} else if (isString(value) && !isBlank$2(value)) {
					const subRecord = {
						v: value,
						n: this.norm.get(value)
					};
					record.$[keyIndex] = subRecord;
				}
			}
			return record;
		}
		toJSON() {
			return {
				keys: this.keys.map(({ getFn, ...key }) => key),
				records: this.records
			};
		}
	};
	function createIndex(keys, docs, { getFn = Config.getFn, fieldNormWeight = Config.fieldNormWeight } = {}) {
		const myIndex = new FuseIndex({
			getFn,
			fieldNormWeight
		});
		myIndex.setKeys(keys.map(createKey));
		myIndex.setSources(docs);
		myIndex.create();
		return myIndex;
	}
	function parseIndex(data, { getFn = Config.getFn, fieldNormWeight = Config.fieldNormWeight } = {}) {
		const { keys, records } = data;
		const myIndex = new FuseIndex({
			getFn,
			fieldNormWeight
		});
		myIndex.setKeys(keys);
		myIndex.setIndexRecords(records);
		return myIndex;
	}
	function convertMaskToIndices(matchmask = [], minMatchCharLength = Config.minMatchCharLength) {
		const indices = [];
		let start = -1;
		let end = -1;
		let i = 0;
		for (let len = matchmask.length; i < len; i += 1) {
			const match = matchmask[i];
			if (match && start === -1) start = i;
			else if (!match && start !== -1) {
				end = i - 1;
				if (end - start + 1 >= minMatchCharLength) indices.push([start, end]);
				start = -1;
			}
		}
		if (matchmask[i - 1] && i - start >= minMatchCharLength) indices.push([start, i - 1]);
		return indices;
	}
	function search(text, pattern, patternAlphabet, { location = Config.location, distance = Config.distance, threshold = Config.threshold, findAllMatches = Config.findAllMatches, minMatchCharLength = Config.minMatchCharLength, includeMatches = Config.includeMatches, ignoreLocation = Config.ignoreLocation } = {}) {
		if (pattern.length > 32) throw new Error(PATTERN_LENGTH_TOO_LARGE(32));
		const patternLen = pattern.length;
		const textLen = text.length;
		const expectedLocation = Math.max(0, Math.min(location, textLen));
		let currentThreshold = threshold;
		let bestLocation = expectedLocation;
		const calcScore = (errors, currentLocation) => {
			const accuracy = errors / patternLen;
			if (ignoreLocation) return accuracy;
			const proximity = Math.abs(expectedLocation - currentLocation);
			if (!distance) return proximity ? 1 : accuracy;
			return accuracy + proximity / distance;
		};
		const computeMatches = minMatchCharLength > 1 || includeMatches;
		const matchMask = computeMatches ? Array(textLen) : [];
		let index;
		while ((index = text.indexOf(pattern, bestLocation)) > -1) {
			const score = calcScore(0, index);
			currentThreshold = Math.min(score, currentThreshold);
			bestLocation = index + patternLen;
			if (computeMatches) {
				let i = 0;
				while (i < patternLen) {
					matchMask[index + i] = 1;
					i += 1;
				}
			}
		}
		bestLocation = -1;
		let lastBitArr = [];
		let finalScore = 1;
		let bestErrors = 0;
		let binMax = patternLen + textLen;
		const mask = 1 << patternLen - 1;
		for (let i = 0; i < patternLen; i += 1) {
			let binMin = 0;
			let binMid = binMax;
			while (binMin < binMid) {
				if (calcScore(i, expectedLocation + binMid) <= currentThreshold) binMin = binMid;
				else binMax = binMid;
				binMid = Math.floor((binMax - binMin) / 2 + binMin);
			}
			binMax = binMid;
			let start = Math.max(1, expectedLocation - binMid + 1);
			const finish = findAllMatches ? textLen : Math.min(expectedLocation + binMid, textLen) + patternLen;
			const bitArr = Array(finish + 2);
			bitArr[finish + 1] = (1 << i) - 1;
			for (let j = finish; j >= start; j -= 1) {
				const currentLocation = j - 1;
				const charMatch = patternAlphabet[text[currentLocation]];
				bitArr[j] = (bitArr[j + 1] << 1 | 1) & charMatch;
				if (i) bitArr[j] |= (lastBitArr[j + 1] | lastBitArr[j]) << 1 | 1 | lastBitArr[j + 1];
				if (bitArr[j] & mask) {
					finalScore = calcScore(i, currentLocation);
					if (finalScore <= currentThreshold) {
						currentThreshold = finalScore;
						bestLocation = currentLocation;
						bestErrors = i;
						if (bestLocation <= expectedLocation) break;
						start = Math.max(1, 2 * expectedLocation - bestLocation);
					}
				}
			}
			if (calcScore(i + 1, expectedLocation) > currentThreshold) break;
			lastBitArr = bitArr;
		}
		if (computeMatches && bestLocation >= 0) {
			const matchEnd = Math.min(textLen - 1, bestLocation + patternLen - 1 + bestErrors);
			for (let k = bestLocation; k <= matchEnd; k += 1) if (patternAlphabet[text[k]]) matchMask[k] = 1;
		}
		const result = {
			isMatch: bestLocation >= 0,
			score: Math.max(.001, finalScore)
		};
		if (computeMatches) {
			const indices = convertMaskToIndices(matchMask, minMatchCharLength);
			if (!indices.length) result.isMatch = false;
			else if (includeMatches) result.indices = indices;
		}
		return result;
	}
	function createPatternAlphabet(pattern) {
		const mask = {};
		for (let i = 0, len = pattern.length; i < len; i += 1) {
			const char = pattern.charAt(i);
			mask[char] = (mask[char] || 0) | 1 << len - i - 1;
		}
		return mask;
	}
	function mergeIndices(indices) {
		if (indices.length <= 1) return indices;
		indices.sort((a, b) => a[0] - b[0] || a[1] - b[1]);
		const merged = [indices[0]];
		for (let i = 1, len = indices.length; i < len; i += 1) {
			const last = merged[merged.length - 1];
			const curr = indices[i];
			if (curr[0] <= last[1] + 1) last[1] = Math.max(last[1], curr[1]);
			else merged.push(curr);
		}
		return merged;
	}
	var NON_DECOMPOSABLE_MAP = {
		"ł": "l",
		"Ł": "L",
		"đ": "d",
		"Đ": "D",
		"ø": "o",
		"Ø": "O",
		"ħ": "h",
		"Ħ": "H",
		"ŧ": "t",
		"Ŧ": "T",
		"ı": "i",
		"ß": "ss"
	};
	var NON_DECOMPOSABLE_RE = new RegExp("[" + Object.keys(NON_DECOMPOSABLE_MAP).join("") + "]", "g");
	var stripDiacritics = typeof String.prototype.normalize === "function" ? (str) => str.normalize("NFD").replace(/[\u0300-\u036F\u0483-\u0489\u0591-\u05BD\u05BF\u05C1\u05C2\u05C4\u05C5\u05C7\u0610-\u061A\u064B-\u065F\u0670\u06D6-\u06DC\u06DF-\u06E4\u06E7\u06E8\u06EA-\u06ED\u0711\u0730-\u074A\u07A6-\u07B0\u07EB-\u07F3\u07FD\u0816-\u0819\u081B-\u0823\u0825-\u0827\u0829-\u082D\u0859-\u085B\u08D3-\u08E1\u08E3-\u0903\u093A-\u093C\u093E-\u094F\u0951-\u0957\u0962\u0963\u0981-\u0983\u09BC\u09BE-\u09C4\u09C7\u09C8\u09CB-\u09CD\u09D7\u09E2\u09E3\u09FE\u0A01-\u0A03\u0A3C\u0A3E-\u0A42\u0A47\u0A48\u0A4B-\u0A4D\u0A51\u0A70\u0A71\u0A75\u0A81-\u0A83\u0ABC\u0ABE-\u0AC5\u0AC7-\u0AC9\u0ACB-\u0ACD\u0AE2\u0AE3\u0AFA-\u0AFF\u0B01-\u0B03\u0B3C\u0B3E-\u0B44\u0B47\u0B48\u0B4B-\u0B4D\u0B56\u0B57\u0B62\u0B63\u0B82\u0BBE-\u0BC2\u0BC6-\u0BC8\u0BCA-\u0BCD\u0BD7\u0C00-\u0C04\u0C3E-\u0C44\u0C46-\u0C48\u0C4A-\u0C4D\u0C55\u0C56\u0C62\u0C63\u0C81-\u0C83\u0CBC\u0CBE-\u0CC4\u0CC6-\u0CC8\u0CCA-\u0CCD\u0CD5\u0CD6\u0CE2\u0CE3\u0D00-\u0D03\u0D3B\u0D3C\u0D3E-\u0D44\u0D46-\u0D48\u0D4A-\u0D4D\u0D57\u0D62\u0D63\u0D82\u0D83\u0DCA\u0DCF-\u0DD4\u0DD6\u0DD8-\u0DDF\u0DF2\u0DF3\u0E31\u0E34-\u0E3A\u0E47-\u0E4E\u0EB1\u0EB4-\u0EB9\u0EBB\u0EBC\u0EC8-\u0ECD\u0F18\u0F19\u0F35\u0F37\u0F39\u0F3E\u0F3F\u0F71-\u0F84\u0F86\u0F87\u0F8D-\u0F97\u0F99-\u0FBC\u0FC6\u102B-\u103E\u1056-\u1059\u105E-\u1060\u1062-\u1064\u1067-\u106D\u1071-\u1074\u1082-\u108D\u108F\u109A-\u109D\u135D-\u135F\u1712-\u1714\u1732-\u1734\u1752\u1753\u1772\u1773\u17B4-\u17D3\u17DD\u180B-\u180D\u1885\u1886\u18A9\u1920-\u192B\u1930-\u193B\u1A17-\u1A1B\u1A55-\u1A5E\u1A60-\u1A7C\u1A7F\u1AB0-\u1ABE\u1B00-\u1B04\u1B34-\u1B44\u1B6B-\u1B73\u1B80-\u1B82\u1BA1-\u1BAD\u1BE6-\u1BF3\u1C24-\u1C37\u1CD0-\u1CD2\u1CD4-\u1CE8\u1CED\u1CF2-\u1CF4\u1CF7-\u1CF9\u1DC0-\u1DF9\u1DFB-\u1DFF\u20D0-\u20F0\u2CEF-\u2CF1\u2D7F\u2DE0-\u2DFF\u302A-\u302F\u3099\u309A\uA66F-\uA672\uA674-\uA67D\uA69E\uA69F\uA6F0\uA6F1\uA802\uA806\uA80B\uA823-\uA827\uA880\uA881\uA8B4-\uA8C5\uA8E0-\uA8F1\uA8FF\uA926-\uA92D\uA947-\uA953\uA980-\uA983\uA9B3-\uA9C0\uA9E5\uAA29-\uAA36\uAA43\uAA4C\uAA4D\uAA7B-\uAA7D\uAAB0\uAAB2-\uAAB4\uAAB7\uAAB8\uAABE\uAABF\uAAC1\uAAEB-\uAAEF\uAAF5\uAAF6\uABE3-\uABEA\uABEC\uABED\uFB1E\uFE00-\uFE0F\uFE20-\uFE2F]/g, "").replace(NON_DECOMPOSABLE_RE, (ch) => NON_DECOMPOSABLE_MAP[ch]) : (str) => str;
	var BitapSearch = class {
		constructor(pattern, { location = Config.location, threshold = Config.threshold, distance = Config.distance, includeMatches = Config.includeMatches, findAllMatches = Config.findAllMatches, minMatchCharLength = Config.minMatchCharLength, isCaseSensitive = Config.isCaseSensitive, ignoreDiacritics = Config.ignoreDiacritics, ignoreLocation = Config.ignoreLocation } = {}) {
			this.options = {
				location,
				threshold,
				distance,
				includeMatches,
				findAllMatches,
				minMatchCharLength,
				isCaseSensitive,
				ignoreDiacritics,
				ignoreLocation
			};
			pattern = isCaseSensitive ? pattern : pattern.toLowerCase();
			pattern = ignoreDiacritics ? stripDiacritics(pattern) : pattern;
			this.pattern = pattern;
			this.chunks = [];
			if (!this.pattern.length) return;
			const addChunk = (pattern, startIndex) => {
				this.chunks.push({
					pattern,
					alphabet: createPatternAlphabet(pattern),
					startIndex
				});
			};
			const len = this.pattern.length;
			if (len > 32) {
				let i = 0;
				const remainder = len % 32;
				const end = len - remainder;
				while (i < end) {
					addChunk(this.pattern.substr(i, 32), i);
					i += 32;
				}
				if (remainder) {
					const startIndex = len - 32;
					addChunk(this.pattern.substr(startIndex), startIndex);
				}
			} else addChunk(this.pattern, 0);
		}
		searchIn(text) {
			const { isCaseSensitive, ignoreDiacritics, includeMatches } = this.options;
			text = isCaseSensitive ? text : text.toLowerCase();
			text = ignoreDiacritics ? stripDiacritics(text) : text;
			if (this.pattern === text) {
				if (text.length < this.options.minMatchCharLength) return {
					isMatch: false,
					score: 1
				};
				const result = {
					isMatch: true,
					score: 0
				};
				if (includeMatches) result.indices = [[0, text.length - 1]];
				return result;
			}
			const { location, distance, threshold, findAllMatches, minMatchCharLength, ignoreLocation } = this.options;
			const allIndices = [];
			let totalScore = 0;
			let hasMatches = false;
			this.chunks.forEach(({ pattern, alphabet, startIndex }) => {
				const { isMatch, score, indices } = search(text, pattern, alphabet, {
					location: location + startIndex,
					distance,
					threshold,
					findAllMatches,
					minMatchCharLength,
					includeMatches,
					ignoreLocation
				});
				if (isMatch) hasMatches = true;
				totalScore += score;
				if (isMatch && indices) allIndices.push(...indices);
			});
			const result = {
				isMatch: hasMatches,
				score: hasMatches ? totalScore / this.chunks.length : 1
			};
			if (hasMatches && includeMatches) result.indices = mergeIndices(allIndices);
			return result;
		}
	};
	var MULTI_MATCH_TYPES = /* @__PURE__ */ new Set(["fuzzy", "include"]);
	function isInverse(type) {
		return type.startsWith("inverse");
	}
	var matchers = [
		{
			type: "exact",
			multiRegex: /^="(.*)"$/,
			singleRegex: /^=(.*)$/,
			create: (pattern) => ({
				type: "exact",
				search(text) {
					const isMatch = text === pattern;
					return {
						isMatch,
						score: isMatch ? 0 : 1,
						indices: [0, pattern.length - 1]
					};
				}
			})
		},
		{
			type: "include",
			multiRegex: /^'"(.*)"$/,
			singleRegex: /^'(.*)$/,
			create: (pattern) => ({
				type: "include",
				search(text) {
					let location = 0;
					let index;
					const indices = [];
					const patternLen = pattern.length;
					while ((index = text.indexOf(pattern, location)) > -1) {
						location = index + patternLen;
						indices.push([index, location - 1]);
					}
					const isMatch = !!indices.length;
					return {
						isMatch,
						score: isMatch ? 0 : 1,
						indices
					};
				}
			})
		},
		{
			type: "prefix-exact",
			multiRegex: /^\^"(.*)"$/,
			singleRegex: /^\^(.*)$/,
			create: (pattern) => ({
				type: "prefix-exact",
				search(text) {
					const isMatch = text.startsWith(pattern);
					return {
						isMatch,
						score: isMatch ? 0 : 1,
						indices: [0, pattern.length - 1]
					};
				}
			})
		},
		{
			type: "inverse-prefix-exact",
			multiRegex: /^!\^"(.*)"$/,
			singleRegex: /^!\^(.*)$/,
			create: (pattern) => ({
				type: "inverse-prefix-exact",
				search(text) {
					const isMatch = !text.startsWith(pattern);
					return {
						isMatch,
						score: isMatch ? 0 : 1,
						indices: [0, text.length - 1]
					};
				}
			})
		},
		{
			type: "inverse-suffix-exact",
			multiRegex: /^!"(.*)"\$$/,
			singleRegex: /^!(.*)\$$/,
			create: (pattern) => ({
				type: "inverse-suffix-exact",
				search(text) {
					const isMatch = !text.endsWith(pattern);
					return {
						isMatch,
						score: isMatch ? 0 : 1,
						indices: [0, text.length - 1]
					};
				}
			})
		},
		{
			type: "suffix-exact",
			multiRegex: /^"(.*)"\$$/,
			singleRegex: /^(.*)\$$/,
			create: (pattern) => ({
				type: "suffix-exact",
				search(text) {
					const isMatch = text.endsWith(pattern);
					return {
						isMatch,
						score: isMatch ? 0 : 1,
						indices: [text.length - pattern.length, text.length - 1]
					};
				}
			})
		},
		{
			type: "inverse-exact",
			multiRegex: /^!"(.*)"$/,
			singleRegex: /^!(.*)$/,
			create: (pattern) => ({
				type: "inverse-exact",
				search(text) {
					const isMatch = text.indexOf(pattern) === -1;
					return {
						isMatch,
						score: isMatch ? 0 : 1,
						indices: [0, text.length - 1]
					};
				}
			})
		},
		{
			type: "fuzzy",
			multiRegex: /^"(.*)"$/,
			singleRegex: /^(.*)$/,
			create: (pattern, options = {}) => {
				const bitap = new BitapSearch(pattern, {
					location: options.location ?? Config.location,
					threshold: options.threshold ?? Config.threshold,
					distance: options.distance ?? Config.distance,
					includeMatches: options.includeMatches ?? Config.includeMatches,
					findAllMatches: options.findAllMatches ?? Config.findAllMatches,
					minMatchCharLength: options.minMatchCharLength ?? Config.minMatchCharLength,
					isCaseSensitive: options.isCaseSensitive ?? Config.isCaseSensitive,
					ignoreDiacritics: options.ignoreDiacritics ?? Config.ignoreDiacritics,
					ignoreLocation: options.ignoreLocation ?? Config.ignoreLocation
				});
				return {
					type: "fuzzy",
					search(text) {
						return bitap.searchIn(text);
					}
				};
			}
		}
	];
	var matchersLen = matchers.length;
	var ESCAPED_PIPE = "\0";
	var OR_TOKEN = "|";
	function tokenize(pattern) {
		const tokens = [];
		const len = pattern.length;
		let i = 0;
		while (i < len) {
			while (i < len && pattern[i] === " ") i++;
			if (i >= len) break;
			let j = i;
			while (j < len && pattern[j] !== " " && pattern[j] !== "\"") j++;
			if (j < len && pattern[j] === "\"") {
				j++;
				while (j < len) {
					if (pattern[j] === "\"") {
						const next = j + 1;
						if (next >= len || pattern[next] === " ") {
							j++;
							break;
						}
						if (pattern[next] === "$" && (next + 1 >= len || pattern[next + 1] === " ")) {
							j += 2;
							break;
						}
					}
					j++;
				}
				tokens.push(pattern.substring(i, j));
				i = j;
			} else {
				while (j < len && pattern[j] !== " ") j++;
				tokens.push(pattern.substring(i, j));
				i = j;
			}
		}
		return tokens;
	}
	function getMatch(pattern, exp) {
		const matches = pattern.match(exp);
		return matches ? matches[1] : null;
	}
	function parseQuery(pattern, options = {}) {
		return pattern.replace(/\\\|/g, ESCAPED_PIPE).split(OR_TOKEN).map((item) => {
			const query = tokenize(item.replace(/\u0000/g, "|").trim()).filter((item) => item && !!item.trim());
			const results = [];
			for (let i = 0, len = query.length; i < len; i += 1) {
				const queryItem = query[i];
				let found = false;
				let idx = -1;
				while (!found && ++idx < matchersLen) {
					const def = matchers[idx];
					const token = getMatch(queryItem, def.multiRegex);
					if (token) {
						results.push(def.create(token, options));
						found = true;
					}
				}
				if (found) continue;
				idx = -1;
				while (++idx < matchersLen) {
					const def = matchers[idx];
					const token = getMatch(queryItem, def.singleRegex);
					if (token) {
						results.push(def.create(token, options));
						break;
					}
				}
			}
			return results;
		});
	}
	var ExtendedSearch = class {
		constructor(pattern, { isCaseSensitive = Config.isCaseSensitive, ignoreDiacritics = Config.ignoreDiacritics, includeMatches = Config.includeMatches, minMatchCharLength = Config.minMatchCharLength, ignoreLocation = Config.ignoreLocation, findAllMatches = Config.findAllMatches, location = Config.location, threshold = Config.threshold, distance = Config.distance } = {}) {
			this.query = null;
			this.options = {
				isCaseSensitive,
				ignoreDiacritics,
				includeMatches,
				minMatchCharLength,
				findAllMatches,
				ignoreLocation,
				location,
				threshold,
				distance
			};
			pattern = isCaseSensitive ? pattern : pattern.toLowerCase();
			pattern = ignoreDiacritics ? stripDiacritics(pattern) : pattern;
			this.pattern = pattern;
			this.query = parseQuery(this.pattern, this.options);
		}
		static condition(_, options) {
			return options.useExtendedSearch;
		}
		searchIn(text) {
			const query = this.query;
			if (!query) return {
				isMatch: false,
				score: 1
			};
			const { includeMatches, isCaseSensitive, ignoreDiacritics } = this.options;
			text = isCaseSensitive ? text : text.toLowerCase();
			text = ignoreDiacritics ? stripDiacritics(text) : text;
			let numMatches = 0;
			const allIndices = [];
			let totalScore = 0;
			let hasInverse = false;
			for (let i = 0, qLen = query.length; i < qLen; i += 1) {
				const searchers = query[i];
				allIndices.length = 0;
				numMatches = 0;
				hasInverse = false;
				for (let j = 0, pLen = searchers.length; j < pLen; j += 1) {
					const matcher = searchers[j];
					const { isMatch, indices, score } = matcher.search(text);
					if (isMatch) {
						numMatches += 1;
						totalScore += score;
						if (isInverse(matcher.type)) hasInverse = true;
						if (includeMatches) if (MULTI_MATCH_TYPES.has(matcher.type)) allIndices.push(...indices);
						else allIndices.push(indices);
					} else {
						totalScore = 0;
						numMatches = 0;
						allIndices.length = 0;
						hasInverse = false;
						break;
					}
				}
				if (numMatches) {
					const result = {
						isMatch: true,
						score: totalScore / numMatches
					};
					if (hasInverse) result.hasInverse = true;
					if (includeMatches) result.indices = mergeIndices(allIndices);
					return result;
				}
			}
			return {
				isMatch: false,
				score: 1
			};
		}
	};
	var registeredSearchers = [];
	function register(...args) {
		registeredSearchers.push(...args);
	}
	function createSearcher(pattern, options) {
		for (let i = 0, len = registeredSearchers.length; i < len; i += 1) {
			const searcherClass = registeredSearchers[i];
			if (searcherClass.condition(pattern, options)) return new searcherClass(pattern, options);
		}
		return new BitapSearch(pattern, options);
	}
	var LogicalOperator = {
		AND: "$and",
		OR: "$or"
	};
	var KeyType = {
		PATH: "$path",
		PATTERN: "$val"
	};
	var isExpression = (query) => !!(query[LogicalOperator.AND] || query[LogicalOperator.OR]);
	var isPath = (query) => !!query[KeyType.PATH];
	var isLeaf = (query) => !isArray(query) && isObject(query) && !isExpression(query);
	var convertToExplicit = (query) => ({ [LogicalOperator.AND]: Object.keys(query).map((key) => ({ [key]: query[key] })) });
	function parse(query, options, { auto = true } = {}) {
		const next = (query) => {
			if (isString(query)) {
				const obj = {
					keyId: null,
					pattern: query
				};
				if (auto) obj.searcher = createSearcher(query, options);
				return obj;
			}
			const keys = Object.keys(query);
			const isQueryPath = isPath(query);
			if (!isQueryPath && keys.length > 1 && !isExpression(query)) return next(convertToExplicit(query));
			if (isLeaf(query)) {
				const key = isQueryPath ? query[KeyType.PATH] : keys[0];
				const pattern = isQueryPath ? query[KeyType.PATTERN] : query[key];
				if (!isString(pattern)) throw new Error(LOGICAL_SEARCH_INVALID_QUERY_FOR_KEY(key));
				const obj = {
					keyId: createKeyId(key),
					pattern
				};
				if (auto) obj.searcher = createSearcher(pattern, options);
				return obj;
			}
			const node = {
				children: [],
				operator: keys[0]
			};
			keys.forEach((key) => {
				const value = query[key];
				if (isArray(value)) value.forEach((item) => {
					node.children.push(next(item));
				});
			});
			return node;
		};
		if (!isExpression(query)) query = convertToExplicit(query);
		return next(query);
	}
	function computeScoreSingle(matches, { ignoreFieldNorm = Config.ignoreFieldNorm }) {
		let totalScore = 1;
		matches.forEach(({ key, norm, score }) => {
			const weight = key ? key.weight : null;
			totalScore *= Math.pow(score === 0 && weight ? Number.EPSILON : score, (weight || 1) * (ignoreFieldNorm ? 1 : norm));
		});
		return totalScore;
	}
	function computeScore(results, { ignoreFieldNorm = Config.ignoreFieldNorm }) {
		results.forEach((result) => {
			result.score = computeScoreSingle(result.matches, { ignoreFieldNorm });
		});
	}
	var MaxHeap = class {
		constructor(limit, comparator) {
			this.limit = limit;
			this.heap = [];
			this.comparator = comparator;
		}
		get size() {
			return this.heap.length;
		}
		insert(item) {
			if (this.size < this.limit) {
				this.heap.push(item);
				this._bubbleUp(this.size - 1);
			} else if (this.comparator(item, this.heap[0]) < 0) {
				this.heap[0] = item;
				this._sinkDown(0);
			}
		}
		extractSorted() {
			return this.heap.sort(this.comparator);
		}
		_bubbleUp(i) {
			const heap = this.heap;
			while (i > 0) {
				const parent = i - 1 >> 1;
				if (this.comparator(heap[i], heap[parent]) <= 0) break;
				const tmp = heap[i];
				heap[i] = heap[parent];
				heap[parent] = tmp;
				i = parent;
			}
		}
		_sinkDown(i) {
			const heap = this.heap;
			const len = heap.length;
			let largest = i;
			do {
				i = largest;
				const left = 2 * i + 1;
				const right = 2 * i + 2;
				if (left < len && this.comparator(heap[left], heap[largest]) > 0) largest = left;
				if (right < len && this.comparator(heap[right], heap[largest]) > 0) largest = right;
				if (largest !== i) {
					const tmp = heap[i];
					heap[i] = heap[largest];
					heap[largest] = tmp;
				}
			} while (largest !== i);
		}
	};
	function formatMatches(result) {
		const matches = [];
		result.matches.forEach((match) => {
			if (!isDefined(match.indices) || !match.indices.length) return;
			const obj = {
				indices: match.indices,
				value: match.value
			};
			if (match.key) obj.key = match.key.id;
			if (match.idx > -1) obj.refIndex = match.idx;
			matches.push(obj);
		});
		return matches;
	}
	function format(results, docs, { includeMatches = Config.includeMatches, includeScore = Config.includeScore } = {}) {
		return results.map((result) => {
			const { idx } = result;
			const data = {
				item: docs[idx],
				refIndex: idx
			};
			if (includeMatches) data.matches = formatMatches(result);
			if (includeScore) data.score = result.score;
			return data;
		});
	}
	var DEFAULT_TOKEN = /[\p{L}\p{M}\p{N}_]+/gu;
	var warned$1 = /* @__PURE__ */ new WeakSet();
	function warnNonGlobal(regex) {
		if (!warned$1.has(regex)) {
			warned$1.add(regex);
			console.warn(`[Fuse] tokenize regex ${regex} lacks the global flag; only the first match per text will be returned. Add the 'g' flag.`);
		}
	}
	function resolveTokenize(tokenize) {
		if (typeof tokenize === "function") {
			let validated = false;
			return (text) => {
				const result = tokenize(text);
				if (!validated) {
					validated = true;
					if (!Array.isArray(result) || result.some((t) => typeof t !== "string")) throw new Error(`[Fuse] tokenize function must return string[]; received ${Array.isArray(result) ? "array containing non-strings" : typeof result}.`);
				}
				return result;
			};
		}
		if (tokenize instanceof RegExp) {
			if (!tokenize.global) warnNonGlobal(tokenize);
			return (text) => text.match(tokenize) || [];
		}
		return (text) => text.match(DEFAULT_TOKEN) || [];
	}
	function createAnalyzer({ isCaseSensitive = false, ignoreDiacritics = false, tokenize } = {}) {
		const tokenizeFn = resolveTokenize(tokenize);
		return { tokenize(text) {
			if (!isCaseSensitive) text = text.toLowerCase();
			if (ignoreDiacritics) text = stripDiacritics(text);
			return tokenizeFn(text);
		} };
	}
	var TokenSearch = class {
		static condition(_, options) {
			return options.useTokenSearch;
		}
		constructor(pattern, options) {
			this.options = options;
			this.analyzer = createAnalyzer({
				isCaseSensitive: options.isCaseSensitive,
				ignoreDiacritics: options.ignoreDiacritics,
				tokenize: options.tokenize
			});
			const queryTerms = this.analyzer.tokenize(pattern);
			const { df, fieldCount } = options._invertedIndex;
			this.termSearchers = [];
			this.idfWeights = [];
			for (const term of queryTerms) {
				this.termSearchers.push(new BitapSearch(term, {
					location: options.location,
					threshold: options.threshold,
					distance: options.distance,
					includeMatches: options.includeMatches,
					findAllMatches: options.findAllMatches,
					minMatchCharLength: options.minMatchCharLength,
					isCaseSensitive: options.isCaseSensitive,
					ignoreDiacritics: options.ignoreDiacritics,
					ignoreLocation: true
				}));
				const docFreq = df.get(term) || 0;
				const idf = Math.log(1 + (fieldCount - docFreq + .5) / (docFreq + .5));
				this.idfWeights.push(idf);
			}
			this.combineAll = options.tokenMatch === "all";
			this.numTerms = this.termSearchers.length;
			this.useMask = this.numTerms <= 31;
		}
		searchIn(text) {
			if (!this.termSearchers.length) return {
				isMatch: false,
				score: 1
			};
			const allIndices = [];
			let weightedScore = 0;
			let maxPossibleScore = 0;
			let matchedCount = 0;
			let matchedMask = 0;
			const matchedTerms = this.combineAll && !this.useMask ? /* @__PURE__ */ new Set() : null;
			for (let i = 0; i < this.termSearchers.length; i++) {
				const result = this.termSearchers[i].searchIn(text);
				const idf = this.idfWeights[i];
				maxPossibleScore += idf;
				if (result.isMatch) {
					matchedCount++;
					weightedScore += idf * (1 - result.score);
					if (result.indices) allIndices.push(...result.indices);
					if (this.combineAll) if (this.useMask) matchedMask |= 1 << i;
					else matchedTerms.add(i);
				}
			}
			if (matchedCount === 0) return {
				isMatch: false,
				score: 1
			};
			const normalized = maxPossibleScore > 0 ? 1 - weightedScore / maxPossibleScore : 0;
			const searchResult = {
				isMatch: true,
				score: Math.max(.001, normalized)
			};
			if (this.options.includeMatches && allIndices.length) searchResult.indices = mergeIndices(allIndices);
			if (this.combineAll) {
				if (this.useMask) searchResult.matchedMask = matchedMask;
				else searchResult.matchedTerms = matchedTerms;
				searchResult.termCount = this.numTerms;
			}
			return searchResult;
		}
	};
	function addField(index, text, docIdx, analyzer) {
		const tokens = analyzer.tokenize(text);
		if (!tokens.length) return;
		index.fieldCount++;
		index.docFieldCount.set(docIdx, (index.docFieldCount.get(docIdx) || 0) + 1);
		const distinctTerms = new Set(tokens);
		let perDocTerms = index.docTermFieldHits.get(docIdx);
		if (!perDocTerms) {
			perDocTerms = /* @__PURE__ */ new Map();
			index.docTermFieldHits.set(docIdx, perDocTerms);
		}
		for (const term of distinctTerms) {
			perDocTerms.set(term, (perDocTerms.get(term) || 0) + 1);
			index.df.set(term, (index.df.get(term) || 0) + 1);
		}
	}
	function ingestRecord(index, record, keyCount, analyzer) {
		const { i: docIdx, v, $: fields } = record;
		if (v !== void 0) {
			addField(index, v, docIdx, analyzer);
			return;
		}
		if (!fields) return;
		for (let keyIdx = 0; keyIdx < keyCount; keyIdx++) {
			const value = fields[keyIdx];
			if (!value) continue;
			if (Array.isArray(value)) for (const sub of value) addField(index, sub.v, docIdx, analyzer);
			else addField(index, value.v, docIdx, analyzer);
		}
	}
	function buildInvertedIndex(records, keyCount, analyzer) {
		const index = {
			fieldCount: 0,
			df: /* @__PURE__ */ new Map(),
			docFieldCount: /* @__PURE__ */ new Map(),
			docTermFieldHits: /* @__PURE__ */ new Map()
		};
		for (const record of records) ingestRecord(index, record, keyCount, analyzer);
		return index;
	}
	function addToInvertedIndex(index, record, keyCount, analyzer) {
		ingestRecord(index, record, keyCount, analyzer);
	}
	function removeFromInvertedIndex(index, docIdx) {
		const fieldCount = index.docFieldCount.get(docIdx);
		if (fieldCount === void 0) return;
		index.fieldCount -= fieldCount;
		index.docFieldCount.delete(docIdx);
		const perDocTerms = index.docTermFieldHits.get(docIdx);
		if (!perDocTerms) return;
		for (const [term, hits] of perDocTerms) {
			const next = (index.df.get(term) || 0) - hits;
			if (next <= 0) index.df.delete(term);
			else index.df.set(term, next);
		}
		index.docTermFieldHits.delete(docIdx);
	}
	function removeAndShiftInvertedIndex(index, removedIndices) {
		if (removedIndices.length === 0) return;
		const sorted = Array.from(new Set(removedIndices)).sort((a, b) => a - b);
		for (const idx of sorted) removeFromInvertedIndex(index, idx);
		const shift = (oldIdx) => {
			let lo = 0;
			let hi = sorted.length;
			while (lo < hi) {
				const mid = lo + hi >>> 1;
				if (sorted[mid] < oldIdx) lo = mid + 1;
				else hi = mid;
			}
			return oldIdx - lo;
		};
		const firstRemoved = sorted[0];
		const shiftedDocFieldCount = /* @__PURE__ */ new Map();
		for (const [oldKey, count] of index.docFieldCount) shiftedDocFieldCount.set(oldKey > firstRemoved ? shift(oldKey) : oldKey, count);
		index.docFieldCount = shiftedDocFieldCount;
		const shiftedDocTermFieldHits = /* @__PURE__ */ new Map();
		for (const [oldKey, terms] of index.docTermFieldHits) shiftedDocTermFieldHits.set(oldKey > firstRemoved ? shift(oldKey) : oldKey, terms);
		index.docTermFieldHits = shiftedDocTermFieldHits;
	}
	var Fuse = class {
		constructor(docs, options, index) {
			this.options = {
				...Config,
				...options
			};
			if (this.options.useExtendedSearch && false);
			if (this.options.useTokenSearch && false);
			this._keyStore = new KeyStore(this.options.keys);
			this._docs = docs;
			this._myIndex = null;
			this._invertedIndex = null;
			this.setCollection(docs, index);
			this._lastQuery = null;
			this._lastSearcher = null;
		}
		_getSearcher(query) {
			if (this._lastQuery === query) return this._lastSearcher;
			const searcher = createSearcher(query, this._invertedIndex ? {
				...this.options,
				_invertedIndex: this._invertedIndex
			} : this.options);
			this._lastQuery = query;
			this._lastSearcher = searcher;
			return searcher;
		}
		setCollection(docs, index) {
			this._docs = docs;
			if (index && !(index instanceof FuseIndex)) throw new Error(INCORRECT_INDEX_TYPE);
			this._myIndex = index || createIndex(this.options.keys, this._docs, {
				getFn: this.options.getFn,
				fieldNormWeight: this.options.fieldNormWeight
			});
			if (this.options.useTokenSearch) {
				const analyzer = createAnalyzer({
					isCaseSensitive: this.options.isCaseSensitive,
					ignoreDiacritics: this.options.ignoreDiacritics,
					tokenize: this.options.tokenize
				});
				this._invertedIndex = buildInvertedIndex(this._myIndex.records, this._myIndex.keys.length, analyzer);
			}
			this._invalidateSearcherCache();
		}
		add(doc) {
			if (!isDefined(doc)) return;
			this._docs.push(doc);
			const record = this._myIndex.add(doc, this._docs.length - 1);
			if (this._invertedIndex && record) {
				const analyzer = createAnalyzer({
					isCaseSensitive: this.options.isCaseSensitive,
					ignoreDiacritics: this.options.ignoreDiacritics,
					tokenize: this.options.tokenize
				});
				addToInvertedIndex(this._invertedIndex, record, this._myIndex.keys.length, analyzer);
			}
			this._invalidateSearcherCache();
		}
		remove(predicate = () => false) {
			const results = [];
			const indicesToRemove = [];
			for (let i = 0, len = this._docs.length; i < len; i += 1) if (predicate(this._docs[i], i)) {
				results.push(this._docs[i]);
				indicesToRemove.push(i);
			}
			if (indicesToRemove.length) {
				if (this._invertedIndex) removeAndShiftInvertedIndex(this._invertedIndex, indicesToRemove);
				const toRemove = new Set(indicesToRemove);
				this._docs = this._docs.filter((_, i) => !toRemove.has(i));
				this._myIndex.removeAll(indicesToRemove);
				this._invalidateSearcherCache();
			}
			return results;
		}
		removeAt(idx) {
			if (!Number.isInteger(idx) || idx < 0 || idx >= this._docs.length) throw new Error(INVALID_DOC_INDEX);
			if (this._invertedIndex) removeAndShiftInvertedIndex(this._invertedIndex, [idx]);
			const doc = this._docs.splice(idx, 1)[0];
			this._myIndex.removeAt(idx);
			this._invalidateSearcherCache();
			return doc;
		}
		_invalidateSearcherCache() {
			this._lastQuery = null;
			this._lastSearcher = null;
		}
		getIndex() {
			return this._myIndex;
		}
		_normalizedKeys() {
			return this._myIndex.keys.map((key) => this._keyStore.get(key.id) || key);
		}
		search(query, options) {
			const { limit = -1 } = options || {};
			const { includeMatches, includeScore, shouldSort, sortFn, ignoreFieldNorm } = this.options;
			if (isString(query) && !query.trim()) {
				let docs = this._docs.map((item, idx) => ({
					item,
					refIndex: idx
				}));
				if (isNumber(limit) && limit > -1) docs = docs.slice(0, limit);
				return docs;
			}
			const useHeap = shouldSort && isNumber(limit) && limit > 0 && isString(query);
			const comparator = sortFn;
			const stable = (a, b) => comparator(a, b) || a.idx - b.idx;
			let results;
			if (useHeap) {
				const heap = new MaxHeap(limit, stable);
				if (isString(this._docs[0])) this._searchStringList(query, {
					heap,
					ignoreFieldNorm
				});
				else this._searchObjectList(query, {
					heap,
					ignoreFieldNorm
				});
				results = heap.extractSorted();
			} else {
				results = isString(query) ? isString(this._docs[0]) ? this._searchStringList(query) : this._searchObjectList(query) : this._searchLogical(query);
				computeScore(results, { ignoreFieldNorm });
				if (shouldSort) results.sort(isString(query) ? stable : comparator);
				if (isNumber(limit) && limit > -1) results = results.slice(0, limit);
			}
			return format(results, this._docs, {
				includeMatches,
				includeScore
			});
		}
		_searchStringList(query, { heap, ignoreFieldNorm } = {}) {
			const searcher = this._getSearcher(query);
			const requireAllTokens = this.options.useTokenSearch && this.options.tokenMatch === "all";
			const { records } = this._myIndex;
			const results = heap ? null : [];
			records.forEach(({ v: text, i: idx, n: norm }) => {
				if (!isDefined(text)) return;
				const searchResult = searcher.searchIn(text);
				if (searchResult.isMatch) {
					const match = {
						score: searchResult.score,
						value: text,
						norm,
						indices: searchResult.indices
					};
					if (requireAllTokens) {
						match.matchedMask = searchResult.matchedMask;
						match.matchedTerms = searchResult.matchedTerms;
						match.termCount = searchResult.termCount;
					}
					const matches = [match];
					if (!requireAllTokens || this._coversAllTokens(matches)) {
						const result = {
							item: text,
							idx,
							matches
						};
						if (heap) {
							result.score = computeScoreSingle(result.matches, { ignoreFieldNorm });
							heap.insert(result);
						} else results.push(result);
					}
				}
			});
			return results;
		}
		_searchLogical(query) {
			const expression = parse(query, this.options);
			const keys = this._normalizedKeys();
			const evaluate = (node, item, idx) => {
				if (!("children" in node)) {
					const { keyId, searcher } = node;
					let matches;
					if (keyId === null) {
						matches = [];
						keys.forEach((key, keyIndex) => {
							matches.push(...this._findMatches({
								key,
								value: item[keyIndex],
								searcher
							}));
						});
					} else matches = this._findMatches({
						key: this._keyStore.get(keyId),
						value: this._myIndex.getValueForItemAtKeyId(item, keyId),
						searcher
					});
					if (matches && matches.length) return [{
						idx,
						item,
						matches
					}];
					return [];
				}
				const { children, operator } = node;
				const res = [];
				for (let i = 0, len = children.length; i < len; i += 1) {
					const child = children[i];
					const result = evaluate(child, item, idx);
					if (result.length) res.push(...result);
					else if (operator === LogicalOperator.AND) return [];
				}
				return res;
			};
			const records = this._myIndex.records;
			const resultMap = /* @__PURE__ */ new Map();
			const results = [];
			records.forEach(({ $: item, i: idx }) => {
				if (isDefined(item)) {
					const expResults = evaluate(expression, item, idx);
					if (expResults.length) {
						if (!resultMap.has(idx)) {
							resultMap.set(idx, {
								idx,
								item,
								matches: []
							});
							results.push(resultMap.get(idx));
						}
						expResults.forEach(({ matches }) => {
							resultMap.get(idx).matches.push(...matches);
						});
					}
				}
			});
			return results;
		}
		_searchObjectList(query, { heap, ignoreFieldNorm } = {}) {
			const searcher = this._getSearcher(query);
			const requireAllTokens = this.options.useTokenSearch && this.options.tokenMatch === "all";
			const { records } = this._myIndex;
			const keys = this._normalizedKeys();
			const results = heap ? null : [];
			records.forEach(({ $: item, i: idx }) => {
				if (!isDefined(item)) return;
				const matches = [];
				let anyKeyFailed = false;
				let hasInverse = false;
				keys.forEach((key, keyIndex) => {
					const keyMatches = this._findMatches({
						key,
						value: item[keyIndex],
						searcher
					});
					if (keyMatches.length) {
						matches.push(...keyMatches);
						if (keyMatches[0].hasInverse) hasInverse = true;
					} else anyKeyFailed = true;
				});
				if (hasInverse && anyKeyFailed) return;
				if (matches.length && (!requireAllTokens || this._coversAllTokens(matches))) {
					const result = {
						idx,
						item,
						matches
					};
					if (heap) {
						result.score = computeScoreSingle(result.matches, { ignoreFieldNorm });
						heap.insert(result);
					} else results.push(result);
				}
			});
			return results;
		}
		_findMatches({ key, value, searcher }) {
			if (!isDefined(value)) return [];
			const matches = [];
			if (isArray(value)) value.forEach(({ v: text, i: idx, n: norm }) => {
				if (!isDefined(text)) return;
				const searchResult = searcher.searchIn(text);
				if (searchResult.isMatch) {
					const match = {
						score: searchResult.score,
						key,
						value: text,
						idx,
						norm,
						indices: searchResult.indices,
						hasInverse: searchResult.hasInverse
					};
					if (searchResult.termCount !== void 0) {
						match.matchedMask = searchResult.matchedMask;
						match.matchedTerms = searchResult.matchedTerms;
						match.termCount = searchResult.termCount;
					}
					matches.push(match);
				}
			});
			else {
				const { v: text, n: norm } = value;
				const searchResult = searcher.searchIn(text);
				if (searchResult.isMatch) {
					const match = {
						score: searchResult.score,
						key,
						value: text,
						norm,
						indices: searchResult.indices,
						hasInverse: searchResult.hasInverse
					};
					if (searchResult.termCount !== void 0) {
						match.matchedMask = searchResult.matchedMask;
						match.matchedTerms = searchResult.matchedTerms;
						match.termCount = searchResult.termCount;
					}
					matches.push(match);
				}
			}
			return matches;
		}
		_coversAllTokens(matches) {
			const termCount = matches.length ? matches[0].termCount : void 0;
			if (termCount === void 0) return true;
			if (termCount <= 31) {
				let coverage = 0;
				for (let i = 0; i < matches.length; i++) coverage |= matches[i].matchedMask || 0;
				return coverage === 2 ** termCount - 1;
			}
			const coverage = /* @__PURE__ */ new Set();
			for (let i = 0; i < matches.length; i++) {
				const terms = matches[i].matchedTerms;
				if (terms) for (const t of terms) coverage.add(t);
			}
			return coverage.size === termCount;
		}
	};
	Fuse.version = "7.5.0";
	Fuse.createIndex = createIndex;
	Fuse.parseIndex = parseIndex;
	Fuse.config = Config;
	Fuse.match = function(pattern, text, options) {
		if (options && options.useTokenSearch) throw new Error(FUSE_MATCH_TOKEN_SEARCH_UNSUPPORTED);
		return createSearcher(pattern, {
			...Config,
			...options
		}).searchIn(text);
	};
	Fuse.parseQuery = parse;
	register(ExtendedSearch);
	register(TokenSearch);
	Fuse.use = function(...plugins) {
		plugins.forEach((plugin) => register(plugin));
	};
	var entry_default = Fuse;
	// resources/js/components/listbox.js
	var listbox_exports = /* @__PURE__ */ __exportAll({ listbox: () => listbox });
	function listbox({ hideEmpty = false, clearOnSelect = false, autoHighlight = true, tabSelects = true, texts = {}, ...fuseOptions } = {}) {
		return {
			input: null,
			list: null,
			noRecords: null,
			items: [],
			filteredItems: [],
			index: null,
			fuse: null,
			lastInteraction: null,
			debouncedSearch: null,
			_stopListboxCommits: null,
			_itemsByElement: null,
			_typed: false,
			init() {
				this.input = queryData(this.$root, "input");
				this.list = this.$root.querySelector("[role=listbox]");
				this.noRecords = queryData(this.$root, "listbox-no-records");
				this.refreshItems();
				this._stopListboxCommits = onLivewireCommit(({ component, succeed }) => {
					succeed(() => {
						if (!this.$root?.isConnected) return;
						if (component?.el && !component.el.contains(this.$root)) return;
						const shown = new Set(this.filteredItems);
						const stale = this.items.some((item) => shown.has(item) ? item.li.hidden || item.li.dataset.index === void 0 : !item.li.hidden);
						if (this.refreshItems() || stale) this.search();
					});
				});
				this.$watch(() => this.index, (index) => {
					this.setActive(index);
				});
				this.debouncedSearch = debounce(() => this.search(), 150);
				bind(this.input, {
					["@input"](e) {
						this.lastInteraction = "keyboard";
						this._typed = e.isTrusted;
						emit(this.$root, "searched", { query: this.input.value });
						this.debouncedSearch();
					},
					["@focus"]() {
						this.search();
					},
					["@blur"]() {
						this.clear();
					},
					["@keydown.escape"](e) {
						if (this.index === null) return;
						e.preventDefault();
						this.clear();
					},
					["@keydown.arrow-up"](e) {
						if (e.isComposing || e.keyCode === 229) return;
						e.preventDefault();
						this.lastInteraction = "keyboard";
						this.prev();
					},
					["@keydown.arrow-down"](e) {
						if (e.isComposing || e.keyCode === 229) return;
						e.preventDefault();
						this.lastInteraction = "keyboard";
						this.next();
					},
					["@keydown.enter"](e) {
						if (e.isComposing || e.keyCode === 229) return;
						if (this.index === null || !this.filteredItems[this.index]) return;
						e.preventDefault();
						this.select(this.index);
					},
					["@keydown.tab"]() {
						if (tabSelects) this.select(this.index);
					}
				});
				bind(this.list, {
					["@focus"]: () => {
						if (this.index !== null) return;
						const chosen = this.filteredItems.findIndex((item) => item.el.getAttribute("aria-selected") === "true");
						if (chosen === -1) this.first();
						else this.index = chosen;
					},
					["@mouseleave"]: () => this.clear(),
					["@mousedown"]: (e) => {
						const item = e.target.closest("[role=option]");
						if (!item) return;
						const target = linkTarget(e);
						if (!target) return;
						const index = toNumber(item.dataset.index);
						if (index !== null) this.select(index, target === "_blank");
					},
					["@mousemove"]: (e) => {
						if (this.lastInteraction === "keyboard" && e.movementX === 0 && e.movementY === 0) return;
						this.lastInteraction = "mouse";
						const item = e.target.closest("[role=option]");
						if (!item) return;
						const index = toNumber(item.dataset.index);
						if (index === null) return;
						if (this.isItemDisabled(this.filteredItems[index])) return;
						if (this.index !== index) this.index = index;
					},
					["@keydown.escape"](e) {
						if (this.index === null) return;
						e.preventDefault();
						this.clear();
					},
					["@keydown.arrow-up.prevent"]() {
						this.lastInteraction = "keyboard";
						this.prev();
					},
					["@keydown.arrow-down.prevent"]() {
						this.lastInteraction = "keyboard";
						this.next();
					},
					["@keydown.home.prevent"]() {
						this.lastInteraction = "keyboard";
						this.first();
					},
					["@keydown.end.prevent"]() {
						this.lastInteraction = "keyboard";
						this.last();
					},
					["@keydown.enter.prevent"]() {
						this.select(this.index);
					},
					["@keydown.space.prevent"]() {
						this.select(this.index);
					}
				});
				this.$nextTick(() => {
					this.search();
					emit(this.$root, "ready");
				});
			},
			destroy() {
				this._stopListboxCommits?.();
			},
			refreshItems() {
				const items = Array.from(this.list.querySelectorAll("[role=option]")).map((item) => {
					if (item?.firstElementChild?.hasAttribute("disabled")) item.setAttribute("aria-disabled", "true");
					else item.removeAttribute("aria-disabled");
					return {
						title: item.querySelector("[data-item-content]")?.textContent?.replace(/\s+/g, " ").trim(),
						el: item.firstElementChild,
						li: item
					};
				});
				const key = (item) => `${item.title}\u0000${item.li.hasAttribute("aria-disabled")}`;
				const previous = this._itemsByElement;
				if (this.fuse && previous && previous.size === items.length && items.every((item) => previous.get(item.li) === key(item))) return false;
				items.forEach((item) => {
					item.li.hidden = true;
				});
				this.items = items;
				this._itemsByElement = new Map(items.map((item) => [item.li, key(item)]));
				const fuseIndex = entry_default.createIndex(["title"], this.items);
				this.fuse = new entry_default(this.items, {
					ignoreDiacritics: true,
					includeScore: true,
					threshold: .1,
					ignoreLocation: true,
					keys: ["title"],
					...fuseOptions
				}, fuseIndex);
				return true;
			},
			search(query = this.input ? this.input.value.trim() : "") {
				const typed = this._typed;
				this._typed = false;
				this.debouncedSearch?.cancel();
				this.clear();
				if (!query.length && hideEmpty) {
					this.items.forEach((item) => {
						item.li.hidden = true;
					});
					this.filteredItems = [];
					this.toggleNoRecords();
					return;
				}
				const results = query ? this.fuse.search(query).sort((a, b) => a.refIndex - b.refIndex) : this.items.map((item) => ({ item }));
				const shown = new Set(results.map((result) => result.item));
				this.items.forEach((item) => {
					item.li.hidden = !shown.has(item);
				});
				this.filteredItems = results.map((result, index) => {
					result.item.li.dataset.index = String(index);
					return result.item;
				});
				emit(this.$root, "filtered", {
					list: this.list,
					items: this.items,
					filteredItems: this.filteredItems
				});
				if (autoHighlight && this.filteredItems.length && query.length) this.$nextTick(() => this.first());
				if (typed && query.length) this.announceCount();
				this.toggleNoRecords();
			},
			announceCount() {
				const count = this.filteredItems.length;
				announce(format$1(count === 0 ? texts.none : count === 1 ? texts.one : texts.other, { count }));
			},
			isItemDisabled(item) {
				return !!item?.el?.hasAttribute("disabled");
			},
			prev() {
				if (this.filteredItems.length === 0) return;
				let index = this.index === null ? this.filteredItems.length - 1 : (this.index - 1 + this.filteredItems.length) % this.filteredItems.length;
				for (let i = 0; i < this.filteredItems.length && this.isItemDisabled(this.filteredItems[index]); i++) index = (index - 1 + this.filteredItems.length) % this.filteredItems.length;
				if (this.isItemDisabled(this.filteredItems[index])) return;
				this.index = index;
			},
			next() {
				if (this.filteredItems.length === 0) return;
				let index = this.index === null ? 0 : (this.index + 1) % this.filteredItems.length;
				for (let i = 0; i < this.filteredItems.length && this.isItemDisabled(this.filteredItems[index]); i++) index = (index + 1) % this.filteredItems.length;
				if (this.isItemDisabled(this.filteredItems[index])) return;
				this.index = index;
			},
			first() {
				if (this.filteredItems.length === 0) return;
				let index = 0;
				while (index < this.filteredItems.length && this.isItemDisabled(this.filteredItems[index])) index++;
				if (index >= this.filteredItems.length) return;
				this.index = index;
			},
			last() {
				if (this.filteredItems.length === 0) return;
				let index = this.filteredItems.length - 1;
				while (index >= 0 && this.isItemDisabled(this.filteredItems[index])) index--;
				if (index < 0) return;
				this.index = index;
			},
			select(index, newTab = false) {
				if (index === null) return;
				const item = this.filteredItems[index];
				if (!item) return;
				const button = item.el;
				if (!button || button.hasAttribute("disabled")) return;
				const link = button.matches("a[href]");
				if (link && newTab) followLink(button, true);
				else {
					const click = new Event("click", {
						bubbles: true,
						cancelable: true
					});
					button.dispatchEvent(click);
					if (link && !click.defaultPrevented) followLink(button);
				}
				if (clearOnSelect) setFieldValue(this.input, "");
				emit(this.$root, "selected", {
					index,
					item,
					button
				});
			},
			setActive(index) {
				this.clearActive();
				if (index === null) return;
				const item = this.filteredItems[index];
				if (!item) return;
				item.el.dataset.active = "true";
				if (!item.li.id) item.li.id = randomId("listbox-option");
				this.list.setAttribute("aria-activedescendant", item.li.id);
				(this.input ?? this.combobox)?.setAttribute("aria-activedescendant", item.li.id);
				item.li.scrollIntoView({ block: "nearest" });
				emit(this.$root, "highlighted", {
					index,
					item
				});
			},
			clearActive() {
				this.filteredItems.forEach((item) => {
					delete item.el.dataset.active;
				});
				this.list.removeAttribute("aria-activedescendant");
				(this.input ?? this.combobox)?.removeAttribute("aria-activedescendant");
			},
			clear() {
				this.clearActive();
				this.index = null;
			},
			toggleNoRecords() {
				if (!this.noRecords) return;
				if (this.filteredItems.length === 0 && this.input?.value && !hideEmpty) {
					this.noRecords.removeAttribute("hidden");
					this.list.setAttribute("hidden", "");
				} else {
					this.noRecords.setAttribute("hidden", "");
					this.list.removeAttribute("hidden");
				}
			}
		};
	}
	// resources/js/components/autocomplete.js
	var autocomplete_exports = /* @__PURE__ */ __exportAll({ autocomplete: () => autocomplete });
	function autocomplete(options = {}) {
		const _popover = popover({
			mode: "manual",
			position: "bottom",
			align: "start",
			matchTriggerWidth: true
		});
		const _listbox = listbox({
			hideEmpty: true,
			clearOnSelect: false,
			autoHighlight: false,
			tabSelects: false,
			...options
		});
		return {
			..._popover,
			..._listbox,
			_chosen: false,
			resolvePopoverTrigger() {
				return this.input ?? _popover.resolvePopoverTrigger.call(this);
			},
			destroy() {
				_popover.destroy.call(this);
				_listbox.destroy.call(this);
			},
			init() {
				this.input = queryData(this.$root, "input");
				_popover.init.call(this);
				_listbox.init.call(this);
				bind(this.input, {
					["@input"](event) {
						if (event.isTrusted) this._chosen = false;
					},
					["@blur"]() {
						this.close();
					},
					["@keydown.escape"](e) {
						if (this.isOpened()) e.preventDefault();
						this._chosen = true;
						this.close();
					}
				});
				bind(this.$root, { ["@selected"]({ detail }) {
					if (!options.clearOnSelect) setFieldValue(this.input, detail.item.title);
					this.debouncedSearch?.cancel();
					this._chosen = true;
					this.close();
				} });
				bind(this.$root, { ["@mousedown"](event) {
					if (this.popoverElement?.contains(event.target)) event.preventDefault();
				} });
				bind(this.$root, Object.fromEntries([
					"ready",
					"searched",
					"filtered",
					"highlighted",
					"selected",
					"opened",
					"closed"
				].map((name) => [`@${name}`, (event) => emit(this.input, name, event.detail)])));
			},
			search() {
				_listbox.search.call(this);
				if (this._chosen) return this.close();
				const typing = document.activeElement === this.input && !this.input.disabled && !this.input.readOnly;
				if (this.filteredItems.length && typing) this.open();
				else this.close();
			},
			prev() {
				if (!this.isOpened()) return this.reopen();
				_listbox.prev.call(this);
			},
			next() {
				if (!this.isOpened()) return this.reopen();
				_listbox.next.call(this);
			},
			reopen() {
				if (this.filteredItems.length) this.open();
			},
			open() {
				_popover.open.call(this, false);
			},
			close() {
				_popover.close.call(this);
				this.clear();
			}
		};
	}
	// resources/js/components/badge.js
	var badge_exports = /* @__PURE__ */ __exportAll({ badge: () => badge });
	function badge() {
		return { ...dismissible("fade") };
	}
	// resources/js/mixins/bindable-field.js
	function bindableField({ key, property = "value", serialize = function() {
		return this[property] ?? null;
	}, deserialize = function(raw) {
		return raw || null;
	}, toWire = null } = {}) {
		return {
			field: null,
			dispatchPicked(value) {
				emit(this.field ?? this.$root, "picked", { value });
			},
			init() {
				this.field = queryData(this.$root, key);
				if (!this.field) return;
				const syncRequired = requireValue(this.$root, () => String(serialize.call(this) ?? "") === "");
				const prop = this.$wire ? wireModel(this.field) : null;
				const modifiers = modelModifiers(prop?.modifier);
				if (prop) {
					this[property] = deserialize.call(this, this.$wire.get(prop.name) ?? null);
					this.$wire.$watch(prop.name, (value) => {
						this[property] = deserialize.call(this, value ?? null);
					});
					const stop = onLivewireCommit(({ component, commit, succeed }) => {
						if (component?.id !== this.$wire.$id) return;
						if (!Object.keys(commit?.updates ?? {}).some((key) => key === prop.name || key.startsWith(`${prop.name}.`))) return;
						succeed(() => this.onExternalValue?.());
					});
					window.Alpine.onElRemoved(this.$root, stop);
				}
				if (!prop && [
					null,
					void 0,
					""
				].includes(this[property]) && this.field.value !== "") this[property] = deserialize.call(this, this.field.value);
				if (!prop) this.$nextTick(() => {
					const model = this.field._x_model;
					if (!model) return;
					let last;
					const effect = window.Alpine.effect(() => {
						const value = model.get();
						const key = JSON.stringify(value ?? null);
						if (key === last) return;
						last = key;
						const next = deserialize.call(this, value ?? null);
						if (JSON.stringify(next) !== JSON.stringify(this[property] ?? null)) this[property] = next;
					});
					window.Alpine.onElRemoved(this.$root, () => window.Alpine.release(effect));
				});
				if (this.field.form) {
					let initial = null;
					if (!prop) this.$nextTick(() => {
						initial = JSON.stringify(this[property] ?? null);
					});
					onFormReset(this.$root, this.field.form, () => {
						if (initial !== null) this[property] = deserialize.call(this, JSON.parse(initial));
						this.onFieldReset?.();
					});
				}
				if (hasBlurModel(this.field)) blurOnFocusLeave(this.$root, this.field, prop && toWire ? () => {
					if (modifiers.live) this.$wire.$commit();
				} : void 0);
				this.$nextTick(syncRequired);
				this.$watch(property, () => {
					syncRequired();
					if (prop && toWire) {
						const next = toWire.call(this);
						if (JSON.stringify(next) === JSON.stringify(this.$wire.get(prop.name) ?? null)) return;
						this.$wire.set(prop.name, next, modifiers.lazy || modifiers.live && modifiers.commitOn !== "blur");
						return;
					}
					const value = serialize.call(this);
					if (prop && String(value ?? "") === String(this.$wire.get(prop.name) ?? "")) {
						this.field.value = value?.toString() ?? "";
						return;
					}
					setFieldValue(this.field, value);
					if (!prop && this.field._x_model) this.field._x_model.set(toWire ? toWire.call(this) : value);
				});
			}
		};
	}
	// resources/js/components/calendar.js
	var calendar_exports = /* @__PURE__ */ __exportAll({ calendar: () => calendar });
	function calendar({ value = null, multiple = false, range = false, months = 1, min = null, max = null, unavailable = null, minRange = null, maxRange = null, static: isStatic = false, navigation = true, today = false, selectableHeader = false, fixedWeeks = false, startDay = null, openTo = null, weekNumbers = false, locale = null } = {}) {
		const mode = range ? "range" : null;
		months = Math.max(1, toNumber(months, 1));
		min = normalizeIsoDate(min);
		max = normalizeIsoDate(max);
		minRange = toNumber(minRange);
		maxRange = toNumber(maxRange);
		const _bindableField = bindableField({
			key: "calendar-field",
			serialize() {
				return this.valueString();
			},
			deserialize(raw) {
				const next = this.parseInitialValue(raw);
				if (this.rangeAnchor && next?.start !== this.rangeAnchor) {
					this.rangeAnchor = null;
					this.hoverIso = null;
				}
				return next;
			}
		});
		return {
			..._bindableField,
			...serverOptions(),
			static: isStatic,
			minDate: min,
			maxDate: max,
			navigation,
			today,
			selectableHeader,
			fixedWeeks,
			weekNumbers,
			locale: resolveLocale(locale),
			startDay: 0,
			unavailable: parseCommaList(unavailable).map(normalizeIsoDate).filter(Boolean),
			value: null,
			anchorMonth: null,
			focused: null,
			hoverIso: null,
			rangeAnchor: null,
			rendered: true,
			tabbable: null,
			destroy() {
				this.stopFollowingServerOptions();
			},
			setLimits({ min = null, max = null, unavailable = null } = {}) {
				this.minDate = normalizeIsoDate(min);
				this.maxDate = normalizeIsoDate(max);
				this.unavailable = parseCommaList(unavailable).map(normalizeIsoDate).filter(Boolean);
			},
			dispatchPicked(value) {
				emit(this.$root, "picked", { value });
			},
			init() {
				this.startDay = toNumber(startDay) ?? localeFirstDayOfWeek(this.locale);
				this.value = this.parseInitialValue(value);
				_bindableField.init.call(this);
				this.followServerOptions((next) => this.setLimits(next));
				this.anchorMonth = startOfMonth(this.firstAnchorDate());
				this.focused = this.firstSelectedIso() ?? formatIsoDate(/* @__PURE__ */ new Date());
				if (!this.firstSelectedIso()) this.$nextTick(() => {
					this.anchorMonth = startOfMonth(this.firstAnchorDate());
				});
				const tabbable = window.Alpine.effect(() => {
					this.tabbable = this.rendered ? this.tabbableIso() : null;
				});
				window.Alpine.onElRemoved(this.$root, () => window.Alpine.release(tabbable));
			},
			parseInitialValue(raw) {
				if (mode === "range") return this.normalizeRange(raw);
				if (multiple) return this.normalizeMultiple(raw);
				return this.normalizeSingle(raw);
			},
			normalizeSingle(raw) {
				if (!raw || typeof raw === "object") return Array.isArray(raw) ? normalizeIsoDate(raw[0]) : null;
				return normalizeIsoDate(raw);
			},
			normalizeMultiple(raw) {
				if (!raw) return [];
				return (Array.isArray(raw) ? raw : parseCommaList(raw)).map(normalizeIsoDate).filter(Boolean);
			},
			normalizeRange(raw) {
				if (!raw) return null;
				const range = (start, end) => {
					start = normalizeIsoDate(start);
					end = normalizeIsoDate(end);
					return start || end ? {
						start,
						end
					} : null;
				};
				if (Array.isArray(raw)) return range(raw[0], raw[1]);
				if (typeof raw === "object") return range(raw.start, raw.end);
				const [start, end] = String(raw).split("/");
				return normalizeIsoDate(start) ? range(start, end) : null;
			},
			valueString() {
				if (mode === "range") {
					if (!this.value?.start) return null;
					return this.value.end ? `${this.value.start}/${this.value.end}` : this.value.start;
				}
				if (multiple) return (this.value ?? []).join(",");
				return this.value ?? null;
			},
			firstAnchorDate() {
				const date = parseIsoDate(this.firstSelectedIso());
				if (date) return date;
				if (openTo) return parseIsoDate(openTo) ?? /* @__PURE__ */ new Date();
				return /* @__PURE__ */ new Date();
			},
			firstSelectedIso() {
				if (mode === "range") return this.value?.start ?? null;
				if (multiple) return this.value?.[0] ?? null;
				return this.value ?? null;
			},
			monthAt(offset) {
				return addMonths(this.anchorMonth, offset);
			},
			isMonthVisible(date) {
				for (let i = 0; i < months; i++) if (isSameMonth(this.monthAt(i), date)) return true;
				return false;
			},
			weekdayLabels() {
				const fmt = dateTimeFormatter(this.locale, { weekday: "short" });
				const base = new Date(1970, 0, 4);
				return Array.from({ length: 7 }, (_, i) => {
					const date = new Date(base);
					date.setDate(base.getDate() + (this.startDay + i) % 7);
					return fmt.format(date);
				});
			},
			monthLabel(monthIndex) {
				return dateTimeFormatter(this.locale, {
					month: "long",
					year: "numeric"
				}).format(this.monthAt(monthIndex));
			},
			dayAriaLabel(iso) {
				return dateTimeFormatter(this.locale, { dateStyle: "full" }).format(parseIsoDate(iso));
			},
			monthOptions() {
				const fmt = dateTimeFormatter(this.locale, { month: "long" });
				return Array.from({ length: 12 }, (_, i) => ({
					value: i,
					label: fmt.format(new Date(2e3, i, 1))
				}));
			},
			yearOptions() {
				const current = this.anchorMonth.getFullYear();
				const from = Math.min(this.minDate ? Number(this.minDate.slice(0, 4)) : current - 100, current);
				const to = Math.max(this.maxDate ? Number(this.maxDate.slice(0, 4)) : current + 100, current);
				return Array.from({ length: to - from + 1 }, (_, i) => from + i);
			},
			weeksFor(monthIndex) {
				const month = this.monthAt(monthIndex);
				const year = month.getFullYear();
				const monthNum = month.getMonth();
				const firstOfMonth = new Date(year, monthNum, 1);
				const daysInMonth = new Date(year, monthNum + 1, 0).getDate();
				const startOffset = (firstOfMonth.getDay() - this.startDay + 7) % 7;
				let totalCells = Math.ceil((startOffset + daysInMonth) / 7) * 7;
				if (this.fixedWeeks) totalCells = Math.max(totalCells, 42);
				const days = Array.from({ length: totalCells }, (_, i) => {
					const date = new Date(year, monthNum, i - startOffset + 1);
					return {
						iso: formatIsoDate(date),
						label: date.getDate(),
						inMonth: date.getMonth() === monthNum
					};
				});
				const weeks = [];
				for (let i = 0; i < days.length; i += 7) {
					const weekDays = days.slice(i, i + 7);
					const thursday = weekDays[(4 - this.startDay + 7) % 7];
					weeks.push({
						key: weekDays[0].iso,
						weekNumber: this.weekNumbers ? isoWeekNumber(parseIsoDate(thursday.iso)) : null,
						days: weekDays
					});
				}
				return weeks;
			},
			currentMonthIndex() {
				return this.anchorMonth.getMonth();
			},
			setCurrentMonthIndex(index) {
				if (this.static || !this.navigation) return;
				this.anchorMonth = new Date(this.anchorMonth.getFullYear(), Number(index), 1);
			},
			currentYear() {
				return this.anchorMonth.getFullYear();
			},
			setCurrentYear(year) {
				if (this.static || !this.navigation) return;
				this.anchorMonth = new Date(Number(year), this.anchorMonth.getMonth(), 1);
			},
			canPrev() {
				return !this.minDate || this.monthAt(0) > startOfMonth(parseIsoDate(this.minDate));
			},
			canNext() {
				return !this.maxDate || this.monthAt(months - 1) < startOfMonth(parseIsoDate(this.maxDate));
			},
			prevMonth() {
				if (this.static || !this.navigation || !this.canPrev()) return;
				this.anchorMonth = addMonths(this.anchorMonth, -1);
			},
			nextMonth() {
				if (this.static || !this.navigation || !this.canNext()) return;
				this.anchorMonth = addMonths(this.anchorMonth, 1);
			},
			goToToday() {
				if (this.static) return;
				const today = /* @__PURE__ */ new Date();
				if (!this.isMonthVisible(today)) {
					if (!this.navigation) return;
					this.anchorMonth = startOfMonth(today);
					return;
				}
				const iso = formatIsoDate(today);
				if (!this.isSelected(iso)) this.selectDate(iso);
				this.focusIso(iso);
			},
			isDayDisabled(iso) {
				if (this.static) return true;
				if (this.minDate && iso < this.minDate) return true;
				if (this.maxDate && iso > this.maxDate) return true;
				if (this.unavailable.includes(iso)) return true;
				if (this.isOutOfRangeSpan(iso)) return true;
				return false;
			},
			isOutOfRangeSpan(iso) {
				if (mode !== "range") return false;
				if (!minRange && !maxRange) return false;
				if (!this.rangeAnchor || iso === this.rangeAnchor) return false;
				const days = diffDays(this.rangeAnchor <= iso ? this.rangeAnchor : iso, this.rangeAnchor <= iso ? iso : this.rangeAnchor) + 1;
				if (minRange && days < minRange) return true;
				if (maxRange && days > maxRange) return true;
				return false;
			},
			isUnavailable(iso) {
				return !this.static && this.isDayDisabled(iso);
			},
			isSelected(iso) {
				if (mode === "range") return this.value?.start === iso || this.value?.end === iso;
				if (multiple) return (this.value ?? []).includes(iso);
				return this.value === iso;
			},
			isToday(iso) {
				return iso === formatIsoDate(/* @__PURE__ */ new Date());
			},
			displayRange() {
				if (mode !== "range") return null;
				const start = this.value?.start ?? null;
				const end = this.value?.end ?? (this.rangeAnchor ? this.hoverIso : null);
				if (!start) return null;
				if (!end) return {
					lo: start,
					hi: start
				};
				return start <= end ? {
					lo: start,
					hi: end
				} : {
					lo: end,
					hi: start
				};
			},
			isRangeStart(iso) {
				const range = this.displayRange();
				return !!range && range.lo === iso;
			},
			isRangeEnd(iso) {
				const range = this.displayRange();
				return !!range && range.hi === iso;
			},
			isInRange(iso) {
				const range = this.displayRange();
				return !!range && iso > range.lo && iso < range.hi;
			},
			selectDate(iso) {
				if (this.static || this.isDayDisabled(iso)) return;
				if (mode === "range") {
					this.pickRangeDate(iso);
					return;
				}
				if (multiple) {
					this.toggleMultiple(iso);
					return;
				}
				this.value = this.value === iso ? null : iso;
				this.focused = iso;
				this.dispatchPicked(this.value);
			},
			toggleMultiple(iso) {
				const current = this.value ?? [];
				this.value = current.includes(iso) ? current.filter((d) => d !== iso) : [...current, iso].sort();
				this.focused = iso;
				this.dispatchPicked(this.value);
			},
			pickRangeDate(iso) {
				if (!this.rangeAnchor) {
					this.rangeAnchor = iso;
					this.value = {
						start: iso,
						end: null
					};
					this.focused = iso;
					return;
				}
				let [start, end] = this.rangeAnchor <= iso ? [this.rangeAnchor, iso] : [iso, this.rangeAnchor];
				const days = diffDays(start, end) + 1;
				if (minRange && days < minRange || maxRange && days > maxRange || this.rangeContainsUnavailable(start, end)) {
					this.rangeAnchor = iso;
					this.value = {
						start: iso,
						end: null
					};
					this.focused = iso;
					return;
				}
				this.value = {
					start,
					end
				};
				this.rangeAnchor = null;
				this.hoverIso = null;
				this.focused = iso;
				this.dispatchPicked(this.value);
			},
			setRangeBound(part, iso) {
				if (mode !== "range") return;
				let next = {
					...this.value ?? {
						start: null,
						end: null
					},
					[part]: iso || null
				};
				if (next.start && next.end && next.start > next.end) next = {
					start: next.end,
					end: next.start
				};
				if (next.start === (this.value?.start ?? null) && next.end === (this.value?.end ?? null)) return;
				if (next.start && this.isDayDisabled(next.start)) return;
				if (next.end && this.isDayDisabled(next.end)) return;
				if (next.start && next.end) {
					const days = diffDays(next.start, next.end) + 1;
					if (minRange && days < minRange || maxRange && days > maxRange || this.rangeContainsUnavailable(next.start, next.end)) return;
				}
				this.value = next;
				this.rangeAnchor = null;
				this.hoverIso = null;
				this.focused = iso || this.focused;
				if (next.start && next.end) this.dispatchPicked(this.value);
			},
			rangeAllowed(start, end) {
				if (this.static || !start || !end) return false;
				if (this.minDate && start < this.minDate || this.maxDate && end > this.maxDate) return false;
				const days = diffDays(start, end) + 1;
				if (minRange && days < minRange || maxRange && days > maxRange) return false;
				return !this.rangeContainsUnavailable(start, end);
			},
			rangeContainsUnavailable(start, end) {
				if (!this.unavailable.length) return false;
				for (let cursor = start; cursor <= end; cursor = addDays(cursor, 1)) if (this.unavailable.includes(cursor)) return true;
				return false;
			},
			previewRange(iso) {
				if (mode === "range" && this.rangeAnchor) this.hoverIso = iso && !this.isDayDisabled(iso) ? iso : null;
			},
			clear() {
				this.value = mode === "range" ? null : multiple ? [] : null;
				this.rangeAnchor = null;
				this.hoverIso = null;
			},
			tabbableIso() {
				const usable = (iso) => !!iso && this.isMonthVisible(parseIsoDate(iso)) && !this.isDayDisabled(iso);
				for (const iso of [
					this.focused,
					this.firstSelectedIso(),
					formatIsoDate(/* @__PURE__ */ new Date())
				]) if (usable(iso)) return iso;
				for (let i = 0; i < months; i++) {
					const month = this.monthAt(i);
					const days = new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate();
					for (let day = 1; day <= days; day++) {
						const iso = formatIsoDate(new Date(month.getFullYear(), month.getMonth(), day));
						if (!this.isDayDisabled(iso)) return iso;
					}
				}
				return null;
			},
			enabledFrom(iso, step) {
				for (let i = 0; i < 366; i++, iso = addDays(iso, step)) if (!this.isDayDisabled(iso)) return iso;
				return null;
			},
			onCellKeydown(event, iso) {
				const rtl = isRtl(this.$root);
				const deltas = {
					ArrowLeft: rtl ? 1 : -1,
					ArrowRight: rtl ? -1 : 1,
					ArrowUp: -7,
					ArrowDown: 7
				};
				let target = null;
				let step = 1;
				if (event.key in deltas) {
					target = addDays(iso, deltas[event.key]);
					step = deltas[event.key];
				} else if (event.key === "Home") target = this.weekEdge(iso, "start");
				else if (event.key === "End") {
					target = this.weekEdge(iso, "end");
					step = -1;
				} else if (event.key === "PageUp") target = this.shiftMonth(iso, event.shiftKey ? -12 : -1);
				else if (event.key === "PageDown") {
					target = this.shiftMonth(iso, event.shiftKey ? 12 : 1);
					step = -1;
				}
				if (target) {
					event.preventDefault();
					const next = this.enabledFrom(target, step);
					if (next) this.focusIso(next);
				} else if (event.key === "Enter" || event.key === " ") {
					event.preventDefault();
					this.selectDate(iso);
				}
			},
			weekEdge(iso, edge) {
				const offset = (parseIsoDate(iso).getDay() - this.startDay + 7) % 7;
				return edge === "start" ? addDays(iso, -offset) : addDays(iso, 6 - offset);
			},
			shiftMonth(iso, deltaMonths) {
				const date = parseIsoDate(iso);
				const target = new Date(date.getFullYear(), date.getMonth() + deltaMonths, 1);
				const lastDay = new Date(target.getFullYear(), target.getMonth() + 1, 0).getDate();
				target.setDate(Math.min(date.getDate(), lastDay));
				return formatIsoDate(target);
			},
			focusIso(iso) {
				const root = this.$root;
				const targetMonth = startOfMonth(parseIsoDate(iso));
				if (!this.isMonthVisible(targetMonth)) {
					if (!this.navigation) return;
					this.anchorMonth = targetMonth > this.anchorMonth ? addMonths(targetMonth, -(months - 1)) : targetMonth;
				}
				this.focused = iso;
				this.previewRange(iso);
				this.$nextTick(() => {
					root.querySelector(`[data-iso="${iso}"]:not([data-outside-month])`)?.focus();
				});
			}
		};
	}
	// resources/js/components/carousel.js
	var carousel_exports = /* @__PURE__ */ __exportAll({
		carousel: () => carousel,
		carouselControls: () => carouselControls
	});
	var CAROUSELS_KEY = globalKey("Carousels");
	function registry() {
		return window[CAROUSELS_KEY] ??= window.Alpine.reactive({});
	}
	var SWIPE_THRESHOLD = 50;
	var DRAG_LOCK = 10;
	var AUTOPLAY_TICK = 100;
	function carousel({ name = null, autoplay = false, interval = 5e3, advance = "slide", wrap = true, fade = false } = {}) {
		let offset = 0;
		let drag = null;
		let lastTick = 0;
		return {
			current: 0,
			slideCount: 0,
			slideList: [],
			visibleCount: 1,
			elapsed: 0,
			_autoplayId: null,
			_paused: false,
			_hovered: false,
			_hidden: document.hidden,
			_offscreen: false,
			_root: null,
			_slidesObserver: null,
			_onVisibilityChange: null,
			_visibilityObserver: null,
			init() {
				this._root = this.$root;
				if (name) registry()[name] = this;
				this.measure();
				this.$nextTick(() => this.render({ instant: true }));
				this.$watch("current", () => this.render());
				this.bindDrag();
				this._slidesObserver = new MutationObserver(() => {
					this.measure();
					this.current = Math.min(this.current, this.maxIndex());
					this.render({ instant: true });
				});
				const track = this.track();
				if (track) this._slidesObserver.observe(track, { childList: true });
				this._onVisibilityChange = () => {
					this._hidden = document.hidden;
				};
				document.addEventListener("visibilitychange", this._onVisibilityChange);
				this._visibilityObserver = new IntersectionObserver(([entry]) => {
					this._offscreen = !entry.isIntersecting;
				});
				this._visibilityObserver.observe(this._root);
				bind(this._root, {
					["@keydown.arrow-left"](event) {
						if (isTypingIn(event.target)) return;
						isRtl(this._root) ? this.next() : this.prev();
					},
					["@keydown.arrow-right"](event) {
						if (isTypingIn(event.target)) return;
						isRtl(this._root) ? this.prev() : this.next();
					},
					["@pointerenter"](event) {
						if (event.pointerType === "mouse") this._hovered = true;
					},
					["@pointerleave"](event) {
						if (event.pointerType === "mouse") this._hovered = false;
					},
					["@focusin"](event) {
						if (event.target.matches(":focus-visible")) this._paused = true;
					},
					["x-resize"]() {
						this.measure();
						this.render({ instant: true });
					}
				});
				this.startAutoplay();
			},
			destroy() {
				clearInterval(this._autoplayId);
				this._slidesObserver?.disconnect();
				this._visibilityObserver?.disconnect();
				document.removeEventListener("visibilitychange", this._onVisibilityChange);
				if (name && registry()[name]?._root === this._root) delete registry()[name];
			},
			bindDrag() {
				const viewport = queryData(this._root, "carousel-viewport");
				bind(viewport, {
					["@pointerdown"](event) {
						if (event.pointerType === "mouse" || !this.canNavigate()) return;
						drag = {
							id: event.pointerId,
							x: event.clientX,
							y: event.clientY,
							dx: 0,
							locked: false,
							track: this.track(),
							rtl: isRtl(this._root)
						};
					},
					["@pointermove"](event) {
						if (!drag || event.pointerId !== drag.id) return;
						const dx = event.clientX - drag.x;
						const dy = event.clientY - drag.y;
						if (!drag.locked) {
							if (Math.max(Math.abs(dx), Math.abs(dy)) < DRAG_LOCK) return;
							if (Math.abs(dy) > Math.abs(dx)) {
								drag = null;
								return;
							}
							drag.locked = true;
							viewport.setPointerCapture?.(event.pointerId);
						}
						drag.dx = dx;
						if (fade) return;
						const forward = dx < 0 !== drag.rtl;
						const atEdge = !wrap && (forward ? this.current >= this.maxIndex() : this.current <= 0);
						drag.track.style.transition = "none";
						drag.track.style.transform = `translateX(${offset + (atEdge ? dx / 3 : dx)}px)`;
					},
					["@pointerup"](event) {
						if (!drag || event.pointerId !== drag.id) return;
						const { dx, locked } = drag;
						drag = null;
						if (!locked) return;
						this.track().style.transition = "";
						if (Math.abs(dx) < SWIPE_THRESHOLD) {
							this.render();
							return;
						}
						dx < 0 !== isRtl(this._root) ? this.next() : this.prev();
					},
					["@pointercancel"]() {
						if (!drag) return;
						const { locked } = drag;
						drag = null;
						if (!locked) return;
						this.track().style.transition = "";
						this.render();
					}
				});
			},
			slides() {
				return this.slideList;
			},
			track() {
				return queryData(this._root, "carousel-track");
			},
			measure() {
				this.slideList = queryAllData(this._root, "carousel-slide");
				const slides = this.slideList;
				const track = this.track();
				this.slideCount = slides.length;
				if (fade) {
					this.visibleCount = 1;
					return;
				}
				if (!slides.length || !track?.parentElement) {
					this.visibleCount = 1;
					return;
				}
				const rtl = isRtl(this._root);
				const viewportWidth = track.parentElement.getBoundingClientRect().width;
				const first = slides[0].getBoundingClientRect();
				const start = rtl ? first.right : first.left;
				let count = 0;
				for (const slide of slides) {
					const rect = slide.getBoundingClientRect();
					if ((rtl ? start - rect.left : rect.right - start) > viewportWidth + 1) break;
					count++;
				}
				this.visibleCount = Math.max(1, count);
			},
			maxIndex() {
				return Math.max(0, this.slideCount - this.visibleCount);
			},
			step() {
				return advance === "page" ? this.visibleCount : 1;
			},
			advancesByPage() {
				return advance === "page";
			},
			pageCount() {
				return advance === "page" ? Math.max(1, Math.ceil(this.slideCount / this.visibleCount)) : this.maxIndex() + 1;
			},
			currentPage() {
				return advance === "page" ? Math.ceil(this.current / this.visibleCount) : this.current;
			},
			isPageActive(page) {
				return this.currentPage() === page;
			},
			canNavigate() {
				return this.pageCount() > 1;
			},
			isFirst() {
				return !wrap && this.current <= 0;
			},
			isLast() {
				return !wrap && this.current >= this.maxIndex();
			},
			slideNumber(el) {
				return this.slides().indexOf(el) + 1;
			},
			isIndexVisible(index) {
				return fade ? index === this.current : index >= this.current && index < this.current + this.visibleCount;
			},
			isSlideVisible(el) {
				const index = this.slides().indexOf(el);
				return index !== -1 && this.isIndexVisible(index);
			},
			thumbnailOf(slide) {
				return slide.dataset.thumbnail || slide.querySelector("img")?.getAttribute("src") || null;
			},
			next() {
				this.goTo(this.current + this.step());
			},
			prev() {
				this.goTo(this.current - this.step());
			},
			goToPage(page) {
				this.goTo(advance === "page" ? page * this.visibleCount : page);
			},
			goTo(index) {
				const max = this.maxIndex();
				const previous = this.current;
				let target = clamp(index, 0, max);
				let wrapped = false;
				if (wrap && max > 0) {
					if (index > max && previous >= max) {
						target = 0;
						wrapped = true;
					} else if (index < 0 && previous <= 0) {
						target = max;
						wrapped = true;
					}
				}
				this.current = target;
				if (wrapped || this.current === previous) this.render({ instant: wrapped });
				this.resetAutoplay();
				if (this.current !== previous) {
					emit(queryData(this._root, "carousel-viewport"), "changed", { index: this.current });
					this.$nextTick(() => this.revealThumbnail());
				}
			},
			render({ instant = false } = {}) {
				const slides = this.slides();
				this.preload();
				if (fade) {
					slides.forEach((slide, index) => {
						const active = index === this.current;
						slide.style.opacity = active ? "1" : "0";
						slide.toggleAttribute("data-active", active);
						slide.style.pointerEvents = active ? "" : "none";
					});
					return;
				}
				const track = this.track();
				const target = slides[this.current];
				if (!track || !target) return;
				const rtl = isRtl(this._root);
				const trackRect = track.getBoundingClientRect();
				const targetRect = target.getBoundingClientRect();
				const distance = rtl ? trackRect.right - targetRect.right : targetRect.left - trackRect.left;
				offset = rtl ? distance : -distance;
				if (instant) track.style.transition = "none";
				track.style.transform = `translateX(${offset}px)`;
				if (instant) {
					track.offsetWidth;
					track.style.transition = "";
				}
			},
			preload() {
				const slides = this.slides();
				const count = slides.length;
				if (!count) return;
				for (let index = this.current - 1; index <= this.current + this.visibleCount; index++) slides[(index + count) % count]?.querySelectorAll("img[loading=\"lazy\"]").forEach((img) => {
					img.loading = "eager";
				});
			},
			revealThumbnail() {
				const strip = queryData(this._root, "carousel-thumbnails");
				const thumb = strip?.querySelectorAll(":scope > button")[this.current];
				if (!thumb || strip.scrollWidth <= strip.clientWidth) return;
				const stripRect = strip.getBoundingClientRect();
				const thumbRect = thumb.getBoundingClientRect();
				strip.scrollBy({
					left: thumbRect.left + thumbRect.width / 2 - (stripRect.left + stripRect.width / 2),
					behavior: prefersReducedMotion() ? "auto" : "smooth"
				});
			},
			autoplays() {
				return autoplay && !prefersReducedMotion();
			},
			startAutoplay() {
				if (!this.autoplays()) return;
				lastTick = performance.now();
				this._autoplayId = startInterval(() => {
					const now = performance.now();
					const delta = now - lastTick;
					lastTick = now;
					if (!this.isRotating() || !this.canNavigate()) return;
					this.elapsed = Math.min(this.elapsed + delta, interval);
					if (this.elapsed < interval) return;
					if (!wrap && this.current >= this.maxIndex()) {
						this.elapsed = 0;
						this.pause();
					} else this.next();
				}, AUTOPLAY_TICK);
			},
			resetAutoplay() {
				if (!autoplay) return;
				this.elapsed = 0;
				clearInterval(this._autoplayId);
				this.startAutoplay();
			},
			progress() {
				return interval > 0 ? this.elapsed / interval : 0;
			},
			pause() {
				this._paused = true;
			},
			resume() {
				if (this._paused && !wrap && this.current >= this.maxIndex()) this.goTo(0);
				this._paused = false;
			},
			isPaused() {
				return this._paused;
			},
			isRotating() {
				return this.autoplays() && !this._paused && !this._hovered && !this._hidden && !this._offscreen;
			},
			togglePause() {
				this._paused ? this.resume() : this.pause();
			}
		};
	}
	function carouselControls({ name = null } = {}) {
		return {
			target() {
				return registry()[name] ?? null;
			},
			next() {
				this.target()?.next();
			},
			prev() {
				this.target()?.prev();
			},
			goToPage(page) {
				this.target()?.goToPage(page);
			},
			pageCount() {
				return this.target()?.pageCount() ?? 0;
			},
			currentPage() {
				return this.target()?.currentPage() ?? 0;
			},
			isPageActive(page) {
				return !!this.target()?.isPageActive(page);
			},
			advancesByPage() {
				return !!this.target()?.advancesByPage();
			},
			canNavigate() {
				return !!this.target()?.canNavigate();
			},
			isFirst() {
				return this.target()?.isFirst() ?? true;
			},
			isLast() {
				return this.target()?.isLast() ?? true;
			}
		};
	}
	// resources/js/components/chartjs.js
	var chartjs_exports = /* @__PURE__ */ __exportAll({ chartjs: () => chartjs });
	var TEXT = {
		light: "#666",
		dark: "rgba(255,255,255,0.7)"
	};
	var GRID = {
		light: "rgba(0,0,0,0.1)",
		dark: "rgba(255,255,255,0.1)"
	};
	function applyColorScheme(dark) {
		const defaults = window.Chart?.defaults;
		if (!defaults) return;
		if (Object.values(TEXT).includes(defaults.color)) defaults.color = dark ? TEXT.dark : TEXT.light;
		const grid = defaults.scale?.grid;
		if (grid && Object.values(GRID).includes(grid.color)) grid.color = dark ? GRID.dark : GRID.light;
	}
	var copy = (value) => {
		if (Array.isArray(value)) return value.map(copy);
		if (value && Object.getPrototypeOf(value) === Object.prototype) return Object.fromEntries(Object.entries(value).map(([k, v]) => [k, copy(v)]));
		return value;
	};
	function chartjs() {
		const _loadable = loadable();
		let chart = null;
		let source = null;
		return {
			..._loadable,
			...dataOptions(),
			...serverOptions(),
			_stopColorScheme: null,
			getChart() {
				return chart;
			},
			init() {
				this.load(() => loadRemoteAssets(() => !!window.Chart, "https://cdn.jsdelivr.net/npm/chart.js@4"));
				this.followServerOptions((next) => {
					if (this.isCompleted() && this.$refs.target) this.render(next);
				});
				this._stopColorScheme = onColorSchemeChange((dark) => {
					applyColorScheme(dark);
					if (!chart) return;
					chart.destroy();
					chart = new window.Chart(this.$refs.target, copy(source));
					emit(this.$refs.target, "rendered", { chart }, { later: true });
				});
			},
			render(options = {}) {
				try {
					applyColorScheme(isDarkMode());
					const merged = mergeOptions(options, this.getDataOptions(this.$refs.target));
					if (!chart || "options" in merged) merged.options = {
						locale: resolveLocale(),
						...merged.options
					};
					source = {
						...source,
						...merged
					};
					if (chart && !("plugins" in merged)) {
						for (const key of [
							"type",
							"data",
							"options"
						]) if (key in merged) chart.config[key] = copy(merged[key]);
						chart.update();
					} else {
						chart?.destroy();
						chart = new window.Chart(this.$refs.target, copy(source));
					}
					emit(this.$refs.target, "rendered", { chart }, { later: true });
				} catch (e) {
					this.fail(e);
				}
			},
			destroy() {
				_loadable.destroy.call(this);
				this.stopFollowingServerOptions();
				this._stopColorScheme?.();
				chart?.destroy();
				chart = null;
				source = null;
			}
		};
	}
	// resources/js/mixins/check-all.js
	function checkAll(type, group) {
		return {
			_modelEffect: null,
			all: null,
			_toggling: false,
			_onChange: null,
			_stopCommits: null,
			items() {
				const selector = group ? dataSelector(`${type}-group`, group) : `${dataSelector(type)}:not(${dataSelector(`${type}-group`)})`;
				const scope = group ? document : this.all?.closest("form") ?? this.all?.closest("[wire\\:id]") ?? document;
				return Array.from(scope.querySelectorAll(selector)).filter((item) => item !== this.all && !item.disabled && !item.closest(dataSelector("check-all")));
			},
			init() {
				this.all = queryData(this.$root, type);
				if (!this.all) return;
				this._onChange = (event) => {
					if (event.target === this.all) this.toggleAllItems();
					else if (!this._toggling && this.items().includes(event.target)) this.updateState();
				};
				document.addEventListener("change", this._onChange);
				this._stopCommits = onLivewireCommit(({ succeed }) => {
					succeed(() => this.$nextTick(() => this.updateState()));
				});
				onFormReset(this.$root, this.all.form, () => this.updateState());
				this.$nextTick(() => {
					this._modelEffect = window.Alpine.effect(() => {
						this.items().forEach((item) => item._x_model?.get());
						this.$nextTick(() => this.updateState());
					});
				});
			},
			destroy() {
				document.removeEventListener("change", this._onChange);
				this._stopCommits?.();
				if (this._modelEffect) window.Alpine.release(this._modelEffect);
			},
			toggleAllItems() {
				const checked = !!this.all?.checked;
				this._toggling = true;
				try {
					this.items().forEach((item) => setFieldChecked(item, checked));
				} finally {
					this._toggling = false;
				}
				this.updateState();
			},
			updateState() {
				if (!this.all) return;
				const items = this.items();
				this.all.checked = items.length > 0 && items.every((item) => item.checked);
				if (type === "checkbox") {
					const checkedCount = items.filter((item) => item.checked).length;
					this.all.indeterminate = checkedCount > 0 && checkedCount < items.length;
				}
			}
		};
	}
	// resources/js/components/checkbox-all.js
	var checkbox_all_exports = /* @__PURE__ */ __exportAll({ checkboxAll: () => checkboxAll });
	function checkboxAll({ group = "" } = {}) {
		return checkAll("checkbox", group);
	}
	// resources/js/components/clearable.js
	var clearable_exports = /* @__PURE__ */ __exportAll({ clearable: () => clearable });
	function clearable(action = null) {
		return {
			_modelEffect: null,
			_stopCommits: null,
			destroy() {
				this._stopCommits?.();
				if (this._modelEffect) window.Alpine.release(this._modelEffect);
			},
			init() {
				const button = this.$el;
				const input = findFieldInput(button);
				const sync = () => {
					if (input) button.style.display = input.value || input.validity?.badInput ? "" : "none";
				};
				bind(button, { ["@click"]() {
					if (input && (input.disabled || input.readOnly)) return;
					if (action) window.Alpine.evaluate(button, action);
					else setFieldValue(input, "");
					emit(input ?? button, "cleared", {}, { bubbles: true });
					input?.focus();
					this.$nextTick(sync);
				} });
				if (!input) return;
				bind(button, { ["@mousedown"](event) {
					event.preventDefault();
				} });
				sync();
				listenWhileConnected(button, input, "input", sync);
				listenWhileConnected(button, input, "change", sync);
				onFormReset(button, input.form, sync);
				this.$nextTick(() => {
					const model = input._x_model;
					if (!model) return;
					this._modelEffect = window.Alpine.effect(() => {
						model.get();
						this.$nextTick(sync);
					});
				});
				this._stopCommits = onLivewireCommit(({ component, succeed }) => {
					if (!component?.el?.contains(input)) return;
					succeed(() => this.$nextTick(sync));
				});
			}
		};
	}
	// resources/js/components/color-picker.js
	var color_picker_exports = /* @__PURE__ */ __exportAll({ colorPicker: () => colorPicker });
	function colorPicker({ value = null, format = null } = {}) {
		const _bindableField = bindableField({
			key: "color-picker",
			deserialize(raw) {
				if (this.field && document.activeElement === this.field && raw === this.field.value) return this.value;
				return raw ? normalizeColor(raw, this.format) ?? raw : null;
			}
		});
		return {
			..._bindableField,
			value,
			format: format ?? "hex",
			draft: null,
			init() {
				if (this.value) this.value = normalizeColor(this.value, this.format) ?? this.value;
				_bindableField.init.call(this);
				onFormReset(this.$root, this.field?.form, () => {
					const native = this.$root.querySelector("input[type=color]");
					if (native) native.value = this.hexValue();
				});
			},
			shownValue() {
				return this.draft ?? this.value;
			},
			hexValue() {
				return normalizeColor(this.shownValue(), "hex") ?? "#000000";
			},
			fromNative(hex) {
				const next = parseColor(hex);
				const current = parseColor(this.value);
				if (!next) return null;
				if (current) next.a = current.a;
				return formatColor(next, this.format);
			},
			previewNative(hex) {
				if (this.isLocked()) return;
				this.draft = this.fromNative(hex);
			},
			pickNative(hex) {
				this.draft = null;
				this.pick(this.fromNative(hex));
			},
			hasEyeDropper() {
				return "EyeDropper" in window;
			},
			isLocked() {
				return !!(this.field?.disabled || this.field?.readOnly);
			},
			setLive(color) {
				this.value = color ? normalizeColor(color, this.format) ?? color : null;
			},
			swatchStyle(color) {
				if (!color) return {
					backgroundColor: "transparent",
					backgroundImage: "none",
					backgroundSize: "auto"
				};
				return {
					backgroundColor: "transparent",
					backgroundImage: `linear-gradient(${color}, ${color}), repeating-conic-gradient(#d4d4d8 0 25%, #fff 0 50%)`,
					backgroundSize: "auto, 8px 8px"
				};
			},
			pick(color) {
				if (this.isLocked()) return;
				const normalized = color ? normalizeColor(color, this.format) ?? color : null;
				if (normalized === this.value) return;
				this.value = normalized;
				this.dispatchPicked(normalized);
			},
			commitTyped(raw) {
				if (this.isLocked()) return;
				const normalized = raw ? normalizeColor(raw, this.format) : null;
				if (!raw || normalized) this.pick(normalized);
				this.$nextTick(() => {
					const current = this.value ?? "";
					if (this.field && this.field.value !== current) setFieldValue(this.field, current);
				});
			},
			isActive(swatch) {
				if (!this.value) return false;
				return (normalizeColor(swatch, this.format) ?? swatch) === this.value;
			},
			async dropColor() {
				if (!this.hasEyeDropper() || this.isLocked()) return;
				try {
					const result = await new window.EyeDropper().open();
					this.pick(this.fromNative(result.sRGBHex));
				} catch {}
			},
			clear() {
				this.pick(null);
			}
		};
	}
	// resources/js/components/combobox.js
	var combobox_exports = /* @__PURE__ */ __exportAll({ combobox: () => combobox });
	function combobox({ value = null, multiple = false, trigger = null, creatable = false, nullable = false, texts = {} } = {}) {
		const isInputTrigger = trigger === "input";
		const _popover = popover({
			mode: "manual",
			position: "bottom",
			align: "start",
			matchTriggerWidth: true
		});
		const _listbox = listbox({
			hideEmpty: false,
			clearOnSelect: !multiple,
			tabSelects: false,
			texts
		});
		const _bindableField = bindableField({
			key: "combobox-field",
			serialize() {
				return this.valueString();
			},
			deserialize(raw) {
				if (!multiple) return raw;
				if (Array.isArray(raw)) return [...raw];
				return raw ? String(raw).split(",").filter(Boolean) : [];
			},
			toWire: multiple ? function() {
				return [...this.value ?? []];
			} : nullable ? function() {
				return this.value ?? null;
			} : null
		});
		return {
			query: "",
			createActive: false,
			..._popover,
			..._listbox,
			..._bindableField,
			value: value ?? (multiple ? [] : null),
			combobox: null,
			disabled: false,
			_stopLabelFocus: null,
			_disabledObserver: null,
			selectedLabel() {
				if (multiple || this.value == null) return null;
				const item = this.items.find((i) => String(this.getElementValue(i.el)) === String(this.value));
				return item ? item.title : null;
			},
			selectedValues() {
				return multiple && Array.isArray(this.value) ? this.value : [];
			},
			optionLabel(v) {
				return this.items.find((i) => String(this.getElementValue(i.el)) === String(v))?.title || String(v);
			},
			isDisabled() {
				return this.combobox.hasAttribute("disabled");
			},
			isReadonly() {
				return this.combobox.getAttribute("aria-readonly") === "true";
			},
			valueString() {
				return multiple ? (this.value ?? []).join(",") : this.value ?? null;
			},
			search() {
				const all = isInputTrigger && !multiple && !!this.input.value && this.input.value === (this.selectedLabel() ?? "");
				return _listbox.search.call(this, all ? "" : void 0);
			},
			syncInputDisplay() {
				if (!isInputTrigger) return;
				setFieldValue(this.input, multiple ? "" : this.selectedLabel() ?? "");
			},
			destroy() {
				_popover.destroy.call(this);
				_listbox.destroy.call(this);
				this._stopLabelFocus?.();
				this._disabledObserver?.disconnect();
			},
			init() {
				_popover.init.call(this);
				_listbox.init.call(this);
				this.combobox = isInputTrigger ? this.input : queryData(this.$root, "combobox");
				_bindableField.init.call(this);
				this.disabled = this.isDisabled();
				this._disabledObserver = new MutationObserver(() => this.disabled = this.isDisabled());
				this._disabledObserver.observe(this.combobox, {
					attributes: true,
					attributeFilter: ["disabled"]
				});
				if (creatable && this.list) {
					const button = this.$root.querySelector(dataSelector("combobox-create"));
					if (button) this.list.setAttribute("aria-owns", button.id);
				}
				if (creatable && this.input) bind(this.input, {
					["@input"]() {
						this.query = this.input.value;
					},
					["@keydown.enter"](event) {
						if (this.index !== null && this.index !== void 0) return;
						if (!this.creatableQuery()) return;
						event.preventDefault();
						this.create();
					}
				});
				if (this.combobox && !("labels" in this.combobox)) this._stopLabelFocus = focusOnLabelClick(this.combobox, () => this.isDisabled() || this.combobox.focus());
				if (isInputTrigger) {
					bind(this.input, {
						["@focus"]() {
							if (this.isDisabled()) return;
							this.open();
						},
						["@blur"]() {
							this.syncInputDisplay();
						},
						["@keydown.arrow-down"]() {
							if (!this.opened) this.open();
						},
						["@keydown.arrow-up"]() {
							if (!this.opened) this.open();
						},
						["@input"](e) {
							if (e.isTrusted && !this.opened) this.open();
						},
						["@keydown.backspace"]() {
							if (this.isDisabled() || this.isReadonly()) return;
							if (!multiple || this.input.value || this.value.length === 0) return;
							this.remove(this.value.at(-1));
						}
					});
					this.syncInputDisplay();
				} else bind(this.combobox, {
					["@keydown.backspace.prevent"]() {
						this.clearFromKeyboard();
					},
					["@keydown.delete.prevent"]() {
						this.clearFromKeyboard();
					},
					["@click"]() {
						if (this.isDisabled()) return;
						this.combobox.focus();
						this.toggle();
					},
					["@keydown.enter.prevent"]() {
						if (this.isDisabled()) return;
						if (!this.opened) return this.open();
						this.select(this.index);
					},
					["@keydown.space.prevent"]() {
						if (this.isDisabled()) return;
						if (!this.opened) return this.open();
						this.select(this.index);
					},
					["@keydown.arrow-up.prevent"]() {
						if (this.isDisabled()) return;
						if (!this.opened) return this.open();
						this.lastInteraction = "keyboard";
						this.prev();
					},
					["@keydown.arrow-down.prevent"]() {
						if (this.isDisabled()) return;
						if (!this.opened) return this.open();
						this.lastInteraction = "keyboard";
						this.next();
					}
				});
				bind([
					this.combobox,
					this.popoverElement,
					this.input,
					this.list
				], { ["@keydown.escape"](e) {
					if (!this.isOpened()) return;
					e.preventDefault();
					this.closeAndFocus();
				} });
				bind(this.input, { ["@keydown.enter.prevent"]() {} });
				bind([this.combobox, this.input], { ["@keydown.tab"](e) {
					if (!this.opened) return;
					if (!multiple && this.filteredItems[this.index]) this.select(this.index);
					if (this.opened) this.close();
					const next = focusTargetOutside(this.$root, { backward: e.shiftKey });
					if (!next) return;
					e.preventDefault();
					next.focus();
				} });
				bind(this.$root, {
					["@click.outside"]() {
						this.close();
					},
					["@focusout"](event) {
						const to = event.relatedTarget;
						if (to instanceof Element && !this.$root.contains(to) && this.isOpened()) this.close();
					},
					["@selected"]({ detail }) {
						this.pick(this.getElementValue(detail.button));
					},
					["@filtered"]() {
						this.syncChecked();
					}
				});
				this.$watch("value", () => {
					this.syncChecked();
					if (document.activeElement !== this.input) this.syncInputDisplay();
				});
				this.$nextTick(() => this.syncChecked());
			},
			open() {
				if (this.isDisabled()) return;
				_popover.open.call(this, false);
				const highlightChosen = () => {
					const target = multiple ? this.value.at(-1) : this.value;
					const index = this.filteredItems.findIndex((item) => String(this.getElementValue(item.el)) === String(target));
					this.index = index === -1 ? null : index;
				};
				highlightChosen();
				requestAnimationFrame(() => {
					requestAnimationFrame(() => {
						this.input?.focus();
						if (this.input) highlightChosen();
					});
				});
			},
			close() {
				_popover.close.call(this);
				this.clear();
			},
			closeAndFocus() {
				this.close();
				this.combobox.focus();
			},
			isSelected(v) {
				if (!multiple) return String(this.value ?? "") === String(v);
				if (!Array.isArray(this.value) && this.value != null) this.value = [this.value];
				return this.value.map(String).includes(String(v));
			},
			creatableQuery() {
				const query = creatable ? (this.query ?? "").trim() : "";
				if (!query || this.isSelected(query)) return "";
				return this.items.some((item) => (item.title ?? "").toLowerCase() === query.toLowerCase()) ? "" : query;
			},
			next() {
				if (this.creatableQuery()) {
					const lastOption = this.filteredItems.findLastIndex((item) => !this.isItemDisabled(item));
					if (this.createActive) {
						this.setCreateActive(false);
						if (lastOption !== -1) _listbox.first.call(this);
						else this.setCreateActive(true);
						return;
					}
					if (this.index === lastOption || lastOption === -1) {
						this.clear();
						this.setCreateActive(true);
						return;
					}
				}
				_listbox.next.call(this);
			},
			prev() {
				if (this.creatableQuery()) {
					const firstOption = this.filteredItems.findIndex((item) => !this.isItemDisabled(item));
					if (this.createActive) {
						this.setCreateActive(false);
						if (firstOption !== -1) _listbox.last.call(this);
						else this.setCreateActive(true);
						return;
					}
					if (this.index === null || this.index === firstOption) {
						this.clear();
						this.setCreateActive(true);
						return;
					}
				}
				_listbox.prev.call(this);
			},
			clear() {
				_listbox.clear.call(this);
				this.setCreateActive(false);
			},
			setActive(index) {
				if (index === null && this.createActive) return;
				if (index !== null) this.setCreateActive(false);
				_listbox.setActive.call(this, index);
			},
			setCreateActive(active) {
				const button = this.$root.querySelector(dataSelector("combobox-create"));
				this.createActive = active && !!button;
				if (!button) return;
				button.toggleAttribute("data-active", this.createActive);
				if (this.createActive) {
					[this.list, this.input].forEach((el) => el?.setAttribute("aria-activedescendant", button.id));
					button.scrollIntoView({ block: "nearest" });
				} else if (this.list?.getAttribute("aria-activedescendant") === button.id) [this.list, this.input].forEach((el) => el?.removeAttribute("aria-activedescendant"));
			},
			create() {
				const query = this.creatableQuery();
				if (!query || this.isDisabled() || this.isReadonly()) return;
				emit(this.field ?? this.$root, "created", { value: query });
				if (this.input) setFieldValue(this.input, "");
				this.query = "";
				this.pick(query);
			},
			pick(v) {
				if (multiple) {
					this.value = this.isSelected(v) ? this.value.filter((x) => String(x) !== String(v)) : [...this.value, v];
					if (isInputTrigger) {
						this.syncInputDisplay();
						this.search();
					}
				} else {
					this.value = v;
					if (isInputTrigger) this.syncInputDisplay();
					this.closeAndFocus();
				}
				this.dispatchPicked(this.value);
			},
			remove(v) {
				if (!multiple || this.isReadonly()) return;
				this.value = this.value.filter((x) => String(x) !== String(v));
				this.dispatchPicked(this.value);
			},
			clearFromKeyboard() {
				if (this.isDisabled() || this.isReadonly() || this.opened) return;
				if (multiple) {
					if (this.value.length) this.remove(this.value.at(-1));
				} else this.clearValue();
			},
			clearValue() {
				if (this.isDisabled() || this.isReadonly()) return;
				const had = multiple ? this.value?.length > 0 : this.value != null;
				this.value = multiple ? [] : null;
				this.syncInputDisplay();
				if (had) this.dispatchPicked(this.value);
			},
			syncChecked() {
				this.items.forEach((item) => {
					const selected = this.isSelected(this.getElementValue(item.el));
					const mark = queryData(item.el, "checkmark");
					if (mark) mark.classList.toggle("invisible", !selected);
					item.li.setAttribute("aria-selected", String(selected));
				});
			},
			getElementValue(el) {
				return el.getAttribute("value") ?? el.textContent?.trim() ?? null;
			}
		};
	}
	// resources/js/components/composer.js
	var composer_exports = /* @__PURE__ */ __exportAll({ composer: () => composer });
	function composer({ submit = false } = {}) {
		const _bindableField = bindableField({ key: "composer" });
		return {
			..._bindableField,
			value: null,
			init() {
				_bindableField.init.call(this);
				if (hasBlurModel(this.$root)) blurOnFocusLeave(this.$root, this.$root);
				const modes = !submit ? [] : submit === true ? ["enter"] : Array.isArray(submit) ? submit : [submit];
				const control = this.$el.querySelector(`:scope > ${dataSelector("field-control")} ${dataSelector("control")}`);
				const labelFor = control && !control.id ? findInField(this.$el.parentElement, "label")?.getAttribute("for") : null;
				bind(control, {
					"x-model": "value",
					...labelFor && { id: labelFor },
					...modes.length && { ["@keydown"](e) {
						if (e.isComposing || e.keyCode === 229) return;
						if (!modes.some((mode) => {
							switch (mode) {
								case "enter": return e.key === "Enter" && !e.shiftKey && !e.ctrlKey && !e.metaKey;
								case "ctrl+enter": return e.key === "Enter" && (e.ctrlKey || e.metaKey);
								default: return false;
							}
						}) || e.target.readOnly) return;
						e.preventDefault();
						if (!String(e.target.value ?? "").trim()) return;
						this.$root?.closest("form")?.requestSubmit();
					} }
				});
			}
		};
	}
	// resources/js/components/confirm-phrase.js
	var confirm_phrase_exports = /* @__PURE__ */ __exportAll({ confirmPhrase: () => confirmPhrase });
	function confirmPhrase(phrase = "") {
		let dialog = null;
		let clear = null;
		return {
			phrase: String(phrase).trim(),
			typed: "",
			get matched() {
				return this.typed.trim() === this.phrase;
			},
			init() {
				clear = () => {
					this.typed = "";
				};
				dialog = this.$el.closest("dialog");
				dialog?.addEventListener("close", clear);
				dialog?.addEventListener("closed", clear);
			},
			destroy() {
				dialog?.removeEventListener("close", clear);
				dialog?.removeEventListener("closed", clear);
			}
		};
	}
	// resources/js/components/confirm.js
	var confirm_exports = /* @__PURE__ */ __exportAll({ confirmDialog: () => confirmDialog });
	function confirmDialog({ name, title, message, confirmLabel, cancelLabel, phraseHint = "Type :text to confirm" }) {
		const defaults = {
			title,
			message,
			confirmLabel,
			cancelLabel,
			danger: false,
			phrase: null
		};
		return {
			...defaults,
			phraseHint,
			typed: "",
			pending: null,
			get matched() {
				return !this.phrase || this.typed.trim() === this.phrase;
			},
			ask({ title, message, confirm, cancel, danger, phrase } = {}) {
				this.answer(false);
				Object.assign(this, defaults);
				Object.entries({
					title,
					message,
					confirmLabel: confirm,
					cancelLabel: cancel,
					danger
				}).forEach(([key, value]) => {
					if (value !== null && value !== void 0) this[key] = value;
				});
				const text = phrase === null || phrase === void 0 ? "" : String(phrase).trim();
				this.phrase = text === "" ? null : text;
				return new Promise((resolve) => {
					this.pending = resolve;
					emit(document, eventName("modal-show"), { name });
				});
			},
			answer(confirmed) {
				const resolve = this.pending;
				const answer = confirmed && this.matched;
				this.pending = null;
				this.typed = "";
				resolve?.(answer);
			}
		};
	}
	// resources/js/consent.js
	var SIGNALS = {
		analytics: ["analytics_storage"],
		ads: [
			"ad_storage",
			"ad_user_data",
			"ad_personalization"
		]
	};
	var CATEGORIES = Object.keys(SIGNALS);
	var normalize = (value) => value === "granted" ? "granted" : "denied";
	function readCategories() {
		const text = storedText(storageKey("consent"));
		if (text === "granted" || text === "denied") return Object.fromEntries(CATEGORIES.map((category) => [category, text]));
		let stored = null;
		try {
			stored = JSON.parse(text);
		} catch {}
		if (!stored || typeof stored !== "object") return {};
		return Object.fromEntries(CATEGORIES.filter((category) => stored[category] === "granted" || stored[category] === "denied").map((category) => [category, stored[category]]));
	}
	function summarize(categories) {
		if (!CATEGORIES.some((category) => category in categories)) return null;
		const values = CATEGORIES.map((category) => categories[category] ?? "denied");
		if (values.every((value) => value === "granted")) return "granted";
		if (values.every((value) => value === "denied")) return "denied";
		return "partial";
	}
	function consent(state = "granted") {
		const choice = state !== null && typeof state === "object" ? Object.fromEntries(CATEGORIES.filter((category) => state[category] !== void 0).map((category) => [category, normalize(state[category])])) : Object.fromEntries(CATEGORIES.map((category) => [category, normalize(state)]));
		const update = {};
		for (const category in choice) for (const signal of SIGNALS[category]) update[signal] = choice[category];
		window.dataLayer = window.dataLayer || [];
		window.gtag = window.gtag || function() {
			window.dataLayer.push(arguments);
		};
		if (Object.keys(update).length) window.gtag("consent", "update", update);
		const categories = {
			...readCategories(),
			...choice
		};
		const summary = summarize(categories);
		const complete = CATEGORIES.every((category) => category in categories);
		if (summary !== null) setStoredText(storageKey("consent"), complete && summary !== "partial" ? summary : JSON.stringify(categories));
		if (Object.keys(update).length) window.dataLayer.push({
			event: `${PREFIX}_consent`,
			consent_state: summary
		});
		emit(document, eventName("consent"), {
			state: summary,
			categories
		});
	}
	consent.state = (category = null) => {
		const categories = readCategories();
		if (category !== null) return categories[category] ?? null;
		return summarize(categories);
	};
	consent.open = () => {
		emit(document, eventName("consent-open"), { state: consent.state() });
	};
	// resources/js/components/cookie-banner.js
	var cookie_banner_exports = /* @__PURE__ */ __exportAll({ cookieBanner: () => cookieBanner });
	function cookieBanner() {
		return {
			open: consent.state() === null,
			opener: null,
			show() {
				this.opener = document.activeElement;
				this.open = true;
				this.$nextTick(() => this.$root.querySelector("button")?.focus());
			},
			close() {
				const opener = this.opener;
				const restore = () => this.restoreFocus(opener);
				this.open = false;
				this.opener = null;
				if (this.$root.contains(document.activeElement) || document.activeElement === document.body) {
					restore();
					return;
				}
				this.$root.addEventListener("focusin", restore, { once: true });
				startTimeout(() => this.$root.removeEventListener("focusin", restore), 1e3);
			},
			restoreFocus(opener) {
				if (opener && opener !== document.body && opener.isConnected && isRendered(opener)) {
					opener.focus({ preventScroll: true });
					return;
				}
				const main = document.querySelector("main, [role=\"main\"]");
				if (!main) return;
				if (!main.hasAttribute("tabindex")) main.setAttribute("tabindex", "-1");
				main.focus({ preventScroll: true });
			}
		};
	}
	// resources/js/tooltip.js
	var DEFAULTS = {
		delay: 200,
		position: "top",
		align: "center",
		arrow: true,
		variant: null,
		size: null
	};
	var WARM_MS = 300;
	var LEAVE_MS = 100;
	var MARGIN = 4;
	var ARROW_MARGIN = 10;
	var INTERACTIVE = "a[href], button, input, select, textarea, summary, [role=button], [role=link]";
	var HOLD = {
		hover: 0,
		touch: 1,
		click: 1,
		focus: 2,
		manual: 3
	};
	var TRIGGER = `${dataSelector("tooltip")}:not(script)`;
	var CSS_VARIABLES = ["--tallkit-tooltip-max-width", "--tallkit-tooltip-duration"];
	var SCRIPT_TIP_PREFIX = `${PREFIX}-tip-js-`;
	var config = { ...DEFAULTS };
	var installed$1 = false;
	var panel = null;
	var descriptions = null;
	var current = null;
	var pending = null;
	var openTimer = null;
	var closeTimer = null;
	var warmUntil = 0;
	var suppressed = null;
	var lastPointerType = "mouse";
	var pointerInput = false;
	var resizeObserver = null;
	var frame = null;
	var pruneScheduled = false;
	var layer = {
		close: () => hide(),
		popoverElement: null,
		ariaTrigger: null,
		transient: true
	};
	function installTooltips() {
		if (installed$1) return;
		installed$1 = true;
		const on = (type, handler) => document.addEventListener(type, handler, {
			capture: true,
			passive: true
		});
		on("pointerover", onPointerOver);
		on("pointerout", onPointerOut);
		on("pointerdown", onPointerDown);
		on("click", onClick);
		on("keydown", onKeyDown);
		on("focusin", onFocusIn);
		on("focusout", onFocusOut);
		onLivewireCommit(({ succeed }) => succeed(() => {
			describeAll();
			refresh();
		}));
		onLivewireNavigating(() => hide());
		onLivewireNavigated(() => describeAll());
		if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", () => describeAll(), { once: true });
		else describeAll();
	}
	var tooltip = {
		show(el, text = null) {
			if (!el) return;
			const original = textOf(el);
			if (text !== null) el.setAttribute(dataKey("tooltip"), text);
			if (!el.hasAttribute(dataKey("tooltip"))) return;
			show(el, "manual");
			if (text === null || current?.trigger !== el) return;
			fill(el);
			if (!("restore" in current)) current.restore = original;
		},
		hide(el = null) {
			if (el && current?.trigger !== el) return;
			hide();
		},
		configure(options = {}) {
			Object.assign(config, options);
			config.arrow = config.arrow !== false && config.arrow !== "false";
		},
		refresh() {
			describeAll();
		}
	};
	function tooltipDirective(Alpine) {
		Alpine.interceptInit((el) => {
			if (!el.hasAttribute?.(dataKey("tooltip"))) return;
			describe(el);
			schedulePrune();
		});
		Alpine.directive("tooltip", (el, { expression, modifiers }, { effect, evaluateLater, cleanup }) => {
			const position = modifiers.find((m) => [
				"top",
				"bottom",
				"left",
				"right"
			].includes(m));
			const align = modifiers.find((m) => [
				"start",
				"end",
				"center"
			].includes(m));
			if (position) el.setAttribute(dataKey("tooltip-position"), position);
			if (align) el.setAttribute(dataKey("tooltip-align"), align);
			if (modifiers.includes("arrow")) el.setAttribute(dataKey("tooltip-arrow"), "true");
			if (modifiers.includes("no-arrow")) el.setAttribute(dataKey("tooltip-arrow"), "false");
			if (modifiers.includes("manual")) el.setAttribute(dataKey("tooltip-open"), "manual");
			if (modifiers.includes("click")) el.setAttribute(dataKey("tooltip-open"), "click");
			const evaluate = evaluateLater(expression);
			effect(() => evaluate((value) => {
				if (value === null || value === void 0 || value === false || value === "") {
					el.removeAttribute(dataKey("tooltip"));
					forget(el);
					schedulePrune();
					if (current?.trigger === el) hide();
				} else {
					el.setAttribute(dataKey("tooltip"), String(value));
					forget(el);
					describe(el);
					schedulePrune();
					if (current?.trigger === el) fill(el);
				}
			}));
			cleanup(() => {
				if (current?.trigger === el) hide();
			});
		});
	}
	var textOf = (trigger) => trigger.getAttribute(dataKey("tooltip"));
	var option = (trigger, name) => trigger.getAttribute(dataKey(`tooltip-${name}`));
	var triggerOf = (el) => el?.closest?.(TRIGGER) ?? null;
	var isManual = (trigger) => option(trigger, "open") === "manual";
	var isClick = (trigger) => option(trigger, "open") === "click";
	var holds = (el) => !!el && !!current && (current.trigger.contains(el) || panel?.contains(el));
	function hasArrow(trigger) {
		const arrow = option(trigger, "arrow");
		return arrow === null ? config.arrow : arrow !== "false";
	}
	function controlOf(trigger) {
		const control = trigger.matches(dataSelector("control")) ? trigger : queryData(trigger, "control") ?? trigger;
		return control.matches(FOCUSABLE) ? control : control.querySelector(FOCUSABLE) ?? control;
	}
	function onPointerOver(event) {
		if (event.pointerType === "touch") return;
		const target = event.target;
		if (panel?.contains(target)) {
			cancelClose();
			return;
		}
		if (suppressed && !suppressed.contains(target)) suppressed = null;
		const trigger = triggerOf(target);
		if (!trigger || isManual(trigger) || isClick(trigger) || trigger === suppressed) {
			scheduleClose();
			return;
		}
		cancelClose();
		if (current?.trigger !== trigger) scheduleOpen(trigger);
	}
	function onPointerOut(event) {
		if (event.relatedTarget) return;
		suppressed = null;
		scheduleClose();
	}
	function onPointerDown(event) {
		lastPointerType = event.pointerType;
		pointerInput = true;
		if (current?.via === "click" && !holds(event.target)) hide();
		if (event.pointerType === "touch") {
			if (current && !current.trigger.contains(event.target)) hide();
			return;
		}
		const trigger = triggerOf(event.target);
		if (!trigger || isManual(trigger) || isClick(trigger)) return;
		suppressed = trigger;
		cancelOpen();
		if (current?.trigger === trigger) hide();
	}
	function onClick(event) {
		const trigger = triggerOf(event.target);
		if (!trigger || isManual(trigger)) return;
		if (isClick(trigger)) {
			if (current?.trigger === trigger) hide();
			else show(trigger, "click");
			return;
		}
		if (lastPointerType !== "touch") return;
		if (trigger.matches(INTERACTIVE) || trigger.querySelector(INTERACTIVE)) return;
		if (current?.trigger === trigger) hide();
		else show(trigger, "touch");
	}
	function onKeyDown() {
		pointerInput = false;
	}
	function onFocusIn(event) {
		const trigger = triggerOf(event.target);
		if (pointerInput) return;
		if (trigger && !isManual(trigger) && !isClick(trigger) && event.target.matches?.(":focus-visible")) show(trigger, "focus");
	}
	function onFocusOut(event) {
		if (current?.via === "focus" && !holds(event.relatedTarget)) hide();
	}
	function scheduleOpen(trigger) {
		if (pending === trigger) return;
		cancelOpen();
		const delay = toMilliseconds(option(trigger, "delay") ?? config.delay);
		if (!(delay > 0) || current || Date.now() < warmUntil) {
			show(trigger, "hover");
			return;
		}
		pending = trigger;
		openTimer = setTimeout(() => {
			const next = pending;
			pending = null;
			openTimer = null;
			if (next?.isConnected) show(next, "hover");
		}, delay);
	}
	function cancelOpen() {
		clearTimeout(openTimer);
		openTimer = null;
		pending = null;
	}
	function scheduleClose() {
		cancelOpen();
		if (!current || current.via !== "hover" || closeTimer) return;
		closeTimer = setTimeout(hide, LEAVE_MS);
	}
	function cancelClose() {
		clearTimeout(closeTimer);
		closeTimer = null;
	}
	function panelFor(trigger) {
		if (!panel?.isConnected) {
			panel = document.createElement("div");
			panel.setAttribute("popover", "manual");
			panel.setAttribute("role", "tooltip");
			panel.id = randomId("tooltip", "panel");
			panel.setAttribute(dataKey("tooltip-panel"), "");
			panel.innerHTML = `<span ${dataKey("tooltip-panel-arrow")} aria-hidden="true"></span><span ${dataKey("tooltip-panel-body")}><span ${dataKey("tooltip-panel-text")}></span><kbd ${dataKey("tooltip-panel-kbd")}></kbd></span>`;
			document.body.appendChild(panel);
		}
		const host = trigger.closest("dialog[open]") ?? document.body;
		if (panel.parentElement !== host) {
			if (panel.matches(":popover-open")) panel.hidePopover();
			host.appendChild(panel);
		}
		return panel;
	}
	function kbdText(trigger) {
		const kbd = option(trigger, "kbd");
		if (!isShortcut(kbd)) return kbd;
		try {
			const keys = JSON.parse(option(trigger, "kbd-keys") ?? "null");
			if (keys) return keys[isApplePlatform() ? "apple" : "other"] ?? shortcutKeys(kbd);
		} catch {}
		return shortcutKeys(kbd);
	}
	function fill(trigger) {
		const text = queryData(panel, "tooltip-panel-text");
		const kbd = queryData(panel, "tooltip-panel-kbd");
		const template = trigger.querySelector(`:scope > template${dataSelector("tooltip-content")}`);
		const shortcut = kbdText(trigger);
		const color = option(trigger, "color");
		if (template) text.replaceChildren(template.content.cloneNode(true));
		else text.textContent = textOf(trigger) ?? "";
		kbd.textContent = shortcut ?? "";
		kbd.hidden = !shortcut;
		panel.className = option(trigger, "class") ?? "";
		panel.dataset.variant = option(trigger, "variant") ?? config.variant ?? "";
		panel.dataset.color = color ?? "";
		panel.dataset.size = option(trigger, "size") ?? config.size ?? "";
		panel.toggleAttribute("data-arrow", hasArrow(trigger));
		if (color) panel.classList.add(`tallkit-color-${color}`);
		const style = getComputedStyle(trigger);
		for (const name of CSS_VARIABLES) {
			const value = style.getPropertyValue(name).trim();
			if (value) panel.style.setProperty(name, value);
			else panel.style.removeProperty(name);
		}
	}
	function show(trigger, via) {
		cancelOpen();
		cancelClose();
		if (current?.trigger === trigger) {
			if (HOLD[via] > HOLD[current.via]) current.via = via;
			return;
		}
		hide();
		if (!trigger.isConnected || !trigger.hasAttribute(dataKey("tooltip"))) return;
		panelFor(trigger);
		fill(trigger);
		current = {
			trigger,
			via
		};
		if (!panel.matches(":popover-open")) panel.showPopover();
		layer.popoverElement = panel;
		layer.ariaTrigger = controlOf(trigger);
		pushEscapeLayer(layer);
		window.addEventListener("scroll", reposition, true);
		window.addEventListener("resize", reposition, true);
		resizeObserver = new ResizeObserver(() => reposition());
		resizeObserver.observe(trigger);
		resizeObserver.observe(panel);
		place();
	}
	function hide() {
		cancelClose();
		if (!current) return;
		const { trigger, restore } = current;
		current = null;
		warmUntil = Date.now() + WARM_MS;
		if (restore !== void 0) {
			if (restore === null) trigger.removeAttribute(dataKey("tooltip"));
			else trigger.setAttribute(dataKey("tooltip"), restore);
		}
		removeEscapeLayer(layer);
		layer.popoverElement = layer.ariaTrigger = null;
		window.removeEventListener("scroll", reposition, true);
		window.removeEventListener("resize", reposition, true);
		resizeObserver?.disconnect();
		resizeObserver = null;
		cancelAnimationFrame(frame);
		frame = null;
		if (panel?.isConnected && panel.matches(":popover-open")) panel.hidePopover();
	}
	function refresh() {
		if (!current) return;
		if (!current.trigger.isConnected || !current.trigger.hasAttribute(dataKey("tooltip"))) {
			hide();
			return;
		}
		fill(current.trigger);
		reposition();
	}
	function reposition() {
		if (!current || frame) return;
		frame = requestAnimationFrame(() => {
			frame = null;
			place();
		});
	}
	function place() {
		if (!current) return;
		const { trigger } = current;
		if (!trigger.isConnected || !panel?.isConnected) {
			hide();
			return;
		}
		placeNextTo(panel, trigger.getBoundingClientRect(), {
			position: option(trigger, "position") || config.position,
			align: option(trigger, "align") || config.align,
			margin: hasArrow(trigger) ? ARROW_MARGIN : MARGIN,
			rtl: isRtl(trigger)
		});
	}
	function describeAll() {
		document.querySelectorAll(TRIGGER).forEach(describe);
		prune();
	}
	function describe(trigger) {
		if (isManual(trigger)) return;
		const name = textOf(trigger);
		const text = [name, kbdText(trigger)].filter(Boolean).join(" ");
		if (!text) return;
		let id = option(trigger, "id");
		if (!id) {
			const control = controlOf(trigger);
			if (normalizeName(nameOf(control)) === normalizeName(name)) return;
			id = hashId(text);
			trigger.setAttribute(dataKey("tooltip-id"), id);
			const ids = (control.getAttribute("aria-describedby") ?? "").split(" ").filter((other) => other && !other.startsWith(SCRIPT_TIP_PREFIX));
			control.setAttribute("aria-describedby", [...ids, id].join(" "));
		}
		if (!document.getElementById(id)) {
			const span = document.createElement("span");
			span.id = id;
			span.textContent = text;
			descriptionsHost().appendChild(span);
		}
	}
	function forget(trigger) {
		const id = option(trigger, "id");
		trigger.removeAttribute(dataKey("tooltip-id"));
		if (!id) return;
		const control = controlOf(trigger);
		const ids = (control.getAttribute("aria-describedby") ?? "").split(" ").filter((other) => other && other !== id);
		if (ids.length) control.setAttribute("aria-describedby", ids.join(" "));
		else control.removeAttribute("aria-describedby");
	}
	function descriptionsHost() {
		if (!descriptions?.isConnected) {
			descriptions = document.createElement("div");
			descriptions.hidden = true;
			descriptions.setAttribute(dataKey("tooltip-descriptions"), "");
			document.body.appendChild(descriptions);
		}
		return descriptions;
	}
	function schedulePrune() {
		if (pruneScheduled) return;
		pruneScheduled = true;
		queueMicrotask(prune);
	}
	function prune() {
		pruneScheduled = false;
		if (!descriptions?.isConnected) return;
		const used = new Set(queryAllData(document, "tooltip-id").map((el) => el.getAttribute(dataKey("tooltip-id"))));
		Array.from(descriptions.children).forEach((span) => {
			if (!used.has(span.id)) span.remove();
		});
	}
	function nameOf(control) {
		const labelledBy = control.getAttribute("aria-labelledby");
		if (control.getAttribute("aria-label")) return control.getAttribute("aria-label");
		if (labelledBy) return labelledBy.split(/\s+/).map((id) => document.getElementById(id)?.textContent ?? "").join(" ");
		if (control.labels?.length) return Array.from(control.labels).map((label) => label.textContent).join(" ");
		return control.textContent;
	}
	var normalizeName = (text) => (text ?? "").replace(/\s+/g, " ").trim().toLowerCase();
	function hashId(text) {
		return elementId("tip-js", shortHash(text));
	}
	// resources/js/components/copyable.js
	var copyable_exports = /* @__PURE__ */ __exportAll({ copyable: () => copyable });
	function copyable({ failedText = null } = {}) {
		return {
			copied: false,
			timeout: null,
			_stopMorphHook: null,
			findTarget() {
				const targetId = this.$root.getAttribute(dataKey("copyable-target"));
				if (targetId) {
					const target = document.getElementById(targetId);
					if (target) return target;
				}
				return queryData(this.$el.closest(dataSelector("field-control")), "control") ?? queryData(this.$el.previousElementSibling, "control") ?? queryData(this.$el.parentElement?.previousElementSibling, "control");
			},
			init() {
				if (!this.findTarget() && !this.$el.hasAttribute(dataKey("copyable-content"))) {
					this.$el.remove();
					return;
				}
				this._stopMorphHook = keepAttributesOnMorph(this.$el, () => this.timeout !== null ? [dataKey("tooltip")] : []);
				bind(this.$el, { async ["@click"]() {
					clearTimeout(this.timeout);
					tooltip.hide(this.$el);
					this.copied = false;
					const content = this.$root.getAttribute(dataKey("copyable-content"));
					const currentTarget = content !== null ? null : this.findTarget();
					const text = content !== null ? content : currentTarget ? "value" in currentTarget ? currentTarget.value : currentTarget.innerText : null;
					const eventTarget = currentTarget ?? this.$root;
					if (text === null || text === "" || !await copyText(text, this.$el)) {
						emit(eventTarget, "failed", {}, { bubbles: true });
						if (failedText) {
							tooltip.show(this.$el, failedText);
							announce(failedText);
							this.reset();
						}
						return;
					}
					this.copied = true;
					this.$nextTick(() => {
						tooltip.show(this.$el);
						announce(this.$el.getAttribute(dataKey("tooltip")));
					});
					emit(eventTarget, "copied", {}, { bubbles: true });
					this.reset();
				} });
			},
			reset() {
				this.timeout = setTimeout(() => {
					tooltip.hide(this.$el);
					this.copied = false;
					this.timeout = null;
				}, 1500);
			},
			destroy() {
				this._stopMorphHook?.();
				clearTimeout(this.timeout);
				tooltip.hide(this.$el);
			}
		};
	}
	// resources/js/components/credit-card.js
	var credit_card_exports = /* @__PURE__ */ __exportAll({ creditCard: () => creditCard });
	var BRANDS = [
		["elo", /^(4011(78|79)|43(1274|8935)|45(1416|7393|763[12])|50(4175|6699|67[0-7]\d|9000)|627780|63(6297|6368)|650(03[^4]|04\d|05[01]|4(0[5-9]|3\d|8[5-9]|9\d)|5([0-2]\d|3[0-8])|9([2-6]\d|7[0-8])|541|700|720|901)|651652|655000|655021)/],
		["hipercard", /^(606282|3841[046]0)/],
		["americanexpress", /^3[47]/],
		["diners", /^3(0[0-5]|[68])/],
		["jcb", /^35(2[89]|[3-8])/],
		["discover", /^(6011|65|64[4-9]|622(12[6-9]|1[3-9]\d|[2-8]\d\d|9[01]\d|92[0-5]))/],
		["unionpay", /^62/],
		["maestro", /^(5018|5020|5038|5893|6304|6759|676[1-3])/],
		["mastercard", /^(5[1-5]|2(2[2-9]|[3-6]|7[01]|720))/],
		["visa", /^4/]
	];
	var GROUPS$4 = {
		americanexpress: [
			4,
			6,
			5
		],
		diners: [
			4,
			6,
			4
		],
		default: [
			4,
			4,
			4,
			4
		]
	};
	var FIELDS = {
		number: "cc-number",
		holderName: "cc-name",
		expirationDate: "cc-exp",
		cvv: "cc-csc"
	};
	function detectCardBrand(number) {
		const digits = String(number ?? "").replace(/\D/g, "");
		return BRANDS.find(([, pattern]) => pattern.test(digits))?.[0] ?? null;
	}
	function autocompleteField(container, token) {
		return container?.querySelector(`[autocomplete~="${token}"]`) ?? null;
	}
	function creditCard({ brands = {}, ...options } = {}) {
		return {
			brands,
			back: Boolean(options?.back),
			type: options?.type ?? null,
			values: {
				holderName: options?.holderName ?? null,
				number: options?.number ?? null,
				expirationDate: options?.expirationDate ?? null,
				cvv: options?.cvv ?? null
			},
			_container: null,
			_stopCommits: null,
			_width: 0,
			_resizeObserver: null,
			init() {
				const label = this.$root.getAttribute("aria-label");
				bind(this.$root, {
					["@click"]() {
						this.flip();
					},
					[":data-flipped"]() {
						return this.back ? "" : null;
					},
					[":aria-label"]() {
						return [label, this.brandOptions().label].filter(Boolean).join(" ");
					}
				});
				bind(queryData(this.$root, "credit-card-flip"), { [":aria-pressed"]() {
					return String(this.back);
				} });
				this._resizeObserver = new ResizeObserver(([entry]) => this._width = entry.contentRect.width);
				this._resizeObserver.observe(this.$root);
				this.connectFields();
			},
			destroy() {
				this._stopCommits?.();
				this._resizeObserver?.disconnect();
			},
			connectFields() {
				const target = options?.for;
				this._container = target ? document.getElementById(target) ?? (() => {
					try {
						return document.querySelector(target);
					} catch {
						return null;
					}
				})() : this.$root.closest("form");
				if (!this._container) return;
				this.readFields();
				const read = (e) => {
					if (this.fieldKey(e.target)) this.readFields();
				};
				listenWhileConnected(this.$root, this._container, "input", read);
				listenWhileConnected(this.$root, this._container, "change", read);
				listenWhileConnected(this.$root, this._container, "focusin", (e) => {
					const key = this.fieldKey(e.target);
					if (key) this.flip(key === "cvv");
				});
				onFormReset(this.$root, this._container.closest("form") ?? this._container.querySelector("form"), () => this.readFields());
				this._stopCommits = onLivewireCommit(({ succeed }) => succeed(() => this.$nextTick(() => this.readFields())));
			},
			fieldKey(el) {
				if (!el?.getAttribute) return null;
				const tokens = (el.getAttribute("autocomplete") ?? "").split(/\s+/);
				if (tokens.includes("cc-exp-month") || tokens.includes("cc-exp-year")) return "expirationDate";
				return Object.keys(FIELDS).find((key) => tokens.includes(FIELDS[key])) ?? null;
			},
			readFields() {
				const container = this._container;
				for (const [key, token] of Object.entries(FIELDS)) {
					const field = autocompleteField(container, token);
					if (field) this.values[key] = field.value || null;
				}
				const month = autocompleteField(container, "cc-exp-month");
				const year = autocompleteField(container, "cc-exp-year");
				if (month || year) this.values.expirationDate = month?.value || year?.value ? `${month?.value || "MM"}/${year?.value || "YYYY"}` : null;
			},
			brand() {
				if (this.type) return this.brands[this.type] ? this.type : "unknown";
				return detectCardBrand(this.values.number) ?? "unknown";
			},
			brandOptions() {
				return this.brands[this.brand()] ?? this.brands.unknown;
			},
			displayNumber() {
				const groups = GROUPS$4[this.brand()] ?? GROUPS$4.default;
				const number = String(this.values.number ?? "");
				if (!number) return groups.map((size) => "0".repeat(size)).join(" ");
				if (/[^\d\s]/.test(number)) return number;
				const digits = number.replace(/\D/g, "").slice(0, 19);
				const parts = [];
				let start = 0;
				for (const size of groups) {
					if (start >= digits.length) break;
					parts.push(digits.slice(start, start + size));
					start += size;
				}
				if (start < digits.length) parts.push(digits.slice(start));
				return parts.join(" ");
			},
			fit(el, max, value, truncate = false) {
				if (!this._width) return;
				this.$nextTick(() => {
					el.removeAttribute("textLength");
					el.removeAttribute("lengthAdjust");
					if (el.getComputedTextLength() <= max) return;
					if (truncate) {
						const text = el.textContent.trim();
						for (let end = text.length - 1; end > 0 && el.getComputedTextLength() > max; end--) el.textContent = `${text.slice(0, end).trimEnd()}…`;
						return;
					}
					el.setAttribute("textLength", max);
					el.setAttribute("lengthAdjust", "spacingAndGlyphs");
				});
			},
			update(values = {}) {
				const { back, type, ...rest } = values;
				if (type !== void 0) this.type = type;
				for (const key of Object.keys(rest)) if (key in this.values) this.values[key] = rest[key];
				if (back !== void 0) this.flip(Boolean(back));
			},
			flip(back = !this.back) {
				if (this.back === back) return;
				this.back = back;
				emit(this.$root, "flipped", { back });
			}
		};
	}
	// resources/js/components/date-picker.js
	var date_picker_exports = /* @__PURE__ */ __exportAll({ datePicker: () => datePicker });
	var startOfQuarter = (date) => new Date(date.getFullYear(), Math.floor(date.getMonth() / 3) * 3, 1);
	var endOfQuarter = (date) => new Date(date.getFullYear(), Math.floor(date.getMonth() / 3) * 3 + 3, 0);
	var DATE_STYLES = [
		"full",
		"long",
		"medium",
		"short"
	];
	var DEFAULT_FORMAT = "medium";
	function datePicker({ range = false, dateRange = false, multiple = null, format = null, trigger = null, openTo = null, forceOpenTo = null, confirm = null, patternLetters = {}, typedMessages = {}, ...calendarOptions } = {}) {
		if (format && !DATE_STYLES.includes(format)) {
			console.warn(`[tallkit] tk:date-picker received an invalid "format" ("${format}"). Expected one of: ${DATE_STYLES.join(", ")}. Falling back to "${DEFAULT_FORMAT}".`);
			format = DEFAULT_FORMAT;
		}
		const mode = range ? "range" : null;
		const _popover = popover({
			mode: "dropdown",
			position: "bottom",
			align: "start"
		});
		const _calendar = calendar({
			range,
			multiple,
			openTo,
			...calendarOptions
		});
		const _bindableField = bindableField({
			key: "date-picker",
			property: "committed",
			serialize() {
				return this.committedString();
			},
			deserialize(raw) {
				this.preset = raw?.preset ?? null;
				return this.parseInitialValue(raw);
			},
			toWire: dateRange ? function() {
				return this.committedRange();
			} : null
		});
		return {
			..._popover,
			..._calendar,
			..._bindableField,
			rendered: false,
			committed: null,
			preset: null,
			typed: "",
			typing: false,
			typedInvalid: false,
			destroy() {
				_popover.destroy.call(this);
				_calendar.destroy.call(this);
			},
			init() {
				_popover.init.call(this);
				_calendar.init.call(this);
				this.committed = this.value;
				_bindableField.init.call(this);
				if (JSON.stringify(this.value) !== JSON.stringify(this.committed)) this.value = this.committed;
				this.syncTyped();
				this.$watch("value", () => {
					this.syncTyped();
					if (confirm) return;
					if (mode === "range" && this.value && !(this.value.start && this.value.end)) return;
					this.committed = this.value;
					if (multiple) return;
					if (mode === "range" && !this.value) return;
					if (this.typing) return;
					this.close();
				});
				this.$watch("committed", () => {
					if (JSON.stringify(this.value) !== JSON.stringify(this.committed)) this.value = this.committed;
				});
				this.$watch("typed", () => {
					if (!this.typing) return;
					this.commitTyped();
				});
			},
			isDisabled() {
				return !!queryData(this.$root, "control")?.disabled;
			},
			open(focus = true) {
				if (this.isDisabled()) return;
				this.rendered = true;
				_popover.open.call(this, focus);
			},
			onOpen() {
				this.rendered = true;
				if (confirm) this.value = this.committed;
				if (forceOpenTo && openTo) this.anchorMonth = startOfMonth(parseIsoDate(openTo));
				else if (this.firstSelectedIso()) {
					this.focused = this.firstSelectedIso();
					this.anchorMonth = startOfMonth(this.firstAnchorDate());
				}
				_popover.onOpen.call(this);
			},
			close() {
				if (confirm || mode === "range" && this.value && !(this.value.start && this.value.end)) this.revert();
				_popover.close.call(this);
			},
			clear() {
				_calendar.clear.call(this);
				this.discardTyped();
			},
			revert() {
				this.value = this.committed;
				this.rangeAnchor = null;
				this.hoverIso = null;
			},
			apply() {
				this.committed = this.value;
				this.close();
			},
			cancel() {
				this.revert();
				this.close();
			},
			setSingleValue(iso) {
				if (this.isDisabled()) return;
				if (mode === "range" || multiple) return;
				if (iso && this.isDayDisabled(iso)) return;
				this.value = iso || null;
				this.focused = this.value ?? this.focused;
				this.dispatchPicked(this.value);
			},
			formatted() {
				if (!this.value) return null;
				const formatter = dateTimeFormatter(this.locale, { dateStyle: format ?? DEFAULT_FORMAT }, { dateStyle: DEFAULT_FORMAT });
				if (mode === "range") {
					if (!this.value.start || !this.value.end) return null;
					const start = parseIsoDate(this.value.start);
					const end = parseIsoDate(this.value.end);
					if (!start || !end) return null;
					return formatter.formatRange ? formatter.formatRange(start, end) : `${formatter.format(start)} – ${formatter.format(end)}`;
				}
				if (multiple) {
					const dates = (this.value ?? []).map(parseIsoDate).filter(Boolean);
					return dates.length ? dates.map((date) => formatter.format(date)).join(", ") : null;
				}
				const date = parseIsoDate(this.value);
				return date ? formatter.format(date) : null;
			},
			committedRange() {
				if (!this.committed?.start) return null;
				const range = {
					start: this.committed.start,
					end: this.committed.end ?? null
				};
				const preset = this.presetRange(this.preset);
				if (preset && preset.start === range.start && preset.end === range.end) range.preset = this.preset;
				return range;
			},
			committedString() {
				if (mode === "range") {
					if (!this.committed?.start) return null;
					return this.committed.end ? `${this.committed.start}/${this.committed.end}` : this.committed.start;
				}
				if (multiple) return (this.committed ?? []).join(",");
				return this.committed ?? null;
			},
			typable() {
				return trigger === "input" && !multiple;
			},
			maskPattern() {
				const single = formatTypedDate("2000-01-02", this.locale).replace(/\d/g, "9");
				return mode === "range" ? `${single} – ${single}` : single;
			},
			typedPlaceholder() {
				const single = typedDatePattern(this.locale, patternLetters);
				return mode === "range" ? `${single} – ${single}` : single;
			},
			typedInput() {
				return findFieldInput(this.field) ?? queryData(this.$root, "input");
			},
			setTypedError(message = null) {
				this.typedInvalid = !!message;
				typedError(this.typedInput(), message);
			},
			requiredDigitCount() {
				return mode === "range" ? 16 : 8;
			},
			syncTyped() {
				if (!this.typable()) return;
				this.typed = this.formattedEditable();
				if (this.typedInvalid) this.setTypedError();
			},
			discardTyped() {
				if (!this.typable()) return;
				this.typing = false;
				this.syncTyped();
				const input = this.typedInput();
				if (input && input.value !== this.typed) input.value = this.typed;
			},
			onFieldReset() {
				this.discardTyped();
			},
			onExternalValue() {
				if (!this.typing) this.discardTyped();
			},
			formattedEditable() {
				if (mode === "range") {
					const start = this.value?.start ? formatTypedDate(this.value.start, this.locale) : "";
					const end = this.value?.end ? formatTypedDate(this.value.end, this.locale) : "";
					if (!start && !end) return "";
					return `${start} – ${end}`;
				}
				return this.value ? formatTypedDate(this.value, this.locale) : "";
			},
			commitTyped(final = false) {
				if (this.isDisabled()) return;
				if (!this.typable()) return;
				if (final && !this.typed.trim()) {
					this.setTypedError();
					if (this.firstSelectedIso()) {
						this.clear();
						this.dispatchPicked(this.value);
					}
					return;
				}
				const invalid = () => final && this.setTypedError(typedMessages.invalid ?? "Enter a valid date.");
				const unavailable = () => final && this.setTypedError(typedMessages.unavailable ?? "This date is not available.");
				if ((this.typed.match(/\d/g) ?? []).length < this.requiredDigitCount()) return invalid();
				if (mode === "range") {
					const [rawStart, rawEnd] = this.typed.split(/\s*[–—]\s*/);
					const start = parseTypedDate(rawStart, this.locale);
					const end = parseTypedDate(rawEnd, this.locale);
					if (!start || !end) return invalid();
					const [lo, hi] = start <= end ? [start, end] : [end, start];
					this.rangeAnchor = null;
					if (!this.rangeAllowed(lo, hi)) return unavailable();
					this.setTypedError();
					if (this.value?.start === lo && this.value?.end === hi) return;
					this.value = {
						start: lo,
						end: hi
					};
					this.hoverIso = null;
					this.focused = hi;
					this.anchorMonth = startOfMonth(parseIsoDate(hi));
					this.dispatchPicked(this.value);
				} else {
					const iso = parseTypedDate(this.typed, this.locale);
					if (!iso) return invalid();
					if (this.isDayDisabled(iso)) return unavailable();
					this.setTypedError();
					this.value = iso;
					this.focused = iso;
					this.anchorMonth = startOfMonth(parseIsoDate(iso));
					this.dispatchPicked(iso);
				}
			},
			confirmTyped() {
				this.commitTyped(true);
				this.typing = false;
				if (!this.typedInvalid) this.syncTyped();
				if (!confirm) this.close();
			},
			onFieldBlur(event) {
				if (!this.$root.contains(event.relatedTarget)) {
					this.confirmTyped();
					return;
				}
				this.commitTyped(true);
				this.typing = false;
				if (!this.typedInvalid) this.syncTyped();
			},
			onFieldTab(event) {
				if (confirm || !this.isOpened()) return;
				const next = focusTargetOutside(this.$root, { backward: event.shiftKey });
				if (!next) return;
				event.preventDefault();
				this.close();
				next.focus();
			},
			presetRange(key) {
				if (mode !== "range") return null;
				const today = formatIsoDate(/* @__PURE__ */ new Date());
				const todayDate = parseIsoDate(today);
				const week = (iso) => {
					const start = formatIsoDate(startOfWeek(parseIsoDate(iso), this.startDay));
					return {
						start,
						end: addDays(start, 6)
					};
				};
				const month = (offset) => {
					const date = addMonths(todayDate, offset);
					return {
						start: formatIsoDate(startOfMonth(date)),
						end: formatIsoDate(endOfMonth(date))
					};
				};
				const quarter = (offset) => {
					const date = addMonths(startOfQuarter(todayDate), offset * 3);
					return {
						start: formatIsoDate(startOfQuarter(date)),
						end: formatIsoDate(endOfQuarter(date))
					};
				};
				const months = (count) => {
					const end = this.shiftMonth(today, count);
					return parseIsoDate(end).getDate() < todayDate.getDate() ? end : addDays(end, -1);
				};
				const year = (offset) => ({
					start: `${todayDate.getFullYear() + offset}-01-01`,
					end: `${todayDate.getFullYear() + offset}-12-31`
				});
				switch (key) {
					case "today": return {
						start: today,
						end: today
					};
					case "yesterday": return {
						start: addDays(today, -1),
						end: addDays(today, -1)
					};
					case "tomorrow": return {
						start: addDays(today, 1),
						end: addDays(today, 1)
					};
					case "thisWeek": return week(today);
					case "lastWeek": return week(addDays(today, -7));
					case "nextWeek": return week(addDays(today, 7));
					case "last7Days": return {
						start: addDays(today, -6),
						end: today
					};
					case "last14Days": return {
						start: addDays(today, -13),
						end: today
					};
					case "last30Days": return {
						start: addDays(today, -29),
						end: today
					};
					case "next7Days": return {
						start: today,
						end: addDays(today, 6)
					};
					case "next14Days": return {
						start: today,
						end: addDays(today, 13)
					};
					case "next30Days": return {
						start: today,
						end: addDays(today, 29)
					};
					case "thisMonth": return month(0);
					case "lastMonth": return month(-1);
					case "nextMonth": return month(1);
					case "thisQuarter": return quarter(0);
					case "lastQuarter": return quarter(-1);
					case "nextQuarter": return quarter(1);
					case "thisYear": return year(0);
					case "lastYear": return year(-1);
					case "nextYear": return year(1);
					case "yearToDate": return {
						start: `${todayDate.getFullYear()}-01-01`,
						end: today
					};
					case "last3Months": return {
						start: this.shiftMonth(addDays(today, 1), -3),
						end: today
					};
					case "last6Months": return {
						start: this.shiftMonth(addDays(today, 1), -6),
						end: today
					};
					case "next3Months": return {
						start: today,
						end: months(3)
					};
					case "next6Months": return {
						start: today,
						end: months(6)
					};
					default: return null;
				}
			},
			presetAvailable(key) {
				const range = this.presetRange(key);
				return !!range && this.rangeAllowed(range.start, range.end);
			},
			isPresetActive(key) {
				const range = this.presetRange(key);
				if (!range) return false;
				const chosen = this.presetRange(this.preset);
				if (chosen && this.value?.start === chosen.start && this.value?.end === chosen.end) return key === this.preset;
				return this.value?.start === range.start && this.value?.end === range.end;
			},
			applyPreset(key) {
				if (this.isDisabled()) return;
				const range = this.presetRange(key);
				if (!range || !this.rangeAllowed(range.start, range.end)) return;
				this.preset = key;
				this.value = range;
				this.focused = range.end;
				this.dispatchPicked(range);
			}
		};
	}
	// resources/js/components/datetime-picker.js
	var datetime_picker_exports = /* @__PURE__ */ __exportAll({ datetimePicker: () => datetimePicker });
	var MOMENT = /^(\d{4}-\d{2}-\d{2})(?:[T ](\d{2}:\d{2}))?/;
	function datetimePicker({ value = null, defaultTime = null, range = false } = {}) {
		return {
			date: null,
			time: null,
			endTime: null,
			value,
			init() {
				this.read(this.value);
				this.$root.addEventListener("click", (event) => {
					if (event.target.closest("legend")?.parentElement !== this.$root.querySelector("fieldset")) return;
					const control = queryData(this.$root, "control");
					if (control && !control.disabled) control.focus();
				});
				this.$watch("value", (next) => {
					if (next !== this.compose()) this.read(next);
				});
				this.$watch("date", () => {
					if (this.date && defaultTime) {
						this.time ||= defaultTime;
						if (range) this.endTime ||= defaultTime;
					}
					this.value = this.compose();
				});
				this.$watch("time", () => this.value = this.compose());
				this.$watch("endTime", () => this.value = this.compose());
			},
			compose() {
				const at = (date, time) => `${date} ${time || defaultTime || "00:00"}`;
				if (!range) return this.date ? at(this.date, this.time) : null;
				const [start, end] = String(this.date ?? "").split("/");
				return start && end ? `${at(start, this.time)}/${at(end, this.endTime)}` : null;
			},
			read(full) {
				const [first, second] = String(full ?? "").split("/");
				const start = first?.match(MOMENT);
				const end = second?.match(MOMENT);
				if (!range) {
					this.date = start ? start[1] : null;
					this.time = start ? start[2] ?? null : null;
					return;
				}
				this.date = start && end ? `${start[1]}/${end[1]}` : null;
				this.time = start ? start[2] ?? null : null;
				this.endTime = end ? end[2] ?? null : null;
			}
		};
	}
	// resources/js/components/disclosure.js
	var disclosure_exports = /* @__PURE__ */ __exportAll({
		TRIGGER_SELECTOR: () => TRIGGER_SELECTOR,
		disclosure: () => disclosure
	});
	var TRIGGER_SELECTOR = ":scope > button, :scope > [role=\"heading\"] > button";
	function disclosure() {
		const _toggleable = toggleable();
		return {
			..._toggleable,
			_stopMorphHook: null,
			observer: null,
			init() {
				_toggleable.init.call(this, this.$root.hasAttribute("data-open"));
				const panel = this.$root.querySelector(":scope > button + *, :scope > [role=\"heading\"] + *");
				if (panel && !panel.id) panel.id = randomId("disclosure");
				const buttons = Array.from(this.$root.querySelectorAll(TRIGGER_SELECTOR));
				buttons.forEach((button) => {
					if (!button.id) button.id = randomId("disclosure", "trigger");
				});
				if (panel?.getAttribute("role") === "region" && buttons[0] && !panel.hasAttribute("aria-labelledby")) panel.setAttribute("aria-labelledby", buttons[0].id);
				this.observer = new MutationObserver(() => {
					const opened = this.$root.hasAttribute("data-open");
					if (this.$root.closest(dataSelector("disclosure-settling"))) this.opened = opened;
					else this.setOpened(opened);
				});
				this.observer.observe(this.$root, { attributeFilter: ["data-open"] });
				const stops = [
					keepAttributesOnMorph(buttons, [
						"id",
						"aria-controls",
						"aria-expanded"
					]),
					keepAttributesOnMorph(panel, ["id", "aria-labelledby"]),
					onElementMorph(this.$root, ({ toEl }) => {
						if (!toEl.querySelectorAll) return;
						const incoming = [...toEl.querySelectorAll(TRIGGER_SELECTOR), toEl.querySelector(":scope > button + *, :scope > [role=\"heading\"] + *")];
						[...buttons, panel].forEach((node, index) => {
							if (node && incoming[index]) incoming[index].id ||= node.id;
						});
					})
				];
				this._stopMorphHook = () => stops.forEach((stop) => stop?.());
				bind(buttons, {
					[":aria-controls"]() {
						return panel?.id ?? null;
					},
					[":aria-expanded"]() {
						return String(this.opened);
					},
					["@click"]() {
						this.toggle();
					}
				});
			},
			open() {
				this.$root.setAttribute("data-open", "");
				_toggleable.open.call(this);
			},
			close() {
				this.$root.removeAttribute("data-open");
				_toggleable.close.call(this);
			},
			destroy() {
				this.observer?.disconnect();
				this._stopMorphHook?.();
			}
		};
	}
	// resources/js/components/disclosure-group.js
	var disclosure_group_exports = /* @__PURE__ */ __exportAll({ disclosureGroup: () => disclosureGroup });
	function disclosureGroup({ exclusive = false } = {}) {
		return {
			observer: null,
			value: exclusive ? null : [],
			init() {
				const selector = dataSelector("disclosure-item");
				const own = (el) => el.matches?.(selector) && el.closest(dataSelector("disclosure-group")) === this.$root;
				const getItems = () => queryAllData(this.$root, "disclosure-item").filter(own);
				const itemsIn = (node) => node instanceof Element ? [node, ...queryAllData(node, "disclosure-item")].filter((el) => el.matches(selector)) : [];
				const isOpen = (item) => item.hasAttribute("data-open");
				const normalize = (value) => [].concat(value ?? []).map(String);
				const settling = dataKey("disclosure-settling");
				const closedByGroup = /* @__PURE__ */ new Set();
				const closeOthers = (keep) => getItems().forEach((item) => {
					if (item === keep || !isOpen(item)) return;
					closedByGroup.add(item);
					item.removeAttribute("data-open");
				});
				const readValue = () => {
					const names = getItems().filter(isOpen).map((item) => item.dataset.name).filter((name) => name !== void 0);
					return exclusive ? names[0] ?? null : names;
				};
				const syncValue = () => {
					const value = readValue();
					if (JSON.stringify(normalize(value)) === JSON.stringify(normalize(this.value))) return false;
					this.value = value;
					return true;
				};
				const applyValue = () => {
					const names = normalize(this.value);
					getItems().filter((item) => item.dataset.name !== void 0).forEach((item) => item.toggleAttribute("data-open", names.includes(item.dataset.name)));
				};
				const triggers = () => getItems().flatMap((item) => Array.from(item.querySelectorAll(TRIGGER_SELECTOR))).filter((el) => !el.disabled && el.getAttribute("aria-disabled") !== "true");
				const focusTrigger = (event, pick) => {
					const list = triggers();
					const index = list.indexOf(event.target);
					if (index === -1) return;
					event.preventDefault();
					pick(list, index)?.focus();
				};
				if (exclusive) {
					const [first, ...rest] = getItems().filter(isOpen);
					if (rest.length) closeOthers(first);
					closedByGroup.clear();
				}
				this.value = readValue();
				this.observer = new MutationObserver((records) => {
					const changed = [...new Set(records.filter((record) => record.type === "attributes").map((record) => record.target).filter(own))].filter((item) => !closedByGroup.delete(item));
					const added = records.flatMap((record) => Array.from(record.addedNodes)).flatMap(itemsIn).filter(own);
					const removed = records.some((record) => Array.from(record.removedNodes).some((node) => itemsIn(node).length));
					if (!changed.length && !added.length && !removed) return;
					if (exclusive) {
						const opened = [...changed, ...added].filter(isOpen).at(-1);
						if (opened) closeOthers(opened);
					}
					if ((syncValue() || changed.length) && !this.$root.hasAttribute(settling)) emit(this.$root, "changed", { items: getItems() });
				});
				this.observer.observe(this.$root, {
					subtree: true,
					childList: true,
					attributeFilter: ["data-open"]
				});
				this.$watch("value", applyValue);
				this.$root.setAttribute(settling, "");
				requestAnimationFrame(() => requestAnimationFrame(() => requestAnimationFrame(() => this.$root.removeAttribute(settling))));
				bind(this.$root, {
					["@keydown.arrow-down"](event) {
						focusTrigger(event, (list, index) => list[(index + 1) % list.length]);
					},
					["@keydown.arrow-up"](event) {
						focusTrigger(event, (list, index) => list.at(index - 1));
					},
					["@keydown.home"](event) {
						focusTrigger(event, (list) => list[0]);
					},
					["@keydown.end"](event) {
						focusTrigger(event, (list) => list.at(-1));
					}
				});
			},
			destroy() {
				this.observer?.disconnect();
			}
		};
	}
	// resources/js/components/echarts.js
	var echarts_exports = /* @__PURE__ */ __exportAll({ echarts: () => echarts });
	function echarts() {
		const _loadable = loadable();
		let chart = null;
		let source = null;
		return {
			..._loadable,
			...dataOptions(),
			...serverOptions(),
			_resizeObserver: null,
			_stopColorScheme: null,
			getChart() {
				return chart;
			},
			init() {
				this.load(() => loadRemoteAssets(() => typeof window.echarts?.init === "function", "https://cdn.jsdelivr.net/npm/echarts@6"));
				this.followServerOptions((next) => {
					if (this.isCompleted() && this.$refs.target) this.render(next);
				});
				this._stopColorScheme = onColorSchemeChange((dark) => {
					if (!chart) return;
					chart.setTheme(dark ? "dark" : null);
					if (source) chart.setOption(source, { notMerge: true });
				});
			},
			render(options = {}) {
				try {
					if (!chart) {
						chart = window.echarts.init(this.$refs.target, isDarkMode() ? "dark" : null);
						const resize = debounce(() => chart?.resize(), 100);
						this._resizeObserver = new ResizeObserver(resize);
						this._resizeObserver.observe(this.$refs.target);
					}
					const option = {
						backgroundColor: "transparent",
						...mergeOptions(options, this.getDataOptions(this.$refs.target))
					};
					const replaceMerge = Object.keys(source ?? {}).filter((key) => !(key in option));
					if ("series" in option) replaceMerge.push("series");
					chart.setOption(option, { replaceMerge });
					source = option;
					emit(this.$refs.target, "rendered", { chart }, { later: true });
				} catch (e) {
					this.fail(e);
				}
			},
			destroy() {
				_loadable.destroy.call(this);
				this.stopFollowingServerOptions();
				this._stopColorScheme?.();
				this._resizeObserver?.disconnect();
				this._resizeObserver = null;
				chart?.dispose();
				chart = null;
				source = null;
			}
		};
	}
	// resources/js/toast.js
	var TOAST_CONTAINER_KEY = globalKey("ToastContainer");
	var TOAST_READY_KEY = globalKey("ToastReady");
	var TOAST_QUEUE_KEY = globalKey("ToastQueue");
	function toast$1(...args) {
		if (args.length === 0) return {
			success: (...props) => toast$1({
				...parseArgs(...props),
				type: "success"
			}),
			error: (...props) => toast$1({
				...parseArgs(...props),
				type: "error"
			}),
			info: (...props) => toast$1({
				...parseArgs(...props),
				type: "info"
			}),
			warning: (...props) => toast$1({
				...parseArgs(...props),
				type: "warning"
			}),
			loading: (...props) => toast$1({
				duration: false,
				progress: false,
				swipe: false,
				...parseArgs(...props),
				type: "loading"
			}),
			promise: (promise, messages = {}) => {
				const target = findContainer();
				if (target) return target.promise(promise, messages);
				(window[TOAST_QUEUE_KEY] ??= []).push({
					promise,
					messages
				});
				return promise;
			},
			close: (id) => sendToastEvent(eventName("toast-close"), { id })
		};
		const detail = { ...parseArgs(...args) };
		detail.id ??= randomId("toast");
		sendToastEvent(eventName("toast"), detail);
		return detail.id;
	}
	var findContainer = () => {
		const el = window[TOAST_READY_KEY] ? window[TOAST_CONTAINER_KEY] : null;
		return el?.isConnected && window.Alpine ? window.Alpine.$data(el) : null;
	};
	function sendToastEvent(event, detail) {
		if (window[TOAST_READY_KEY]) emit(document, event, detail);
		else (window[TOAST_QUEUE_KEY] ??= []).push({
			event,
			detail
		});
	}
	var parseArgs = (...args) => {
		if (typeof args[0] === "object" && args[0] !== null && !Array.isArray(args[0])) return args[0];
		const [message, title, type, duration, position, progress, size, invert, actions, id] = args;
		return Object.fromEntries(Object.entries({
			message,
			title,
			type,
			duration,
			position,
			progress,
			size,
			invert,
			actions,
			id
		}).filter(([, value]) => value !== null && value !== void 0));
	};
	// resources/js/mixins/editor.js
	var EDITOR_GROUP_ORDER = [
		"text",
		"heading",
		"color",
		"size",
		"script",
		"align",
		"link",
		"list",
		"media",
		"table",
		"quote",
		"code"
	];
	function parseToolbar(toolbar, groupOrder) {
		const tokens = (toolbar ?? "").trim().split(/\s+/).filter(Boolean);
		if (!tokens.length) return null;
		if (tokens.includes("none")) return [];
		tokens.filter((token) => token !== "full" && !groupOrder.includes(token)).forEach((token) => console.warn(`[tallkit] Unknown editor toolbar group "${token}"`));
		if (tokens.includes("full")) return groupOrder;
		return groupOrder.filter((group) => tokens.includes(group));
	}
	function editorField() {
		return {
			_stopBlur: null,
			_modelEffect: null,
			_lockObserver: null,
			_ariaObserver: null,
			_stopLabelFocus: null,
			input: null,
			_lastSynced: null,
			initField() {
				this.input = queryData(this.$root, "control");
				this._stopBlur?.();
				this._stopBlur = hasBlurModel(this.input) ? blurOnFocusLeave(this.$root, this.input) : null;
				this._stopLabelFocus?.();
				this._stopLabelFocus = focusOnLabelClick(this.input, () => {
					const editor = this.getEditor?.();
					if (this.lockState() === "disabled") return;
					if (editor?.commands?.focus) editor.commands.focus();
					else editor?.focus?.();
				});
				const prop = wireModel(this.input);
				if (!prop) onFormReset(this.$root, this.input?.form, () => {
					if (this.isCompleted()) this.applyExternalValue(this.input.value);
				});
				if (this.$wire && prop) {
					this.$wire.$watch(prop.name, (value) => {
						if (value === this._lastSynced || !this.isCompleted()) return;
						this.applyExternalValue(value);
					});
					return;
				}
				this.$nextTick(() => {
					const model = this.input?._x_model;
					if (!model) return;
					this._modelEffect = window.Alpine.effect(() => {
						const value = model.get();
						if (value !== this._lastSynced && this.isCompleted()) this.applyExternalValue(value);
					});
				});
			},
			sync(value) {
				this._lastSynced = value;
				setFieldValue(this.input, value);
			},
			lockState() {
				if (this.input?.matches(":disabled")) return "disabled";
				if (this.input?.readOnly) return "readonly";
				return null;
			},
			followLockState(apply, toolbar = () => null) {
				const update = () => {
					const state = this.lockState();
					apply(state !== null);
					toolbar()?.toggleAttribute("inert", state !== null);
					if (state) this.$root.setAttribute(dataKey("editor-state"), state);
					else this.$root.removeAttribute(dataKey("editor-state"));
				};
				update();
				this._lockObserver?.disconnect();
				this._lockObserver = new MutationObserver(update);
				this._lockObserver.observe(this.input, {
					attributes: true,
					attributeFilter: ["disabled", "readonly"]
				});
			},
			stopFollowingField() {
				this._stopBlur?.();
				this._stopBlur = null;
				this._lockObserver?.disconnect();
				this._lockObserver = null;
				this._ariaObserver?.disconnect();
				this._ariaObserver = null;
				this._stopLabelFocus?.();
				this._stopLabelFocus = null;
				if (this._modelEffect) window.Alpine.release(this._modelEffect);
				this._modelEffect = null;
			},
			followFieldAria(target) {
				const copy = () => {
					const el = target();
					if (!el) return;
					["aria-describedby", "aria-invalid"].forEach((name) => {
						const value = this.input.getAttribute(name);
						if (value === null) el.removeAttribute(name);
						else if (el.getAttribute(name) !== value) el.setAttribute(name, value);
					});
				};
				copy();
				this._ariaObserver?.disconnect();
				this._ariaObserver = new MutationObserver(copy);
				this._ariaObserver.observe(this.input, {
					attributes: true,
					attributeFilter: ["aria-describedby", "aria-invalid"]
				});
			}
		};
	}
	function readAsDataURL(file) {
		return new Promise((resolve, reject) => {
			const reader = new FileReader();
			reader.onload = () => resolve(reader.result);
			reader.onerror = () => reject(reader.error);
			reader.readAsDataURL(file);
		});
	}
	var FALLBACK_MESSAGES = {
		tooLarge: "The file may not be larger than :size.",
		invalidType: "This file type is not allowed.",
		failed: "The file could not be uploaded.",
		expired: "The page has expired. Reload it and try again.",
		tooManyUploads: "Too many uploads at once. Wait a moment and try again."
	};
	var STATUS_MESSAGES = {
		419: "expired",
		429: "tooManyUploads"
	};
	function uploadMessage(messages, key, replace = {}) {
		return format$1(messages?.[key] ?? FALLBACK_MESSAGES[key], replace);
	}
	async function uploadEditorFile(file, { type, upload, messages = {}, signal = null } = {}) {
		if (!upload?.url) return readAsDataURL(file);
		if (upload.maxSize && !(type in upload.maxSize)) throw new Error(uploadMessage(messages, "invalidType"));
		const limit = upload.maxSize?.[type];
		if (limit && file.size > limit * 1024) throw new Error(uploadMessage(messages, "tooLarge", { size: formatUploadSize(limit) }));
		const body = new FormData();
		body.append("file", file, file.name);
		if (limit) body.append("max_size", String(limit));
		const response = await fetch(upload.url, {
			method: "POST",
			credentials: "same-origin",
			headers: {
				Accept: "application/json",
				...csrfHeaders(upload.url)
			},
			body,
			signal
		}).catch((e) => {
			throw new Error(uploadMessage(messages, "failed"), { cause: e });
		});
		const result = await response.json().catch(() => ({}));
		if (!response.ok || !result.url) {
			const own = STATUS_MESSAGES[response.status];
			throw new Error(own ? uploadMessage(messages, own) : result.message || uploadMessage(messages, "failed"));
		}
		return result.url;
	}
	function reportUploadFailed(el, error, { file, type, messages = {}, notify = true } = {}) {
		console.error("[tallkit] An upload failed.", error);
		const message = error instanceof Error && error.message ? error.message : uploadMessage(messages, "failed");
		if (emit(el, "upload-failed", {
			error,
			file,
			type,
			message
		}, {
			bubbles: true,
			cancelable: true
		})?.defaultPrevented || !notify) return message;
		if (window[TOAST_CONTAINER_KEY]?.isConnected) toast$1().error({ message });
		else window.alert(message);
		return message;
	}
	// resources/js/components/editorjs.js
	var editorjs_exports = /* @__PURE__ */ __exportAll({ editorjs: () => editorjs });
	var GROUPS$3 = {
		text: {
			scripts: ["https://cdn.jsdelivr.net/npm/@editorjs/inline-code@1", "https://cdn.jsdelivr.net/npm/@editorjs/underline@1"],
			inline: [
				"bold",
				"italic",
				"underline",
				"inlineCode"
			],
			tools: () => ({
				inlineCode: window.InlineCode,
				underline: window.Underline
			})
		},
		heading: {
			scripts: ["https://cdn.jsdelivr.net/npm/@editorjs/header@2"],
			tools: () => ({ heading: window.Header })
		},
		color: {
			scripts: ["https://cdn.jsdelivr.net/npm/@editorjs/marker@1"],
			inline: ["marker"],
			tools: () => ({ marker: window.Marker })
		},
		link: {
			scripts: [],
			inline: ["link"],
			tools: () => ({})
		},
		list: {
			scripts: ["https://cdn.jsdelivr.net/npm/@editorjs/list@2"],
			tools: () => ({ list: {
				class: window.EditorjsList,
				inlineToolbar: true
			} })
		},
		media: {
			scripts: ["https://cdn.jsdelivr.net/npm/@editorjs/simple-image@1", "https://cdn.jsdelivr.net/npm/@editorjs/embed@2"],
			tools: () => ({
				simpleImage: window.SimpleImage,
				embed: window.Embed
			})
		},
		table: {
			scripts: ["https://cdn.jsdelivr.net/npm/@editorjs/table@2"],
			tools: () => ({ table: window.Table })
		},
		quote: {
			scripts: [
				"https://cdn.jsdelivr.net/npm/@editorjs/quote@2",
				"https://cdn.jsdelivr.net/npm/@editorjs/warning@1",
				"https://cdn.jsdelivr.net/npm/@editorjs/delimiter@1"
			],
			tools: () => ({
				quote: {
					class: window.Quote,
					inlineToolbar: true
				},
				warning: window.Warning,
				delimiter: window.Delimiter
			})
		},
		code: {
			scripts: ["https://cdn.jsdelivr.net/npm/@editorjs/code@2", "https://cdn.jsdelivr.net/npm/@editorjs/raw@2"],
			tools: () => ({
				code: window.CodeTool,
				raw: window.RawTool
			})
		}
	};
	function parseData(value) {
		if (!value) return void 0;
		try {
			const data = typeof value === "string" ? JSON.parse(value) : value;
			if (data && Array.isArray(data.blocks)) return sanitizeEditorjsData(data, (html) => window.DOMPurify.sanitize(html), window.Embed?.services);
		} catch {}
		console.warn("[tallkit] The Editor.js value is not Editor.js data (JSON with \"blocks\"): it starts empty.", value);
	}
	function editorjs({ options = {}, scripts = [], styles = [], toolbar = null, i18n = null } = {}) {
		const _loadable = loadable();
		let editor = null;
		return {
			..._loadable,
			...dataOptions(),
			...editorField(),
			_saveToken: 0,
			getEditor() {
				return editor;
			},
			init() {
				this.initField();
				const groups = parseToolbar(toolbar, EDITOR_GROUP_ORDER) ?? EDITOR_GROUP_ORDER;
				this.load(() => loadRemoteAssets(() => !!window.EditorJS && !!window.DOMPurify, [
					"https://cdn.jsdelivr.net/npm/dompurify@3/dist/purify.min.js",
					"https://cdn.jsdelivr.net/npm/@editorjs/editorjs@2",
					...groups.flatMap((group) => GROUPS$3[group]?.scripts ?? [])
				], null, {
					scripts,
					styles
				}).then(() => this.mount(groups)));
			},
			applyExternalValue(value) {
				editor.render(parseData(value) ?? { blocks: [] });
			},
			mount(groups) {
				if (this.isDestroyed()) return;
				const extra = mergeOptions(options, this.getDataOptions(this.input));
				editor = new window.EditorJS({
					...mergeOptions({
						holder: this.$refs.root,
						tools: groups.reduce((tools, group) => ({
							...tools,
							...GROUPS$3[group]?.tools()
						}), {}),
						inlineToolbar: groups.flatMap((group) => GROUPS$3[group]?.inline ?? []),
						...i18n ? { i18n: { messages: i18n } } : {},
						data: parseData(this.input.value),
						readOnly: this.lockState() !== null
					}, extra),
					onChange: async (api, event) => {
						extra.onChange?.(api, event);
						const token = ++this._saveToken;
						const output = await api.saver.save();
						if (token !== this._saveToken) return;
						this.sync(output.blocks?.length ? JSON.stringify(output) : "");
					}
				});
				const instance = editor;
				return editor.isReady.then(() => {
					if (this.isDestroyed()) {
						instance.destroy?.();
						return;
					}
					this.followLockState((locked) => {
						if (instance?.readOnly && instance.readOnly.isEnabled !== locked) instance.readOnly.toggle(locked);
					});
					this.followFieldAria(() => this.$refs.root);
					emit(this.input, "rendered", { editor }, { later: true });
				});
			},
			async destroy() {
				_loadable.destroy.call(this);
				this.stopFollowingField();
				const instance = editor;
				editor = null;
				await instance?.destroy();
			}
		};
	}
	// resources/js/components/fetchable.js
	var fetchable_exports = /* @__PURE__ */ __exportAll({ fetchable: () => fetchable });
	function fetchable({ url = null, data = null, auto = null, options = {} } = {}) {
		const _loadable = loadable();
		return {
			..._loadable,
			url: null,
			response: null,
			data: null,
			options: null,
			_controller: null,
			init() {
				this.clear();
				this.url = url;
				this.data = data;
				this.options = {
					method: "get",
					headers: { Accept: "application/json" },
					responseType: "json",
					...options
				};
				if (this.url && auto !== false) this.$nextTick(() => this.fetch());
				if (!this.url && this.data) this.complete();
			},
			async fetch(url = null, options = {}, silent = false) {
				const _url = url || this.url;
				const _options = {
					...this.options ?? {},
					...options,
					headers: {
						...this.options?.headers ?? {},
						...options.headers ?? {}
					}
				};
				this.url = _url;
				this.options = _options;
				if (!_url) return;
				this._controller?.abort();
				const controller = new AbortController();
				this._controller = controller;
				return this.load(async () => {
					const method = String(_options.method ?? "get").toUpperCase();
					const headers = [
						"GET",
						"HEAD",
						"OPTIONS"
					].includes(method) ? _options.headers : {
						...csrfHeaders(_url),
						..._options.headers
					};
					this.response = await window.fetch(_url, {
						..._options,
						headers,
						signal: controller.signal
					});
					if (!this.response.ok) throw new Error(this.response.statusText || `HTTP ${this.response.status}`);
					this.data = _options.responseType ? await this.response[_options.responseType]() : this.response;
				}, silent);
			},
			reload() {
				return this.fetch();
			},
			update(url = null, options = {}) {
				return this.fetch(url, options, true);
			},
			destroy() {
				_loadable.destroy.call(this);
				this._controller?.abort();
				this._controller = null;
			}
		};
	}
	// resources/js/components/file-preview.js
	var file_preview_exports = /* @__PURE__ */ __exportAll({ filePreview: () => filePreview });
	function filePreview({ url = null, text = false, maxBytes = 102400 } = {}) {
		return {
			text: null,
			truncated: false,
			failed: false,
			_abort: null,
			_observer: null,
			init() {
				if (!text) return;
				this._observer = new IntersectionObserver(([entry]) => {
					if (!entry.isIntersecting) return;
					this._observer.disconnect();
					this.load();
				}, { rootMargin: "200px" });
				this._observer.observe(this.$el);
			},
			async load() {
				this._abort = new AbortController();
				try {
					const response = await fetch(url, { signal: this._abort.signal });
					if (!response.ok) throw new Error(response.statusText);
					const { text, truncated } = await readTextPrefix(response, maxBytes);
					this.text = text;
					this.truncated = truncated;
				} catch {
					if (!this._abort?.signal.aborted) this.failed = true;
				}
			},
			destroy() {
				this._observer?.disconnect();
				this._abort?.abort();
			}
		};
	}
	// resources/js/components/form-actions.js
	var form_actions_exports = /* @__PURE__ */ __exportAll({ formActions: () => formActions });
	function formActions() {
		return {
			stuck: false,
			_intersectionObserver: null,
			_focusRoot: null,
			_onFocusIn: null,
			init() {
				this._intersectionObserver = new IntersectionObserver(([entry]) => this.setStuck(entry), { threshold: [1] });
				this._intersectionObserver.observe(this.$el);
				this._focusRoot = this.$el.closest("form") ?? this.$el.parentElement;
				this._onFocusIn = (event) => this.revealFocused(event.target);
				this._focusRoot?.addEventListener("focusin", this._onFocusIn);
			},
			setStuck({ intersectionRatio, boundingClientRect, rootBounds }) {
				this.stuck = intersectionRatio < 1 && !!rootBounds && boundingClientRect.bottom >= rootBounds.bottom;
				this.$el.toggleAttribute("data-stuck", this.stuck);
			},
			revealFocused(target) {
				if (!this.stuck || !target || this.$el.contains(target)) return;
				if (target.getBoundingClientRect().bottom - this.$el.getBoundingClientRect().top <= 0) return;
				const margin = target.style.scrollMarginBottom;
				target.style.scrollMarginBottom = `${this.$el.offsetHeight + 8}px`;
				target.scrollIntoView({ block: "nearest" });
				target.style.scrollMarginBottom = margin;
			},
			destroy() {
				this._intersectionObserver?.disconnect();
				this._focusRoot?.removeEventListener("focusin", this._onFocusIn);
			}
		};
	}
	// resources/js/components/form.js
	var form_exports = /* @__PURE__ */ __exportAll({ form: () => form });
	function form({ action = null, focusError = null, clearErrorsOnSubmit = null, toast = null, errorMessage = null, successMessage = null } = {}) {
		return {
			_stopCommits: null,
			init() {
				if (hasLivewire() && this.$el.closest("[wire\\:id]")) this.watchLivewireCommits();
				else if (focusError) this.$nextTick(() => this.focusFirstInvalidField());
			},
			watchLivewireCommits() {
				this._stopCommits = onLivewireCommit(({ component, commit, succeed }) => {
					if (component?.el !== this.$el && !component?.el?.contains(this.$el)) return;
					if (!action || !(commit?.calls ?? []).some((call) => call.method === action)) return;
					if (clearErrorsOnSubmit) this.clearErrors();
					succeed(({ snapshot }) => {
						if (!this.$el?.isConnected) return;
						const id = this.$el?.getAttribute("id") ?? component?.el.getAttribute("wire:id") ?? void 0;
						if (Object.keys(snapshot?.memo?.errors ?? {}).length > 0 || Array.from(this.$el.querySelectorAll("[data-invalid], [aria-invalid=\"true\"]")).some((field) => !isClientInvalid(field))) {
							if ((toast === true || toast === "error") && errorMessage) this.$tallkit.toast().error({
								message: errorMessage,
								id,
								duration: 3e3
							});
							if (focusError) this.focusFirstInvalidField();
							return;
						}
						if ((toast === true || toast === "success") && successMessage) {
							this.$tallkit.toast().success({
								message: successMessage,
								id,
								duration: 3e3
							});
							return;
						}
					});
				});
			},
			clearErrors() {
				this.$el.querySelectorAll("[data-invalid], [aria-invalid=\"true\"]").forEach((field) => {
					if (field._tallkitMarks) {
						field._tallkitMarks.server = false;
						return;
					}
					field.removeAttribute("data-invalid");
					field.removeAttribute("aria-invalid");
				});
				this.$el.querySelectorAll(`${dataSelector("error")}, ${dataSelector("error-group")}`).forEach((el) => {
					el.hidden = true;
				});
			},
			focusFirstInvalidField() {
				const focusable = "input:not([type=hidden]):not([disabled]), select:not([disabled]), textarea:not([disabled]), button:not([disabled]), [contenteditable=\"true\"], [tabindex]:not([tabindex=\"-1\"])";
				const field = Array.from(this.$el.querySelectorAll("[data-invalid], [aria-invalid=\"true\"]")).map((marked) => marked.matches(focusable) ? marked : marked.querySelector(focusable) ?? marked.closest(`${dataSelector("field-control")}, ${dataSelector("field")}`)?.querySelector(focusable)).find(Boolean);
				if (!(field instanceof HTMLElement)) return;
				field.scrollIntoView({
					behavior: prefersReducedMotion() ? "auto" : "smooth",
					block: "center"
				});
				field.focus({ preventScroll: true });
			},
			destroy() {
				this._stopCommits?.();
			}
		};
	}
	// resources/js/components/frappe-charts.js
	var frappe_charts_exports = /* @__PURE__ */ __exportAll({ frappeCharts: () => frappeCharts });
	function frappeCharts() {
		const _loadable = loadable();
		let chart = null;
		return {
			..._loadable,
			...dataOptions(),
			...serverOptions(),
			_resizeObserver: null,
			getChart() {
				return chart;
			},
			init() {
				this.load(() => loadRemoteAssets(() => !!window.frappe?.Chart, "https://cdn.jsdelivr.net/npm/frappe-charts@1"));
				this.followServerOptions((next) => {
					if (this.isCompleted() && this.$refs.target) this.render(next);
				});
			},
			render(options = {}) {
				try {
					chart?.destroy?.();
					chart = new window.frappe.Chart(this.$refs.target, mergeOptions(options, this.getDataOptions(this.$refs.target)));
					if (chart.boundDrawFn) {
						chart.resizeObserver?.disconnect();
						window.removeEventListener("resize", chart.boundDrawFn);
						window.removeEventListener("orientationchange", chart.boundDrawFn);
						this._resizeObserver?.disconnect();
						this._resizeObserver = new ResizeObserver(debounce(() => {
							try {
								chart?.draw?.(true);
							} catch {
								requestAnimationFrame(() => {
									try {
										chart?.draw?.(true);
									} catch {}
								});
							}
						}, 100));
						this._resizeObserver.observe(this.$refs.target);
					}
					emit(this.$refs.target, "rendered", { chart }, { later: true });
				} catch (e) {
					this.fail(e);
				}
			},
			destroy() {
				_loadable.destroy.call(this);
				this.stopFollowingServerOptions();
				this._resizeObserver?.disconnect();
				this._resizeObserver = null;
				chart?.destroy?.();
				chart = null;
			}
		};
	}
	// resources/js/components/full-calendar.js
	var full_calendar_exports = /* @__PURE__ */ __exportAll({ fullCalendar: () => fullCalendar });
	function fullCalendar({ locale = null, theme = null, palette = null, options = {} } = {}) {
		const _loadable = loadable();
		let calendar = null;
		let keys = [];
		const calendarLocale = () => locale ? String(locale).replaceAll("_", "-").toLowerCase() : null;
		return {
			..._loadable,
			...dataOptions(),
			...serverOptions(),
			_stopColorScheme: null,
			_calendarEl: null,
			getCalendar() {
				return calendar;
			},
			init() {
				const syncScheme = (dark) => this.$root.setAttribute("data-color-scheme", dark ? "dark" : "light");
				syncScheme(isDarkMode());
				this._stopColorScheme = onColorSchemeChange(syncScheme);
				this.followServerOptions((next) => {
					options = next;
					if (calendar) this.render();
				});
				const baseUrl = "https://cdn.jsdelivr.net/npm/fullcalendar@7";
				this.load(async () => {
					await loadRemoteAssets(() => !!window.FullCalendar, [`${baseUrl}/all/global.min.js`, `${baseUrl}/themes/${theme ?? "monarch"}/global.js`], [
						`${baseUrl}/skeleton.css`,
						`${baseUrl}/themes/${theme ?? "monarch"}/theme.css`,
						`${baseUrl}/themes/${theme ?? "monarch"}/palettes/${palette ?? "blue"}.css`
					]);
					const code = calendarLocale();
					if (code && code !== "en" && code !== "en-us") {
						const file = (name) => loadScript(`${baseUrl}/locales/${name}/global.min.js`);
						await file(code).catch(() => code.includes("-") ? file(code.split("-")[0]) : null).catch(() => null);
					}
				});
			},
			render() {
				try {
					this._calendarEl ??= this.$el;
					const config = mergeOptions({
						locale: calendarLocale() || void 0,
						...options
					}, this.getDataOptions(this._calendarEl));
					if (calendar && keys.every((key) => key in config)) calendar.resetOptions(config, Object.keys(config));
					else {
						const current = calendar ? {
							initialDate: calendar.getDate(),
							initialView: calendar.view.type
						} : {};
						calendar?.destroy();
						calendar = new window.FullCalendar.Calendar(this._calendarEl, {
							...config,
							...current
						});
						calendar.render();
					}
					keys = Object.keys(config);
					emit(this._calendarEl, "rendered", { fullCalendar: calendar }, { later: true });
				} catch (e) {
					this.fail(e);
				}
			},
			destroy() {
				_loadable.destroy.call(this);
				this.stopFollowingServerOptions();
				this._stopColorScheme?.();
				calendar?.destroy();
				calendar = null;
				keys = [];
			}
		};
	}
	// resources/js/components/header.js
	var header_exports = /* @__PURE__ */ __exportAll({ header: () => header });
	function header() {
		return { ...stickable() };
	}
	// resources/js/components/highlightjs.js
	var highlightjs_exports = /* @__PURE__ */ __exportAll({ highlightjs: () => highlightjs });
	var CDN$1 = "https://cdn.jsdelivr.net/gh/highlightjs/cdn-release@11/build";
	function highlightjs({ language = null, label = "" } = {}) {
		const _loadable = loadable();
		return {
			..._loadable,
			_stopScrollRegion: null,
			_source: "",
			init() {
				this._source = this.$root.querySelector("code")?.textContent ?? "";
				this._stopScrollRegion = watchScrollRegion(this.$root.querySelector("pre"), label);
				this.load(() => loadRemoteAssets(() => !!window.hljs, `${CDN$1}/highlight.min.js`));
			},
			destroy() {
				_loadable.destroy.call(this);
				this._stopScrollRegion?.();
			},
			render(code = this._source, lang = language) {
				if (!this.isCompleted() || !window.hljs) return escapeHtml(code);
				try {
					return (lang ? window.hljs.highlight(code, { language: lang }) : window.hljs.highlightAuto(code)).value;
				} catch (e) {
					return escapeHtml(code);
				}
			}
		};
	}
	// resources/js/components/image-fallback.js
	var image_fallback_exports = /* @__PURE__ */ __exportAll({ imageFallback: () => imageFallback });
	function imageFallback({ fallback = null } = {}) {
		return {
			failed: false,
			_stopMorphHook: null,
			init() {
				const image = this.$refs.image;
				if (!image) return;
				image.addEventListener("error", () => this.fail());
				image.addEventListener("load", () => this.failed = false);
				if (image.complete && image.getAttribute("src")) image.decode().catch(() => this.fail());
			},
			fail() {
				const image = this.$refs.image;
				if (fallback && image.getAttribute("src") !== fallback) {
					const broken = image.getAttribute("src");
					image.removeAttribute("srcset");
					image.removeAttribute("sizes");
					image.setAttribute("src", fallback);
					this._stopMorphHook ??= onElementMorph(image, ({ toEl }) => {
						if (toEl.getAttribute?.("src") !== broken) return;
						toEl.removeAttribute("srcset");
						toEl.removeAttribute("sizes");
						toEl.setAttribute("src", fallback);
					});
					return;
				}
				this.failed = true;
			},
			destroy() {
				this._stopMorphHook?.();
			}
		};
	}
	// resources/js/components/input-stepper.js
	var input_stepper_exports = /* @__PURE__ */ __exportAll({ inputStepper: () => inputStepper });
	var REPEAT_DELAY = 400;
	var REPEAT_INTERVAL = 60;
	var KEYS = {
		ArrowUp: 1,
		ArrowDown: -1,
		PageUp: 10,
		PageDown: -10
	};
	function inputStepper() {
		return {
			input: null,
			sync: null,
			stop: null,
			_stops: null,
			_timer: null,
			destroy() {
				this.stop?.();
				this._stops?.forEach((stop) => stop());
			},
			init() {
				const root = this.$el;
				const input = findFieldInput(root);
				if (!input) return;
				const buttons = {
					[-1]: queryData(root, "input-decrease"),
					[1]: queryData(root, "input-increase")
				};
				this._stops = [];
				const listen = (target, type, handler, options) => this._stops.push(listenWhileConnected(root, target, type, handler, options));
				let pressed = false;
				let held = false;
				this.input = input;
				this.sync = () => {
					const value = toNumber(input.value);
					const locked = input.disabled || input.readOnly;
					buttons[-1].disabled = locked || value !== null && value <= toNumber(input.min, -1e400);
					buttons[1].disabled = locked || value !== null && value >= toNumber(input.max, 1e400);
				};
				this.stop = () => {
					clearTimeout(this._timer);
					this._timer = null;
					if (held) input.dispatchEvent(new Event("change", { bubbles: true }));
					held = false;
				};
				Object.entries(buttons).forEach(([direction, button]) => {
					listen(button, "mousedown", (event) => event.preventDefault());
					listen(button, "pointerdown", (event) => {
						if (event.button !== 0) return;
						pressed = true;
						this.stop();
						const repeat = () => {
							held = this.step(Number(direction), 1, false) || held;
							this._timer = held ? setTimeout(repeat, REPEAT_INTERVAL) : null;
						};
						held = this.step(Number(direction), 1, false);
						this._timer = setTimeout(repeat, REPEAT_DELAY);
					});
					listen(button, "click", () => {
						if (!pressed) this.step(Number(direction));
						pressed = false;
					});
				});
				listen(window, "pointerup", () => this.stop());
				listen(window, "pointercancel", () => this.stop());
				listen(window, "blur", () => this.stop());
				const value = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, "value");
				const sync = this.sync;
				Object.defineProperty(input, "value", {
					configurable: true,
					get() {
						return value.get.call(this);
					},
					set(next) {
						value.set.call(this, next);
						sync();
					}
				});
				["stepUp", "stepDown"].forEach((name) => {
					input[name] = function(...args) {
						HTMLInputElement.prototype[name].apply(this, args);
						sync();
					};
				});
				const number = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, "valueAsNumber");
				Object.defineProperty(input, "valueAsNumber", {
					configurable: true,
					get() {
						return number.get.call(this);
					},
					set(next) {
						number.set.call(this, next);
						sync();
					}
				});
				this._stops.push(() => {
					delete input.value;
					delete input.valueAsNumber;
					delete input.stepUp;
					delete input.stepDown;
				});
				this._stops.push(onFormReset(root, input.form, sync));
				listen(root, "pointerenter", this.sync);
				listen(input, "input", this.sync);
				listen(input, "change", this.sync);
				listen(input, "keydown", (event) => {
					const amount = KEYS[event.key];
					if (!amount || event.altKey || event.ctrlKey || event.metaKey) return;
					event.preventDefault();
					this.step(Math.sign(amount), Math.abs(amount) * (event.shiftKey && Math.abs(amount) === 1 ? 10 : 1));
				});
				const clampOnLeave = (event) => {
					const value = toNumber(input.value);
					if (event.target !== input || value === null || input.readOnly) return;
					const clamped = clamp(value, toNumber(input.min, -1e400), toNumber(input.max, 1e400));
					if (clamped !== value) this.write(clamped, event.type === "blur");
				};
				listen(input.parentElement, "change", clampOnLeave, { capture: true });
				listen(input.parentElement, "blur", clampOnLeave, { capture: true });
				this._stops.push(onLivewireCommit(({ component, succeed }) => {
					if (component?.el?.contains(input)) succeed(() => this.$nextTick(this.sync));
				}));
				this.sync();
			},
			step(direction, times = 1, change = true) {
				const input = this.input;
				if (!input || input.disabled || input.readOnly) return false;
				const next = stepNumber(input.value, {
					step: input.step,
					min: input.min,
					max: input.max,
					direction,
					times
				});
				if (String(next) === input.value) return false;
				this.write(next, change);
				return true;
			},
			write(value, change) {
				this.input.value = String(value);
				this.input.dispatchEvent(new Event("input", { bubbles: true }));
				if (change) this.input.dispatchEvent(new Event("change", { bubbles: true }));
			}
		};
	}
	// resources/js/components/input-viewable.js
	var input_viewable_exports = /* @__PURE__ */ __exportAll({ inputViewable: () => inputViewable });
	function inputViewable() {
		return {
			_stopMorphHook: null,
			viewed: false,
			inputObserver: null,
			originalType: "password",
			init() {
				const input = findFieldInput(this.$el);
				if (!input) return;
				if (input.type) this.originalType = input.type;
				input.setAttribute("type", this.originalType);
				bind(this.$el, { ["@click"]() {
					this.viewed = !this.viewed;
					input.setAttribute("type", this.viewed ? "text" : this.originalType);
					emit(input, "viewed", { viewed: this.viewed }, { bubbles: true });
				} });
				listenWhileConnected(this.$root, input.form, "submit", () => {
					this.viewed = false;
					input.setAttribute("type", this.originalType);
				});
				this.inputObserver = new MutationObserver(() => {
					this.viewed = input.getAttribute("type") !== "password";
				});
				this.inputObserver.observe(input, {
					attributes: true,
					attributeFilter: ["type"]
				});
				this._stopMorphHook = keepAttributesOnMorph(input, ["type"]);
			},
			destroy() {
				this.inputObserver?.disconnect();
				this._stopMorphHook?.();
			}
		};
	}
	// resources/js/components/kanban.js
	var kanban_exports = /* @__PURE__ */ __exportAll({ kanban: () => kanban });
	var isMarker$1 = (node, text) => node?.nodeType === Node.COMMENT_NODE && node.textContent.trim() === text;
	var isBlank$1 = (node) => node?.nodeType === Node.TEXT_NODE && !node.textContent.trim();
	var keyOf$1 = (el) => el?.getAttribute(dataKey("kanban-key")) ?? "";
	function sibling(node, direction) {
		let next = node[direction];
		while (isBlank$1(next)) next = next[direction];
		return next;
	}
	function span$1(card) {
		let [first, last] = [card, card];
		for (;;) {
			const before = sibling(first, "previousSibling");
			const after = sibling(last, "nextSibling");
			if (!isMarker$1(before, "[if BLOCK]><![endif]") || !isMarker$1(after, "[if ENDBLOCK]><![endif]")) break;
			[first, last] = [before, after];
		}
		const nodes = [first];
		while (nodes.at(-1) !== last) nodes.push(nodes.at(-1).nextSibling);
		return nodes;
	}
	function kanban({ group = "kanban", texts = {} } = {}) {
		return {
			group,
			grabbed: null,
			_origin: null,
			_moving: false,
			_morphing: false,
			_board: null,
			_pending: null,
			_refocus: null,
			_stopMorph: null,
			_stopMorphed: null,
			init() {
				this.$root.addEventListener("keydown", (event) => this._onCardKeydown(event));
				this.$root.addEventListener("keyup", (event) => {
					if (event.key === " " && this._cardOf(event.target)) event.preventDefault();
				});
				this.$root.addEventListener("focusout", (event) => {
					if (this._moving || this._morphing || !this.grabbed || this.grabbed.contains(event.relatedTarget)) return;
					this._dropCard();
				});
				this._stopMorph = onLivewireHook("morph", ({ el }) => {
					if (!el?.contains(this.$root)) return;
					const card = this._cardOf(document.activeElement);
					this._morphing = true;
					this._pending = this.grabbed ? {
						list: keyOf$1(this.grabbed.parentElement),
						index: this._cards(this.grabbed.parentElement).indexOf(this.grabbed)
					} : null;
					this._refocus = card ? keyOf$1(card) : null;
				});
				this._stopMorphed = onLivewireMorphed(({ el }) => {
					if (!el?.contains(this.$root)) return;
					this._morphing = false;
					this._afterMorph();
					if (this._refocus === null) return;
					const key = this._refocus;
					this._refocus = null;
					if (document.activeElement && document.activeElement !== document.body) return;
					this._lists().flatMap((list) => this._cards(list)).find((card) => keyOf$1(card) === key)?.focus();
				});
			},
			destroy() {
				this._stopMorph?.();
				this._stopMorphed?.();
			},
			_afterMorph() {
				const card = this.grabbed;
				const pending = this._pending;
				this._pending = null;
				if (!card) return;
				const lists = this._lists();
				const current = lists.flatMap((list) => this._cards(list)).find((other) => keyOf$1(other) === keyOf$1(card));
				const list = lists.find((other) => keyOf$1(other) === pending?.list);
				const origin = lists.find((other) => keyOf$1(other) === keyOf$1(this._origin.list));
				if (current && list && origin && this._boardState() === this._board) {
					this.grabbed = current;
					this._origin.list = origin;
					this._place(current, list, pending.index);
					current.setAttribute(dataKey("kanban-grabbed"), "");
					return;
				}
				this.grabbed = current ?? card;
				this._releaseCard();
				this._say(texts.cancelled, current ?? card);
			},
			_boardState() {
				return JSON.stringify(this._lists().map((list) => [keyOf$1(list), this._cards(list).map(keyOf$1)]));
			},
			moved(card, position, column) {
				emit(this.$root, "moved", {
					card,
					column,
					position
				});
			},
			_lists() {
				return Array.from(this.$root.querySelectorAll(dataSelector("kanban-cards"))).filter((list) => list.closest(dataSelector("kanban")) === this.$root);
			},
			_cards(list) {
				return Array.from(list.querySelectorAll(`:scope > ${dataSelector("kanban-card")}`));
			},
			_cardOf(el) {
				const list = el?.parentElement;
				return el?.hasAttribute?.(dataKey("kanban-key")) && el.hasAttribute(dataKey("kanban-card")) && list?.hasAttribute(dataKey("kanban-cards")) && list.closest(dataSelector("kanban")) === this.$root ? el : null;
			},
			_columnName(list) {
				return (list.closest(dataSelector("kanban-column"))?.querySelector(`:scope > header ${dataSelector("heading")}`))?.textContent.trim() || keyOf$1(list);
			},
			_cardName(card) {
				return card.getAttribute("aria-label") || card.innerText?.trim().replace(/\s+/g, " ") || keyOf$1(card);
			},
			_say(text, card) {
				const list = card.parentElement;
				const cards = this._cards(list);
				announce(format$1(text, {
					name: this._cardName(card),
					column: this._columnName(list),
					position: cards.indexOf(card) + 1,
					total: cards.length
				}));
			},
			_position(card) {
				return Array.from(card.parentElement.children).filter((el) => el.tagName !== "TEMPLATE").indexOf(card);
			},
			_place(card, list, index) {
				const others = this._cards(list).filter((other) => other !== card);
				const nodes = span$1(card);
				const active = document.activeElement;
				let reference = null;
				if (others[index]) reference = span$1(others[index])[0];
				else if (others.length) reference = span$1(others.at(-1)).at(-1).nextSibling;
				else reference = [...list.childNodes].reverse().find((node) => isMarker$1(node, "[if ENDBLOCK]><![endif]")) ?? null;
				this._moving = true;
				try {
					nodes.forEach((node) => list.insertBefore(node, reference));
					if (card.contains(active) && document.activeElement !== active) active.focus();
				} finally {
					this._moving = false;
				}
			},
			_step(card, key) {
				const list = card.parentElement;
				const index = this._cards(list).indexOf(card);
				const forward = isRtl(this.$root) ? "ArrowLeft" : "ArrowRight";
				const backward = forward === "ArrowRight" ? "ArrowLeft" : "ArrowRight";
				const last = this._cards(list).length - 1;
				if (key === "ArrowUp" || key === "ArrowDown" || key === "Home" || key === "End") {
					const to = {
						ArrowUp: index - 1,
						ArrowDown: index + 1,
						Home: 0,
						End: last
					}[key];
					if (to < 0 || to > last || to === index) return false;
					this._place(card, list, to);
					return true;
				}
				const lists = this._lists();
				const target = lists[lists.indexOf(list) + (key === forward ? 1 : key === backward ? -1 : 0)];
				if (!target || target === list) return false;
				this._place(card, target, Math.min(index, this._cards(target).length));
				return true;
			},
			_commitCard(card) {
				this.moved(keyOf$1(card), this._position(card), keyOf$1(card.parentElement));
			},
			_grabCard(card) {
				this.grabbed = card;
				this._origin = {
					list: card.parentElement,
					index: this._cards(card.parentElement).indexOf(card)
				};
				this._board = this._boardState();
				card.setAttribute(dataKey("kanban-grabbed"), "");
				this._say(texts.grabbed, card);
			},
			_dropCard() {
				const card = this.grabbed;
				if (!card) return;
				const { list, index } = this._origin;
				this._releaseCard();
				this._say(texts.dropped, card);
				if (card.parentElement !== list || this._cards(list).indexOf(card) !== index) this._commitCard(card);
			},
			_cancelCard() {
				const card = this.grabbed;
				if (!card) return;
				const { list, index } = this._origin;
				if (list.isConnected) this._place(card, list, index);
				this._releaseCard();
				this._say(texts.cancelled, card);
			},
			_releaseCard() {
				this.grabbed?.removeAttribute(dataKey("kanban-grabbed"));
				this.grabbed = null;
				this._origin = null;
				this._board = null;
			},
			_onCardKeydown(event) {
				const card = this._cardOf(event.target);
				if (!card || event.ctrlKey || event.metaKey) return;
				const moves = [
					"ArrowUp",
					"ArrowDown",
					"ArrowLeft",
					"ArrowRight",
					"Home",
					"End"
				];
				if (moves.includes(event.key) && event.altKey) {
					event.preventDefault();
					if (this.grabbed && this.grabbed !== card) this._dropCard();
					if (this._step(card, event.key)) {
						this._say(texts.moved, card);
						if (this.grabbed !== card) this._commitCard(card);
					}
					return;
				}
				if (moves.includes(event.key) && this.grabbed === card) {
					event.preventDefault();
					if (this._step(card, event.key)) this._say(texts.moved, card);
					return;
				}
				if (event.key === " " || event.key === "Enter" && !card.matches("a, button")) {
					event.preventDefault();
					this.grabbed === card ? this._dropCard() : this._grabCard(card);
					return;
				}
				if (event.key === "Escape" && this.grabbed === card) {
					event.preventDefault();
					event.stopPropagation();
					this._cancelCard();
				}
			}
		};
	}
	// resources/js/components/label.js
	var label_exports = /* @__PURE__ */ __exportAll({ label: () => label });
	function label() {
		return { init() {
			bind(this.$el, { ["@click"]() {
				const target = this.$el.tagName.toLowerCase() === "label" && this.$el.hasAttribute("for") ? document.getElementById(this.$el.getAttribute("for")) : null;
				if (target && (isRendered(target) && target.type !== "hidden" || hasLabelFocus(target))) return;
				if (focusLabelledTarget(this.$el)) return;
				let control = findInField(this.$el.parentElement, "control");
				if (control && !control.matches("input, select, textarea, [contenteditable=\"\"], [contenteditable=\"true\"], [role=\"textbox\"]")) control = control.querySelector("input, select, textarea, [contenteditable=\"\"], [contenteditable=\"true\"], [role=\"textbox\"]");
				if (!control) return;
				const tag = control.tagName.toLowerCase();
				const type = control.getAttribute("type")?.toLowerCase();
				const isEditable = control.hasAttribute("contenteditable") || control.getAttribute("role") === "textbox";
				const isReadOnly = control.hasAttribute("readonly") || control.getAttribute("aria-readonly") === "true";
				const isDisabled = control.disabled;
				if (type === "checkbox") {
					if (!isDisabled && !isReadOnly) setFieldChecked(control, !control.checked);
					return;
				}
				if (type === "radio") {
					if (!isDisabled && !isReadOnly && !control.checked) setFieldChecked(control, true);
					return;
				}
				if ((isEditable || [
					"input",
					"select",
					"textarea"
				].includes(tag)) && typeof control.focus === "function" && !isDisabled) control.focus();
			} });
		} };
	}
	// resources/js/mixins/menu-item.js
	function menuItem(checked, type) {
		return {
			checked,
			isControlled() {
				return this.menuGroup === true;
			},
			isArray() {
				return type === "checkbox" && Array.isArray(this.value);
			},
			isChecked() {
				if (!this.isControlled()) return this.checked;
				if (this.isArray()) return this.value.some((v) => v == this.$root.value);
				return this.value == this.$root.value;
			},
			init() {
				bind(this.$el, {
					["@click"]: () => this.toggle(),
					[":data-checked"]: () => this.isChecked(),
					[":aria-checked"]: () => this.isChecked() ? "true" : "false"
				});
			},
			toggle() {
				if (!this.isControlled()) {
					this.checked = type === "radio" || !this.checked;
					return;
				}
				if (this.isArray()) {
					this.value = this.isChecked() ? this.value.filter((v) => v != this.$root.value) : [...this.value, this.$root.value];
					return;
				}
				if (type === "radio") {
					this.value = this.$root.value;
					return;
				}
				this.value = this.isChecked() ? null : this.$root.value;
			}
		};
	}
	// resources/js/components/menu-checkbox.js
	var menu_checkbox_exports = /* @__PURE__ */ __exportAll({ menuCheckbox: () => menuCheckbox });
	function menuCheckbox(checked) {
		return menuItem(checked, "checkbox");
	}
	// resources/js/components/menu-radio.js
	var menu_radio_exports = /* @__PURE__ */ __exportAll({ menuRadio: () => menuRadio });
	function menuRadio(checked) {
		return menuItem(checked, "radio");
	}
	// resources/js/components/menu.js
	var menu_exports = /* @__PURE__ */ __exportAll({ menu: () => menu });
	function menu() {
		return {
			observer: null,
			_current: null,
			typed: "",
			typedTimeout: null,
			init() {
				const menu = this.$el;
				const owned = !!this.popoverElement && this.popoverElement === menu.closest("[popover]");
				const itemOf = (event) => {
					const item = event.target instanceof Element ? event.target.closest(dataSelector("menu-item")) : null;
					return item && item.closest(dataSelector("menu")) === menu && !item.disabled ? item : null;
				};
				const activate = (item) => {
					this.menuItems().forEach((other) => {
						if (other !== item) other.removeAttribute("data-active");
					});
					item.setAttribute("data-active", "");
				};
				bind(menu, {
					["@mouseover"](event) {
						const item = itemOf(event);
						if (item) activate(item);
					},
					["@mouseout"](event) {
						const item = itemOf(event);
						if (!item || item.contains(event.relatedTarget)) return;
						item.removeAttribute("data-active");
						const focused = this.menuItems().find((other) => other === document.activeElement);
						if (focused) activate(focused);
					},
					["@focusin"](event) {
						const item = itemOf(event);
						if (!item) return;
						activate(item);
						this.syncTabindex(item);
					},
					["@focusout"](event) {
						const item = event.target instanceof Element ? event.target.closest(dataSelector("menu-item")) : null;
						if (item && item.closest(dataSelector("menu")) === menu) item.removeAttribute("data-active");
						const to = event.relatedTarget;
						if (owned && to instanceof Element && !menu.contains(to) && this.isOpened()) this.close();
					},
					["@keydown.arrow-down"](event) {
						if (event.target.closest(dataSelector("menu")) !== menu) return;
						event.preventDefault();
						this.focusItem(this.menuItems(), 1);
					},
					["@keydown.arrow-up"](event) {
						if (event.target.closest(dataSelector("menu")) !== menu) return;
						event.preventDefault();
						this.focusItem(this.menuItems(), -1);
					},
					["@keydown.home"](event) {
						if (event.target.closest(dataSelector("menu")) !== menu || isTypingIn(event.target)) return;
						event.preventDefault();
						this.focusItem(this.menuItems(), "first");
					},
					["@keydown.end"](event) {
						if (event.target.closest(dataSelector("menu")) !== menu || isTypingIn(event.target)) return;
						event.preventDefault();
						this.focusItem(this.menuItems(), "last");
					},
					["@keydown"](event) {
						if (event.key.length !== 1 || event.ctrlKey || event.metaKey || event.altKey || event.key === " ") return;
						if (isTypingIn(event.target)) return;
						if (event.target.closest(dataSelector("menu")) !== menu) return;
						this.typeAhead(event.key);
					}
				});
				if (!owned) menu.closest("[popover]")?.removeAttribute("popover");
				this.syncTabindex();
				this.observer = new MutationObserver(() => this.syncTabindex());
				this.observer.observe(menu, {
					childList: true,
					subtree: true,
					attributes: true,
					attributeFilter: ["tabindex"]
				});
			},
			destroy() {
				this.observer?.disconnect();
				clearTimeout(this.typedTimeout);
			},
			syncTabindex(active = null) {
				const items = this.menuItems();
				const usable = (item) => item && items.includes(item) && !item.disabled;
				const current = active ?? (usable(this._current) ? this._current : null) ?? items.find((item) => item.getAttribute("tabindex") === "0" && !item.disabled) ?? items.find((item) => !item.disabled);
				this._current = current;
				items.forEach((item) => {
					const value = item === current ? "0" : "-1";
					if (item.getAttribute("tabindex") !== value) item.setAttribute("tabindex", value);
				});
			},
			typeAhead(key) {
				clearTimeout(this.typedTimeout);
				this.typed += key.toLowerCase();
				this.typedTimeout = setTimeout(() => {
					this.typed = "";
				}, 500);
				const enabled = this.menuItems().filter((item) => !item.disabled);
				const start = enabled.indexOf(document.activeElement);
				const from = this.typed.length === 1 ? start + 1 : Math.max(start, 0);
				[...enabled.slice(from), ...enabled.slice(0, from)].find((item) => item.textContent.trim().toLowerCase().startsWith(this.typed))?.focus();
			},
			menuItems() {
				return queryAllData(this.$root, "menu-item").filter((item) => item.closest(dataSelector("menu")) === this.$root);
			},
			focusItem(items, direction) {
				const enabled = items.filter((item) => !item.disabled);
				if (!enabled.length) return;
				const currentIndex = enabled.indexOf(document.activeElement);
				let index;
				if (direction === "first") index = 0;
				else if (direction === "last") index = enabled.length - 1;
				else if (currentIndex === -1) index = direction === 1 ? 0 : enabled.length - 1;
				else index = (currentIndex + direction + enabled.length) % enabled.length;
				enabled[index].focus();
			}
		};
	}
	// resources/js/components/modal-trigger.js
	var modal_trigger_exports = /* @__PURE__ */ __exportAll({ modalTrigger: () => modalTrigger });
	function modalTrigger({ name = null, shortcut = null } = {}) {
		return {
			init() {
				bind(this.$el, { ["@click"]() {
					this.show();
				} });
				if (shortcut) bindShortcut(this.$el, shortcut, () => this.show());
			},
			show() {
				if (this.$root.querySelector("button:disabled, [aria-disabled=\"true\"]")) return false;
				this.$dispatch(eventName("modal-show"), { name });
			}
		};
	}
	// resources/js/components/modal.js
	var modal_exports = /* @__PURE__ */ __exportAll({ modal: () => modal });
	function modal({ name = null, dismissible = null, persist = null, shortcut = null, open = false } = {}) {
		return {
			init() {
				const dialog = this.$el;
				const gutter = dataKey("modal-gutter");
				let opener = null;
				const showModal = () => {
					const root = document.documentElement;
					opener = document.activeElement;
					root.toggleAttribute(gutter, root.scrollHeight > root.clientHeight);
					dialog.showModal();
				};
				bind(dialog, {
					[`@${eventName("modal-show")}.document`](event) {
						if (event.detail.name === name && (!event.detail.scope || event.detail.scope === this.$wire?.id)) showModal();
					},
					[`@${eventName("modal-close")}.document`](event) {
						if (!event.detail.name || event.detail.name === name && (!event.detail.scope || event.detail.scope === this.$wire?.id)) dialog.close();
					}
				});
				const fromInnerModal = (event) => event.target instanceof Element && event.target.closest("dialog") !== dialog;
				let pressedOn = null;
				const handleCloseAttempt = (event, checkTarget = true) => {
					if (checkTarget) {
						const target = event.target;
						const started = pressedOn;
						pressedOn = null;
						if (target !== dialog || started !== dialog) return;
					}
					event.preventDefault();
					if (persist) {
						const persistAnimation = typeof persist === "string" ? persist : "tallkit-tilt-shaking";
						dialog.classList.remove(persistAnimation);
						if (!dialog.contains(document.activeElement)) dialog.focus();
						this.$nextTick(() => dialog.classList.add(persistAnimation));
						return;
					}
					if (dismissible === false) return;
					dialog.close();
				};
				bind(dialog, {
					["@toggle"](event) {
						if (event.newState === "open") {
							const autofocus = Array.from(dialog.querySelectorAll("[autofocus]")).find((el) => el.closest("dialog") === dialog);
							const title = dialog.getAttribute("aria-labelledby") ? document.getElementById(dialog.getAttribute("aria-labelledby")) : null;
							const start = autofocus ?? (title && dialog.contains(title) ? title : dialog);
							if (!autofocus && !start.hasAttribute("tabindex")) {
								start.setAttribute("tabindex", "-1");
								start.style.outline = "none";
							}
							start.focus();
							emit(dialog, "opened", { name });
						}
						if (event.newState === "closed") {
							if (!document.querySelector("dialog[open]:modal")) document.documentElement.removeAttribute(gutter);
							emit(dialog, "closed", { name });
						}
					},
					["@close"]() {
						if (opener && !isRendered(opener) && (!document.activeElement || document.activeElement === document.body || dialog.contains(document.activeElement))) for (let owner = opener.closest(dataSelector("dropdown")); owner; owner = owner.parentElement?.closest(dataSelector("dropdown"))) {
							const trigger = window.Alpine.$data(owner).ariaTrigger;
							if (trigger && isRendered(trigger)) {
								trigger.focus();
								break;
							}
						}
						opener = null;
					},
					["@pointerdown"](event) {
						pressedOn = event.target;
					},
					["@click"](event) {
						if (fromInnerModal(event)) return;
						if (event.target.closest(`${dataSelector("modal-close")},${dataSelector("modal-auto-close")}`)) {
							dialog.close();
							return;
						}
						handleCloseAttempt(event);
					},
					["@keydown.escape"](event) {
						if (event.defaultPrevented) return;
						event.preventDefault();
						if (fromInnerModal(event) || isEscapeHandled(event, dialog)) return;
						if ((persist || dismissible === false) && isEscapeHandled(event)) return;
						handleCloseAttempt(event, false);
					},
					["@cancel"](event) {
						if (event.target !== dialog) return;
						handleCloseAttempt(event, false);
					}
				});
				if (shortcut) bindShortcut(dialog, shortcut, () => this.$dispatch(eventName("modal-show"), { name }));
				if (open) this.$nextTick(() => dialog.isConnected && !dialog.open && showModal());
			},
			show() {
				this.$dispatch(eventName("modal-show"), { name });
			},
			close() {
				this.$dispatch(eventName("modal-close"), { name });
			}
		};
	}
	// resources/js/components/money.js
	var money_exports = /* @__PURE__ */ __exportAll({ money: () => money });
	function money({ delimiter = ",", thousands = ".", precision = 2, as = "decimal", model = null, modifiers = "" } = {}) {
		const { toValue, fromValue } = moneyCodec({
			delimiter,
			thousands,
			precision,
			as
		});
		const same = (a, b) => a === null || a === "" || a === void 0 ? b === null || b === "" || b === void 0 : Number(a) === Number(b);
		return { init() {
			const input = this.$el;
			input.addEventListener("blur", () => {
				const value = toValue(input.value);
				const padded = value === null ? input.value : fromValue(value);
				if (padded === input.value) return;
				input.value = padded;
				input.dispatchEvent(new Event("input", { bubbles: true }));
			});
			listenWhileConnected(this.$root, input.form, "formdata", (event) => {
				if (input.name && !input.disabled) event.formData.set(input.name, toValue(input.value) ?? "");
			});
			if (!model || !this.$wire) return;
			input.value = fromValue(this.$wire.get(model));
			this.$wire.$watch(model, (value) => {
				if (!same(toValue(input.value), value)) input.value = fromValue(value);
			});
			const { live, lazy, syncOn, commitOn, debounce: wait } = modelModifiers(modifiers);
			input.addEventListener(syncOn, () => {
				const value = toValue(input.value);
				if (!same(value, this.$wire.get(model))) this.$wire.set(model, value, false);
			});
			if (live || lazy) {
				const commit = () => this.$wire.$commit();
				input.addEventListener(commitOn ?? syncOn, commitOn ? commit : debounce(commit, wait));
			}
		} };
	}
	// resources/js/components/nav-indicator.js
	var nav_indicator_exports = /* @__PURE__ */ __exportAll({ navIndicator: () => navIndicator });
	function navIndicator({ mode = null } = {}) {
		return {
			_visibilityTimeout: null,
			_frame: null,
			_nav: null,
			_onMove: null,
			_stopNavigated: null,
			_resizeObserver: null,
			_mutationObserver: null,
			_link: null,
			init() {
				this.unnestPersist();
				this._onMove = this.move.bind(this);
				this._stopNavigated = onLivewireNavigated(() => {
					this.observe();
					this.move();
				});
				window.addEventListener("resize", this._onMove);
				this.observe();
				this.$nextTick(() => this.move());
			},
			unnestPersist() {
				const wrapper = this.$el.parentElement;
				if (wrapper?.hasAttribute("x-persist") && wrapper.parentElement?.closest("[x-persist]")) wrapper.removeAttribute("x-persist");
			},
			observe() {
				const nav = this.findNav(this.$el);
				if (nav === this._nav) return;
				this.unobserve();
				this._nav = nav;
				if (!nav) return;
				this._resizeObserver = new ResizeObserver(this._onMove);
				this._resizeObserver.observe(nav);
				nav.querySelectorAll("a").forEach((link) => this._resizeObserver.observe(link));
				this._mutationObserver = new MutationObserver(this._onMove);
				this._mutationObserver.observe(nav, {
					subtree: true,
					childList: true,
					attributeFilter: ["data-current"]
				});
				nav.addEventListener("scroll", this._onMove, { passive: true });
			},
			unobserve() {
				this._resizeObserver?.disconnect();
				this._mutationObserver?.disconnect();
				this._nav?.removeEventListener("scroll", this._onMove);
			},
			destroy() {
				this._stopNavigated?.();
				window.removeEventListener("resize", this._onMove);
				this.unobserve();
				cancelAnimationFrame(this._frame);
				clearTimeout(this._visibilityTimeout);
			},
			findNav(el) {
				let node = el;
				while (node) {
					const sibling = node.previousElementSibling;
					if (sibling?.matches(dataSelector("nav"))) return sibling;
					node = node.parentElement;
				}
				return null;
			},
			move() {
				if (this._frame) return;
				this._frame = requestAnimationFrame(() => {
					this._frame = null;
					const indicator = this.$el;
					const nav = this._nav;
					const link = nav?.querySelector("a[data-current]");
					if (!link) return;
					const linkRect = link.getBoundingClientRect();
					const sameLink = link === this._link;
					this._link = link;
					indicator.style.transition = sameLink ? "none" : "";
					const navRect = nav.getBoundingClientRect();
					const parent = indicator.offsetParent ?? document.body;
					const parentRect = parent.getBoundingClientRect();
					const x = linkRect.left - parentRect.left - parent.clientLeft + parent.scrollLeft + nav.scrollLeft;
					const y = linkRect.top - parentRect.top - parent.clientTop + parent.scrollTop + nav.scrollTop;
					indicator.style.translate = `${-nav.scrollLeft}px ${-nav.scrollTop}px`;
					if (linkRect.width <= 0 || linkRect.height <= 0 || linkRect.right <= navRect.left || linkRect.left >= navRect.right || linkRect.bottom <= navRect.top || linkRect.top >= navRect.bottom) {
						indicator.style.opacity = "0";
						return;
					}
					indicator.style.opacity = "1";
					if (!indicator.style.transform) {
						indicator.style.visibility = "hidden";
						clearTimeout(this._visibilityTimeout);
						this._visibilityTimeout = setTimeout(() => {
							indicator.style.visibility = "visible";
							this._visibilityTimeout = null;
						}, transitionDuration(indicator));
					}
					if (mode === "line-left" || mode === "line-right") {
						indicator.style.height = `${linkRect.height}px`;
						indicator.style.transform = `translate(${x + (mode === "line-left" ? -10 : linkRect.width + 10)}px, ${y}px)`;
						return;
					}
					if (mode === "line-top" || mode === "line-bottom") {
						indicator.style.width = `${linkRect.width}px`;
						indicator.style.transform = `translate(${x}px, ${y + (mode === "line-top" ? -10 : linkRect.height + 10)}px)`;
						return;
					}
					const style = getComputedStyle(link);
					indicator.style.transform = `translate(${x}px, ${y}px)`;
					indicator.style.width = `${linkRect.width}px`;
					indicator.style.height = `${linkRect.height}px`;
					indicator.style.borderRadius = style.borderRadius;
				});
			}
		};
	}
	// resources/js/components/notification-item.js
	var notification_item_exports = /* @__PURE__ */ __exportAll({ notificationItem: () => notificationItem });
	function notificationItem() {
		return { ...dismissible("collapse") };
	}
	// resources/js/components/notification.js
	var notification_exports = /* @__PURE__ */ __exportAll({ notification: () => notification });
	var NOTIFICATION_EVENT = ".Illuminate\\Notifications\\Events\\BroadcastNotificationCreated";
	var listening$1 = /* @__PURE__ */ new Map();
	var warned = false;
	function notification({ channel = null } = {}) {
		return {
			_onNotification: null,
			_unreadObserver: null,
			init() {
				const root = this.$el;
				bind(root, { ["@click"](e) {
					const button = e.target.closest(dataSelector("notification-mark-all"));
					if (!button) return;
					queryAllData(button.closest("[role=tabpanel]") ?? root, "notification-item").forEach((el) => emit(el, eventName("dismiss")));
				} });
				const unreadKey = dataKey("notification-unread");
				let unread = toNumber(root.getAttribute(unreadKey), 0);
				this._unreadObserver = new MutationObserver(() => {
					const next = toNumber(root.getAttribute(unreadKey), 0);
					if (next > unread) announce(root.getAttribute(dataKey("notification-announce")));
					unread = next;
				});
				this._unreadObserver.observe(root, {
					attributes: true,
					attributeFilter: [unreadKey]
				});
				if (!channel || !this.$wire) return;
				if (!window.Echo) {
					if (!warned) console.warn("[tallkit] <tk:notification echo> needs Laravel Echo on the page (window.Echo).");
					warned = true;
					return;
				}
				this._onNotification = () => this.$wire.$refresh();
				window.Echo.private(channel).notification(this._onNotification);
				listening$1.set(channel, (listening$1.get(channel) ?? 0) + 1);
			},
			destroy() {
				this._unreadObserver?.disconnect();
				if (!this._onNotification || !window.Echo) return;
				const subscription = window.Echo.private(channel);
				subscription.stopListeningForNotification ? subscription.stopListeningForNotification(this._onNotification) : subscription.stopListening(NOTIFICATION_EVENT, this._onNotification);
				this._onNotification = null;
				const left = (listening$1.get(channel) ?? 1) - 1;
				if (left > 0) listening$1.set(channel, left);
				else {
					listening$1.delete(channel);
					window.Echo.leave(channel);
				}
			}
		};
	}
	// resources/js/components/otp.js
	var otp_exports = /* @__PURE__ */ __exportAll({ otp: () => otp });
	function otp(submit, digitLabel = "Digit :n of :total") {
		const _bindableField = bindableField({
			key: "otp-field",
			deserialize(raw) {
				return raw || "";
			}
		});
		return {
			..._bindableField,
			value: "",
			inputs: [],
			_syncing: false,
			_submitted: null,
			_stopLabelFocus: null,
			init() {
				this.inputs = Array.from(this.$root.querySelectorAll("input[data-charset]"));
				_bindableField.init.call(this);
				onFormReset(this.$root, this.field?.form, () => this.syncFromModel());
				this.$nextTick(() => {
					this.syncFromModel();
					this.updateModel(false);
				});
				this.$watch("value", (val) => {
					if (val === this.boxesValue()) return;
					this.syncFromModel(val);
					this.updateModel(false);
				});
				this.inputs.forEach((input, index) => {
					if (!input.hasAttribute("aria-label")) input.setAttribute("aria-label", format$1(digitLabel, {
						n: index + 1,
						total: this.inputs.length
					}));
					bind(input, this.bindings(input, index, this.inputs));
				});
				if (this.inputs.length && !this.inputs.some((input) => input.autocomplete === "one-time-code")) {
					this.inputs[0].autocomplete = "one-time-code";
					this.inputs[0].maxLength = this.inputs.length;
				}
				this._stopLabelFocus = focusOnLabelClick(this.$root, () => this.inputs[0]?.focus());
			},
			destroy() {
				this._stopLabelFocus?.();
			},
			emitOnBox(name, detail, box = this.inputs[0]) {
				emit(box, name, detail);
			},
			bindings(input, index, inputs) {
				return {
					["@focus"]: (e) => this.handleFocus(input, index, inputs, e),
					["@blur"]: () => this.emitOnBox("blurred", {
						input,
						index
					}, input),
					["@paste.prevent"]: (e) => this.handlePaste(e, index, inputs),
					["@input"]: () => this.handleInput(input, index, inputs),
					["@keydown"]: (e) => this.handleKeydown(e, input, index, inputs),
					["@keydown.arrow-left.prevent"]: () => inputs[index - 1]?.select(),
					["@keydown.arrow-right.prevent"]: () => inputs[index + 1]?.select(),
					["@keydown.backspace.prevent"]: () => this.handleBackspace(input, index, inputs)
				};
			},
			handleFocus(input, index, inputs, event = null) {
				if (input.value || inputs.includes(event?.relatedTarget)) {
					input.select();
					this.emitOnBox("focused", {
						input,
						index
					}, input);
					return;
				}
				const firstEmpty = inputs.find((i) => !i.value);
				firstEmpty?.select();
				this.emitOnBox("focused", {
					input: firstEmpty || input,
					index: inputs.indexOf(firstEmpty || input)
				}, firstEmpty || input);
			},
			handlePaste(e, index, inputs) {
				const pasted = e.clipboardData?.getData("text") ?? "";
				this._syncing = true;
				try {
					spreadValue(pasted, filterValue(pasted, inputs[0]?.dataset.charset).length >= inputs.length ? 0 : index, inputs);
				} finally {
					this._syncing = false;
				}
				this.updateModel();
				this.emitOnBox("pasted", {
					pasted,
					index
				});
			},
			handleInput(input, index, inputs) {
				if (this._syncing) return;
				const charset = input.dataset.charset;
				const filtered = filterValue(input.value, charset);
				if (filtered.length > 1) spreadValue(filtered, index, inputs);
				else {
					input.value = filtered;
					if (filtered) inputs[index + 1]?.focus();
				}
				this.updateModel();
			},
			handleKeydown(e, input, _index, _inputs) {
				if (e.ctrlKey || e.metaKey || e.altKey) return;
				const charset = input.dataset.charset;
				if (!isValidKey(e.key, charset)) e.preventDefault();
			},
			handleBackspace(input, index, inputs) {
				if (input.value) {
					this._syncing = true;
					setFieldValue(input, "");
					this._syncing = false;
					this.updateModel();
				} else inputs[index - 1]?.select();
			},
			syncFromModel(val) {
				val ??= this.value;
				const chars = String(val ?? "").padEnd(this.inputs.length).split("");
				this._syncing = true;
				try {
					this.inputs.forEach((input, i) => {
						const charset = input.dataset.charset;
						setFieldValue(input, filterValue(chars[i] ?? "", charset));
					});
				} finally {
					this._syncing = false;
				}
			},
			boxesValue() {
				return this.inputs.map((i) => i.value || "").join("");
			},
			updateModel(byUser = true) {
				const values = this.inputs.map((i) => i.value || "");
				this.value = values.join("");
				const filled = values.filter(Boolean).length;
				if (!byUser) {
					if (filled < this.inputs.length) this._submitted = null;
					return;
				}
				this.emitOnBox("changed", { value: this.value });
				if (filled === this.inputs.length) {
					this.emitOnBox("completed", { value: this.value });
					if (this.value !== this._submitted) {
						this._submitted = this.value;
						if (submit === "auto") {
							if (this.field && this.field.value !== this.value) setFieldValue(this.field, this.value);
							this.$root.closest("form")?.requestSubmit();
						} else if (submit && hasLivewire()) window.Livewire.dispatch(submit, this.value);
					}
				} else {
					this._submitted = null;
					this.emitOnBox("incomplete", { value: this.value });
				}
				if (filled === 0) this.emitOnBox("cleared", {});
			}
		};
	}
	function filterValue(value, charset = "numeric") {
		return (value.toUpperCase().match({
			numeric: /[0-9]/g,
			alpha: /[A-Z]/g,
			alphanumeric: /[A-Z0-9]/g
		}[charset]) || []).join("");
	}
	function isValidKey(key, charset) {
		if ([
			"Backspace",
			"Delete",
			"Tab",
			"ArrowLeft",
			"ArrowRight",
			"Home",
			"End",
			"Enter",
			"Escape"
		].includes(key)) return true;
		return filterValue(key, charset).length > 0;
	}
	function spreadValue(value, start, inputs) {
		const chars = value.split("");
		let box = start;
		for (const char of chars) {
			const input = inputs[box];
			if (!input) break;
			const filtered = filterValue(char, input.dataset.charset);
			if (!filtered) continue;
			setFieldValue(input, filtered);
			box++;
		}
		inputs[Math.min(box, inputs.length - 1)]?.focus();
	}
	// resources/js/components/phone.js
	var phone_exports = /* @__PURE__ */ __exportAll({ phone: () => phone });
	var KEEPS_ZERO = [
		"it",
		"sm",
		"va"
	];
	function phone({ dials = {}, mains = {}, country = "us", value = null, model = null, modifiers = "" } = {}) {
		return {
			dials,
			mains,
			country,
			local: "",
			value,
			init() {
				const input = this.$root.querySelector("input[type=tel]");
				if (model && this.$wire) this.value = this.$wire.get(model) ?? null;
				this.read(this.value);
				const initial = {
					country: this.country,
					local: this.local
				};
				this.$watch("value", (next) => {
					if (next !== this.compose()) this.read(next);
				});
				this.$watch("country", () => this.value = this.compose());
				this.$watch("local", (next) => {
					const text = String(next ?? "").trim();
					if (text.startsWith("+") && this.match(text.replace(/\D/g, ""))) return this.read(text);
					this.value = this.compose();
				});
				listenWhileConnected(this.$root, input?.form, "formdata", (event) => {
					if (input.name && !input.matches(":disabled")) event.formData.set(input.name, this.value ?? "");
				});
				onFormReset(this.$root, input?.form, () => {
					this.country = initial.country;
					this.local = initial.local;
				});
				if (model && this.$wire) this.bindWire(model);
			},
			bindWire(model) {
				const root = this.$root;
				const { live, lazy, syncOn, commitOn, debounce: wait } = modelModifiers(modifiers);
				this.$wire.$watch(model, (next) => {
					if ((next ?? null) !== (this.value ?? null)) this.value = next ?? null;
				});
				const on = (type, handler) => type === "blur" ? root.addEventListener("focusout", (event) => root.contains(event.relatedTarget) || handler()) : root.addEventListener(type, handler);
				const sync = () => this.$nextTick(() => {
					if ((this.value ?? null) !== (this.$wire.get(model) ?? null)) this.$wire.set(model, this.value ?? null, false);
				});
				on(syncOn, sync);
				if (live || lazy) {
					const commit = () => this.$nextTick(() => this.$wire.$commit());
					on(commitOn ?? syncOn, commitOn ? commit : debounce(commit, wait));
				}
			},
			label() {
				const code = this.country ?? "";
				return `${code.length === 2 ? String.fromCodePoint(...[...code.toUpperCase()].map((c) => 127462 + c.charCodeAt(0) - 65)) : ""} +${this.dials[code] ?? ""}`;
			},
			compose() {
				const digits = String(this.local ?? "").replace(/\D/g, "");
				if (!digits || !this.dials[this.country]) return null;
				return `+${this.dials[this.country]}${KEEPS_ZERO.includes(this.country) ? digits : digits.replace(/^0+/, "")}`;
			},
			match(digits) {
				if (this.dials[this.country] && digits.startsWith(this.dials[this.country])) return this.country;
				const found = Object.keys(this.dials).filter((code) => digits.startsWith(this.dials[code]));
				if (!found.length) return null;
				const longest = Math.max(...found.map((code) => this.dials[code].length));
				const best = found.filter((code) => this.dials[code].length === longest);
				const main = this.mains[this.dials[best[0]]];
				return best.includes(main) ? main : best[0];
			},
			read(full) {
				const text = String(full ?? "").trim();
				if (!text) {
					this.local = "";
					return;
				}
				const digits = text.replace(/\D/g, "");
				if (!text.startsWith("+")) {
					this.local = digits;
					return;
				}
				const match = this.match(digits);
				if (match) this.country = match;
				this.local = match ? digits.slice(this.dials[match].length) : digits;
			}
		};
	}
	// resources/js/components/pretty-print-json.js
	var pretty_print_json_exports = /* @__PURE__ */ __exportAll({ prettyPrintJson: () => prettyPrintJson });
	function prettyPrintJson({ options = null } = {}) {
		const _loadable = loadable();
		return {
			..._loadable,
			_source: "",
			_stopColorScheme: null,
			init() {
				this._source = this.$root.querySelector("pre")?.textContent ?? "";
				const syncScheme = () => this.$root.classList.toggle("dark-mode", isDarkAt(this.$root));
				syncScheme();
				this._stopColorScheme = onColorSchemeChange(syncScheme);
				this.load(() => loadRemoteAssets(() => !!window.prettyPrintJson, "https://cdn.jsdelivr.net/npm/pretty-print-json@3/dist/pretty-print-json.min.js", "https://cdn.jsdelivr.net/npm/pretty-print-json@3/dist/css/pretty-print-json.min.css"));
			},
			destroy() {
				_loadable.destroy.call(this);
				this._stopColorScheme?.();
			},
			render(data = this._source, renderOptions = options) {
				const text = () => escapeHtml(typeof data === "string" ? data : JSON.stringify(data, null, 2));
				if (!this.isCompleted() || !window.prettyPrintJson) return text();
				try {
					return window.prettyPrintJson.toHtml(typeof data === "string" ? JSON.parse(data) : data, renderOptions || {});
				} catch (e) {
					return text();
				}
			}
		};
	}
	// resources/js/components/progress.js
	var progress_exports = /* @__PURE__ */ __exportAll({ progress: () => progress });
	function progress() {
		return { paint(value) {
			const percent = clamp(toNumber(value, 0), 0, 100);
			const bar = this.$root;
			bar.style.transition = percent < toNumber(bar.dataset.value, 0) ? "none" : "";
			bar.style.width = `${percent}%`;
			bar.dataset.value = percent;
		} };
	}
	// resources/js/components/quill.js
	var quill_exports = /* @__PURE__ */ __exportAll({ quill: () => quill });
	var GROUPS$2 = {
		text: [[
			"bold",
			"italic",
			"underline",
			"strike"
		]],
		heading: [[{ header: [
			1,
			2,
			3,
			4,
			5,
			6,
			false
		] }]],
		color: [[{ color: [] }, { background: [] }]],
		size: [[{ size: [
			"small",
			false,
			"large",
			"huge"
		] }]],
		script: [[{ script: "sub" }, { script: "super" }]],
		align: [
			[{ align: [] }],
			[{ indent: "-1" }, { indent: "+1" }],
			[{ direction: "rtl" }]
		],
		link: [["link"]],
		list: [[
			{ list: "ordered" },
			{ list: "bullet" },
			{ list: "check" }
		]],
		media: [["image", "video"]],
		quote: [["blockquote"]],
		code: [["code-block"]]
	};
	function resolveToolbar(toolbar) {
		const groups = parseToolbar(toolbar, EDITOR_GROUP_ORDER) ?? EDITOR_GROUP_ORDER;
		if (!groups.length) return false;
		return [...groups.flatMap((group) => GROUPS$2[group] ?? []), ["clean"]];
	}
	function translateStylesheet(texts = {}) {
		if (!Object.keys(texts).length || document.querySelector(`style${dataSelector("quill-i18n")}`)) return;
		const q = (text) => JSON.stringify(String(text ?? ""));
		const picker = (name, value) => value === null ? `.ql-snow .ql-picker.ql-${name} .ql-picker-label::before, .ql-snow .ql-picker.ql-${name} .ql-picker-item::before` : `.ql-snow .ql-picker.ql-${name} .ql-picker-label[data-value="${value}"]::before, .ql-snow .ql-picker.ql-${name} .ql-picker-item[data-value="${value}"]::before`;
		const rules = [
			[picker("header", null), texts.normal],
			...[
				1,
				2,
				3,
				4,
				5,
				6
			].map((level) => [picker("header", level), texts[`heading${level}`]]),
			[picker("size", null), texts.normal],
			[picker("size", "small"), texts.small],
			[picker("size", "large"), texts.large],
			[picker("size", "huge"), texts.huge],
			[".ql-snow .ql-tooltip::before", texts.visit],
			[".ql-snow .ql-tooltip a.ql-action::after", texts.edit],
			[".ql-snow .ql-tooltip a.ql-remove::before", texts.remove],
			[".ql-snow .ql-tooltip.ql-editing a.ql-action::after", texts.save],
			[".ql-snow .ql-tooltip[data-mode=link]::before", texts.enterLink],
			[".ql-snow .ql-tooltip[data-mode=video]::before", texts.enterVideo],
			[".ql-snow .ql-tooltip[data-mode=formula]::before", texts.enterFormula]
		].filter(([, text]) => text);
		const style = document.createElement("style");
		style.setAttribute(dataKey("quill-i18n"), "");
		if (pageNonce()) style.nonce = pageNonce();
		style.textContent = rules.map(([selector, text]) => `${selector} { content: ${q(text)}; }`).join("\n");
		document.head.appendChild(style);
	}
	function quill({ options = {}, scripts = [], styles = [], toolbar = null, upload = null, messages = {}, labelledBy = null, i18n = {} } = {}) {
		const _loadable = loadable();
		let editor = null;
		return {
			..._loadable,
			...dataOptions(),
			...editorField(),
			getEditor() {
				return editor;
			},
			init() {
				this.initField();
				this.load(() => loadRemoteAssets(() => !!window.Quill && !!window.DOMPurify, ["https://cdn.jsdelivr.net/npm/dompurify@3/dist/purify.min.js", "https://cdn.jsdelivr.net/npm/quill@2/dist/quill.js"], "https://cdn.jsdelivr.net/npm/quill@2/dist/quill.snow.css", {
					scripts,
					styles
				}).then(() => this.mount()));
			},
			applyExternalValue(value) {
				this.setHtml(value);
			},
			setHtml(value) {
				editor.setContents(editor.clipboard.convert({ html: window.DOMPurify.sanitize(value ?? "") }), "silent");
			},
			html() {
				return editor.getLength() <= 1 ? "" : editor.root.innerHTML;
			},
			mount() {
				if (this.isDestroyed()) return;
				const { modules = {}, ...rest } = mergeOptions(options, this.getDataOptions(this.input));
				editor = new window.Quill(this.$refs.root, {
					theme: "snow",
					...rest,
					modules: {
						toolbar: resolveToolbar(toolbar),
						uploader: {
							mimetypes: [
								"image/png",
								"image/jpeg",
								"image/gif",
								"image/webp"
							],
							handler: (range, files) => this.uploadImages(range, files)
						},
						...modules,
						keyboard: {
							...modules.keyboard ?? {},
							bindings: {
								tab: {
									key: "Tab",
									handler: () => true
								},
								...modules.keyboard?.bindings ?? {}
							}
						}
					}
				});
				editor.root.setAttribute("role", "textbox");
				editor.root.setAttribute("aria-multiline", "true");
				if (labelledBy) editor.root.setAttribute("aria-labelledby", labelledBy);
				this.followFieldAria(() => editor?.root);
				if (this.input.value) this.setHtml(this.input.value);
				editor.on("text-change", () => {
					this.sync(this.html());
				});
				this.followLockState((locked) => editor?.enable(!locked), () => editor?.getModule("toolbar")?.container);
				const buttons = i18n.buttons ?? {};
				(editor.getModule("toolbar")?.container)?.querySelectorAll("button[class*=\"ql-\"], .ql-picker").forEach((control) => {
					const format = Array.from(control.classList).find((name) => name.startsWith("ql-") && name !== "ql-picker")?.slice(3);
					const label = buttons[control.value ? `${format}:${control.value}` : format] ?? buttons[format];
					if (!label) return;
					const target = control.matches(".ql-picker") ? control.querySelector(".ql-picker-label") : control;
					target?.setAttribute("aria-label", label);
					target?.setAttribute("title", label);
				});
				translateStylesheet(i18n.texts);
				emit(this.input, "rendered", { editor }, { later: true });
			},
			async uploadImages(range, files) {
				let index = range?.index ?? editor.getLength();
				for (const file of files) try {
					const url = await uploadEditorFile(file, {
						type: "image",
						upload,
						messages
					});
					if (!editor) return;
					editor.insertEmbed(index, "image", url, "user");
					editor.setSelection(++index, 0, "silent");
				} catch (e) {
					reportUploadFailed(this.input ?? this.$root, e, {
						file,
						type: "image",
						messages
					});
				}
			},
			destroy() {
				_loadable.destroy.call(this);
				this.stopFollowingField();
				editor?.off("text-change");
				editor = null;
			}
		};
	}
	// resources/js/components/range.js
	var range_exports = /* @__PURE__ */ __exportAll({ range: () => range });
	function range({ message = "" } = {}) {
		return {
			invalid: false,
			message,
			_stopMorphed: null,
			init() {
				this.$root.addEventListener("input", () => this.check());
				this._stopMorphed = onLivewireMorphed(({ component }) => {
					if (component?.el?.contains(this.$root)) this.$nextTick(() => this.check());
				});
				this.check();
			},
			destroy() {
				this._stopMorphed?.();
			},
			check() {
				const [from, to] = this.$root.querySelectorAll("input:is([type=number],[type=date],[type=datetime-local],[type=time],[type=month],[type=week])");
				if (!from || !to) return;
				const isGreater = from.type === "number" ? Number(from.value) > Number(to.value) : from.value > to.value;
				this.invalid = from.value !== "" && to.value !== "" && isGreater;
				to.setCustomValidity(this.invalid ? message : "");
				for (const input of [from, to]) {
					if (this.invalid) {
						input.setAttribute("aria-invalid", "true");
						input.setAttribute("data-invalid", "");
					} else if (input.hasAttribute(dataKey("range-invalid"))) {
						input.removeAttribute("aria-invalid");
						input.removeAttribute("data-invalid");
					}
					input.toggleAttribute(dataKey("range-invalid"), this.invalid);
				}
			}
		};
	}
	// resources/js/components/rating.js
	var rating_exports = /* @__PURE__ */ __exportAll({ rating: () => rating });
	function rating({ clearable = false } = {}) {
		return { init() {
			if (!clearable) return;
			const clear = (input) => {
				input.checked = false;
				if (input._x_model) input._x_model.set(null);
				else input.dispatchEvent(new Event("change", { bubbles: true }));
			};
			let wasChecked = false;
			this.$root.addEventListener("pointerdown", (event) => {
				wasChecked = !!event.target.closest("label")?.querySelector("input:checked");
			});
			this.$root.addEventListener("keydown", (event) => {
				const input = event.target.closest("input[type=radio]");
				wasChecked = false;
				if (!input) return;
				const checked = event.key === " " ? input.checked && input : this.$root.querySelector("input[type=radio]:checked");
				if (event.key !== " " && event.key !== "Delete" && event.key !== "Backspace") return;
				if (!checked) return;
				event.preventDefault();
				clear(checked);
			});
			this.$root.addEventListener("click", (event) => {
				const input = event.target.closest("input[type=radio]");
				if (!input || !wasChecked) return;
				wasChecked = false;
				clear(input);
			});
		} };
	}
	// resources/js/components/scrollable.js
	var scrollable_exports = /* @__PURE__ */ __exportAll({ scrollable: () => scrollable });
	function scrollable({ label = "" } = {}) {
		return {
			_stopScrollRegion: null,
			init() {
				this._stopScrollRegion = watchScrollRegion(this.$el, label);
			},
			destroy() {
				this._stopScrollRegion?.();
			}
		};
	}
	// resources/js/components/sidebar.js
	var sidebar_exports = /* @__PURE__ */ __exportAll({ sidebar: () => sidebar });
	var visibleText = (el) => {
		const copy = el.cloneNode(true);
		copy.querySelectorAll(".sr-only, template").forEach((node) => node.remove());
		return copy.textContent.replace(/\s+/g, " ").trim();
	};
	function sidebar({ name = null, sticky = false, stashable = false, collapsible = false, scrollToCurrent = true, label = null } = {}) {
		const _toggleable = toggleable();
		const _sticky = stickable();
		return {
			..._toggleable,
			..._sticky,
			_stopNavigating: null,
			_returnFocus: null,
			_inerted: null,
			screenLg: false,
			collapsed: false,
			wide: false,
			init() {
				_toggleable.init.call(this);
				if (sticky) _sticky.init.call(this);
				if (scrollToCurrent) this.$nextTick(() => this.scrollToCurrent());
				if (this.$el.parentElement?.closest("[x-persist]")) this._stopNavigating = onLivewireNavigating((event) => {
					const saved = this._saveScroll();
					event.detail?.onSwap?.(() => this._restoreScroll(saved));
				});
				if (collapsible) this._initCollapse();
				if (stashable) {
					this.$el.removeAttribute("data-mobile-cloak");
					this.screenLg = window.innerWidth >= 1024;
					const role = this.$el.getAttribute("role");
					const named = this.$el.hasAttribute("aria-label") || this.$el.hasAttribute("aria-labelledby");
					const drawer = () => !this.screenLg && this.isOpened();
					bind(this.$el, {
						[":data-stashed"]() {
							return !this.screenLg;
						},
						[":role"]() {
							return drawer() ? "dialog" : role;
						},
						[":aria-modal"]() {
							return drawer() ? "true" : null;
						},
						...named ? {} : { [":aria-label"]() {
							return drawer() ? label : null;
						} },
						[":inert"]() {
							return !this.screenLg && !this.isOpened();
						},
						["x-resize.document"]() {
							this.screenLg = window.innerWidth >= 1024;
							this._inertOutside(drawer());
						},
						[`@${eventName("sidebar-close")}.window`](event) {
							if ((event.detail?.name ?? null) === (name ?? null)) this.close();
						},
						["@livewire:navigate.document"]() {
							this.close();
						},
						[`@${eventName("sidebar-toggle")}.window`](event) {
							if ((event.detail?.name ?? null) === (name ?? null)) this.toggle();
						},
						["@keydown.escape.window"](event) {
							if (this.isOpened() && !event.defaultPrevented && !isEscapeHandled(event, this.$el)) this.close();
						},
						["@keydown.tab"](event) {
							if (this.screenLg || !this.isOpened()) return;
							const focusable = Array.from(this.$el.querySelectorAll(FOCUSABLE)).filter(isRendered);
							const [edge, target] = event.shiftKey ? [focusable[0], focusable.at(-1)] : [focusable.at(-1), focusable[0]];
							const active = document.activeElement;
							if (target && (active === edge || edge.type === "radio" && edge.name && active.type === "radio" && active.name === edge.name)) {
								event.preventDefault();
								(target.type === "radio" && target.name && this.$el.querySelector(`input[type=radio][name="${CSS.escape(target.name)}"]:checked`) || target).focus();
							}
						}
					});
					this._dispatchState();
				}
			},
			open() {
				const wasOpened = this.isOpened();
				this.$el.setAttribute("data-show-stashed-sidebar", "");
				_toggleable.open.call(this);
				this._dispatchState();
				this._inertOutside(stashable && !this.screenLg);
				if (!wasOpened) {
					this._focusInside();
					if (scrollToCurrent) this.$nextTick(() => this.scrollToCurrent());
				}
			},
			_initCollapse() {
				const key = storageKey("sidebar-collapsed", name ?? "main");
				this.collapsed = storedText(key) === "1";
				this.wide = window.innerWidth >= 1024;
				bind(this.$el, {
					[":data-collapsed"]() {
						return this.collapsed && this.wide || null;
					},
					["x-resize.document"]() {
						this.wide = window.innerWidth >= 1024;
					},
					[`@${eventName("sidebar-collapse")}.window`](event) {
						if ((event.detail?.name ?? null) !== (name ?? null)) return;
						this.collapsed = !this.collapsed;
						setStoredText(key, this.collapsed ? "1" : "0");
						this._collapseTooltips();
						emit(window, eventName("sidebar-collapsed"), {
							name: name ?? null,
							collapsed: this.collapsed
						});
					}
				});
				this.$nextTick(() => {
					this._collapseTooltips();
					emit(window, eventName("sidebar-collapsed"), {
						name: name ?? null,
						collapsed: this.collapsed
					});
				});
			},
			_collapseTooltips() {
				for (const item of this.$el.querySelectorAll(dataSelector("nav-item"))) {
					const own = item.hasAttribute(dataKey("sidebar-tooltip"));
					if (this.collapsed && !item.hasAttribute(dataKey("tooltip"))) {
						const label = item.getAttribute("aria-label") ?? visibleText(item);
						if (label) {
							item.setAttribute(dataKey("tooltip"), label);
							item.setAttribute(dataKey("tooltip-position"), "end");
							item.setAttribute(dataKey("sidebar-tooltip"), "");
						}
					} else if (!this.collapsed && own) {
						item.removeAttribute(dataKey("tooltip"));
						item.removeAttribute(dataKey("tooltip-position"));
						item.removeAttribute(dataKey("sidebar-tooltip"));
					}
				}
			},
			close() {
				const wasOpened = this.isOpened();
				this.$el.removeAttribute("data-show-stashed-sidebar");
				_toggleable.close.call(this);
				this._dispatchState();
				this._inertOutside(false);
				if (wasOpened) this._focusBack();
			},
			scrollToCurrent() {
				const link = this.$el.querySelector("[data-current], [aria-current=\"page\"]");
				let box = link?.parentElement;
				while (box && box !== this.$el && !this._scrolls(box)) box = box.parentElement;
				if (!link || !box || !this._scrolls(box)) return;
				const area = box.getBoundingClientRect();
				const rect = link.getBoundingClientRect();
				if (rect.top >= area.top && rect.bottom <= area.bottom) return;
				box.scrollTop += rect.top - area.top - (box.clientHeight - rect.height) / 2;
			},
			_scrolls(el) {
				return el.scrollHeight > el.clientHeight && /auto|scroll/.test(getComputedStyle(el).overflowY);
			},
			_saveScroll() {
				return [this.$el, ...this.$el.querySelectorAll("*")].filter((el) => el.scrollTop > 0).map((el) => [el, el.scrollTop]);
			},
			_restoreScroll(saved) {
				saved.forEach(([el, top]) => el.scrollTop = top);
			},
			_focusInside() {
				if (!stashable || this.screenLg) return;
				this._returnFocus = document.activeElement;
				this.$nextTick(() => {
					const first = Array.from(this.$el.querySelectorAll(FOCUSABLE)).find((el) => isRendered(el) && (el.type !== "radio" || el.checked || !el.name));
					if (first) {
						first.focus({ preventScroll: true });
						return;
					}
					if (!this.$el.hasAttribute("tabindex")) this.$el.setAttribute("tabindex", "-1");
					this.$el.focus();
				});
			},
			_focusBack() {
				if (!stashable || this.screenLg) return;
				const active = document.activeElement;
				if (active && active !== document.body && !this.$el.contains(active)) return;
				const target = this._returnFocus?.isConnected && this._returnFocus !== document.body ? this._returnFocus : Array.from(document.querySelectorAll(`${dataSelector("sidebar-toggle", name ?? dataKey("sidebar-toggle"))} button, ${dataSelector("sidebar-toggle", name ?? dataKey("sidebar-toggle"))}`)).find((el) => !this.$el.contains(el) && isRendered(el));
				this._returnFocus = null;
				target?.focus?.();
			},
			_inertOutside(on) {
				if (!on) {
					this._inerted?.forEach((el) => el.inert = false);
					this._inerted = null;
					return;
				}
				if (this._inerted) return;
				this._inerted = [];
				for (let el = this.$el; el.parentElement && el !== document.body; el = el.parentElement) for (const sibling of el.parentElement.children) {
					if (sibling === el || sibling.inert || sibling.matches(`${dataSelector("sidebar-backdrop")}, script, style, template`)) continue;
					sibling.inert = true;
					this._inerted.push(sibling);
				}
			},
			_dispatchState() {
				emit(window, eventName("sidebar-state"), {
					name: name ?? null,
					opened: this.opened
				});
			},
			destroy() {
				if (sticky) _sticky.destroy.call(this);
				this._stopNavigating?.();
				this._inertOutside(false);
			}
		};
	}
	// resources/js/components/slider.js
	var slider_exports = /* @__PURE__ */ __exportAll({ slider: () => slider });
	function slider() {
		return {
			_stopMorphHooks: null,
			input: null,
			value: null,
			init() {
				this.input = queryData(this.$root, "control");
				this.$nextTick(() => this.updateRange());
				if (this.$wire) {
					const prop = wireModel(this.input);
					if (prop) this.$wire.$watch(prop.name, () => this.updateRange());
				}
				this._stopMorphHooks = [
					keepAttributesOnMorph(this.input, [
						"style",
						"data-low",
						"aria-valuetext"
					]),
					keepAttributesInside(this.$root, (el) => el.hasAttribute(dataKey("slider-ticks")) || el.hasAttribute(dataKey("slider-tick")), ["style", "data-positioned"]),
					onLivewireMorphed(({ el }) => {
						if (el?.contains?.(this.$root)) this.$nextTick(() => this.updateRange());
					})
				];
				onFormReset(this.$root, this.input.form, () => this.updateRange());
				bind(this.input, {
					["@input"]: () => this.updateRange(),
					["@keydown"]: (e) => {
						if (this.isReadonly() && [
							"ArrowLeft",
							"ArrowRight",
							"ArrowUp",
							"ArrowDown",
							"Home",
							"End",
							"PageUp",
							"PageDown"
						].includes(e.key)) e.preventDefault();
					},
					["@pointerdown"]: (e) => {
						if (this.isReadonly()) e.preventDefault();
					}
				});
				bind(queryData(this.$root, "slider-ticks"), { ["@click"]: (e) => {
					const ticks = queryAllData(this.$root, "slider-tick");
					const clickX = e.clientX;
					let closestTick = null;
					let minDistance = 1e400;
					ticks.forEach((tick) => {
						const rect = tick.getBoundingClientRect();
						const centerX = rect.left + rect.width / 2;
						const distance = Math.abs(clickX - centerX);
						if (distance < minDistance) {
							minDistance = distance;
							closestTick = tick;
						}
					});
					if (closestTick) {
						const value = toNumber(closestTick.getAttribute("data-value")) ?? toNumber(closestTick.textContent);
						if (value !== null) this.setValue(value);
					}
				} });
			},
			destroy() {
				this._stopMorphHooks?.forEach((off) => off());
			},
			isReadonly() {
				return this.input.getAttribute("aria-readonly") === "true" || this.input.hasAttribute("readonly");
			},
			setValue(value) {
				if (this.input.disabled || this.isReadonly()) return;
				if (String(value) === this.input.value) return;
				setFieldValue(this.input, value);
			},
			updateRange() {
				const min = toNumber(this.input.min, 0);
				const max = toNumber(this.input.max, 100);
				const val = toNumber(this.input.value, min);
				const p = max === min ? 0 : (val - min) * 100 / (max - min);
				this.value = this.input.value;
				if (this.input.id) queryAllData(document, "slider-value", this.input.id).forEach((el) => {
					el.textContent = this.input.value;
				});
				this.input.style.setProperty("--range-percent", `${p}%`);
				this.input.toggleAttribute("data-low", p < 50);
				this.updateTicks(min, max, val);
			},
			updateTicks(min, max, val) {
				const ticks = queryAllData(this.$root, "slider-tick");
				const values = ticks.map((tick) => toNumber(tick.getAttribute("data-value")) ?? toNumber(tick.textContent));
				const byValue = values.every((value) => value !== null);
				ticks.forEach((tick, index) => {
					const percent = byValue ? max === min ? 0 : (values[index] - min) * 100 / (max - min) : ticks.length > 1 ? index * 100 / (ticks.length - 1) : 0;
					tick.style.setProperty("--tallkit-tick-percent", `${clamp(percent, 0, 100)}%`);
				});
				queryData(this.$root, "slider-ticks")?.toggleAttribute("data-positioned", ticks.length > 0);
				const text = ticks[values.indexOf(val)]?.textContent.trim();
				if (text && text !== String(this.input.value)) this.input.setAttribute("aria-valuetext", text);
				else this.input.removeAttribute("aria-valuetext");
			}
		};
	}
	// resources/js/components/sortable-list.js
	var sortable_list_exports = /* @__PURE__ */ __exportAll({ sortableList: () => sortableList });
	var isMarker = (node, text) => node?.nodeType === Node.COMMENT_NODE && node.textContent.trim() === text;
	var keyOf = (row) => row.getAttribute(dataKey("sortable-item"));
	var isBlank = (node) => node.nodeType === Node.TEXT_NODE && !node.textContent.trim();
	function span(nodes, index) {
		let [from, to] = [index, index];
		for (;;) {
			let before = from - 1;
			let after = to + 1;
			while (before >= 0 && isBlank(nodes[before])) before--;
			while (after < nodes.length && isBlank(nodes[after])) after++;
			if (!isMarker(nodes[before], "[if BLOCK]><![endif]") || !isMarker(nodes[after], "[if ENDBLOCK]><![endif]")) return [from, to];
			[from, to] = [before, after];
		}
	}
	function mergeOrder(previous, shown) {
		const visible = new Set(shown);
		const known = new Set(previous);
		const queue = shown.filter((key) => known.has(key));
		const merged = [...new Set(previous)].map((key) => visible.has(key) ? queue.shift() : key);
		shown.forEach((key, index) => {
			if (known.has(key)) return;
			merged.splice(index ? merged.indexOf(shown[index - 1]) + 1 : 0, 0, key);
		});
		return [...new Set(merged)];
	}
	function sortableList({ texts = {}, named = false, old = [] } = {}) {
		const _bindableField = bindableField({
			key: "sortable-field",
			serialize() {
				return (this.value ?? []).join(",");
			},
			deserialize(raw) {
				if (Array.isArray(raw)) return raw.map(String);
				return raw ? String(raw).split(",").filter(Boolean) : [];
			},
			toWire() {
				return [...this.value ?? []];
			}
		});
		return {
			..._bindableField,
			value: [],
			grabbed: null,
			_origin: null,
			_grabOrder: null,
			_moving: false,
			_morphing: false,
			_pending: null,
			_nodes: null,
			_stopMorph: null,
			_stopMorphed: null,
			_refocus: null,
			init() {
				_bindableField.init.call(this);
				if (old.length) this.arrange(old);
				if (named && !this.value.length) this.value = this.order();
				if (this.field?.form) onFormReset(this.$root, this.field.form, () => {
					if (JSON.stringify(this.value) !== JSON.stringify(this.order())) this.arrange(this.value);
				});
				this.$root.addEventListener("keydown", (event) => this.onKeydown(event));
				this.$root.addEventListener("focusout", (event) => {
					if (this._moving || this._morphing || !this.grabbed || this.grabbed.contains(event.relatedTarget)) return;
					this.drop();
				});
				this.$root.addEventListener("pointerdown", () => {
					this._nodes = [...this.$root.childNodes];
				}, true);
				this._stopMorph = onLivewireHook("morph", ({ el }) => {
					if (!el?.contains(this.$root)) return;
					const row = document.activeElement?.closest(dataSelector("sortable-handle"))?.closest(dataSelector("sortable-item"));
					this._morphing = true;
					this._pending = this.grabbed ? this.order() : null;
					this._refocus = row?.parentElement === this.$root ? keyOf(row) : null;
				});
				this._stopMorphed = onLivewireMorphed(({ el }) => {
					if (!el?.contains(this.$root)) return;
					this._morphing = false;
					this.afterMorph();
					if (this._refocus === null) return;
					const key = this._refocus;
					this._refocus = null;
					if (document.activeElement && document.activeElement !== document.body) return;
					const row = this.rows().find((other) => keyOf(other) === key);
					if (row) this.handle(row)?.focus();
				});
			},
			destroy() {
				this._stopMorph?.();
				this._stopMorphed?.();
			},
			afterMorph() {
				const row = this.grabbed;
				const pending = this._pending;
				this._pending = null;
				if (!row) return;
				const current = this.rows().find((other) => keyOf(other) === keyOf(row));
				if (current && JSON.stringify(this.order()) === JSON.stringify(this._grabOrder)) {
					this.grabbed = current;
					this.arrange(pending);
					this.handle(current)?.setAttribute("aria-pressed", "true");
					return;
				}
				this.grabbed = current ?? null;
				this.release();
				this.say(texts.cancelled, current ?? row);
			},
			rows() {
				return Array.from(this.$root.querySelectorAll(`:scope > ${dataSelector("sortable-item")}`));
			},
			order() {
				return this.rows().map((row) => keyOf(row));
			},
			handle(row) {
				return row.querySelector(dataSelector("sortable-handle"));
			},
			label(row) {
				return row.getAttribute(dataKey("sortable-name")) || keyOf(row);
			},
			say(text, row) {
				const rows = this.rows();
				announce(format$1(text, {
					name: this.label(row),
					position: rows.indexOf(row) + 1,
					total: rows.length
				}));
			},
			sorted(key) {
				const nodes = this._nodes;
				const order = this.order();
				this._nodes = null;
				if (nodes) queueMicrotask(() => this.arrange(order, nodes));
				this.commit(this.rows().find((row) => keyOf(row) === String(key)));
			},
			commit(row) {
				if (!row) return;
				const shown = [...new Set(this.order())];
				const item = keyOf(row);
				const order = mergeOrder((this.value ?? []).map(String), shown);
				this.value = order;
				emit(this.$root, "sorted", {
					item,
					position: shown.indexOf(item),
					order
				});
			},
			arrange(order, nodes = [...this.$root.childNodes]) {
				nodes = nodes.filter((node) => node.parentNode === this.$root);
				const slots = nodes.flatMap((node, index) => node.nodeType === Node.ELEMENT_NODE && node.hasAttribute(dataKey("sortable-item")) ? [{
					key: keyOf(node),
					range: span(nodes, index)
				}] : []);
				const ranges = new Map(slots.map(({ key, range }) => [key, range]));
				order = [...new Set(order.map(String).filter((key) => ranges.has(key)))];
				order.push(...slots.map(({ key }) => key).filter((key) => !order.includes(key)));
				const arranged = [];
				let cursor = 0;
				slots.forEach(({ range: [from, to] }, index) => {
					const [start, end] = ranges.get(order[index]);
					arranged.push(...nodes.slice(cursor, from), ...nodes.slice(start, end + 1));
					cursor = to + 1;
				});
				arranged.push(...nodes.slice(cursor));
				const active = this.$root.contains(document.activeElement) ? document.activeElement : null;
				let previous = null;
				this._moving = true;
				try {
					for (const node of arranged) {
						if ((previous ? previous.nextSibling : this.$root.firstChild) !== node) previous ? previous.after(node) : this.$root.prepend(node);
						previous = node;
					}
					if (active && document.activeElement !== active) active.focus();
				} finally {
					this._moving = false;
				}
			},
			move(row, step) {
				const order = this.order();
				const from = order.indexOf(keyOf(row));
				const to = from + step;
				if (to < 0 || to >= order.length) return false;
				[order[from], order[to]] = [order[to], order[from]];
				this.arrange(order);
				return true;
			},
			grab(row) {
				this.grabbed = row;
				this._origin = this.rows().indexOf(row);
				this._grabOrder = this.order();
				this.handle(row)?.setAttribute("aria-pressed", "true");
				this.say(texts.grabbed, row);
			},
			drop() {
				const row = this.grabbed;
				if (!row) return;
				this.release();
				this.say(texts.dropped, row);
				if (this.rows().indexOf(row) !== this._origin) this.commit(row);
			},
			cancel() {
				const row = this.grabbed;
				if (!row) return;
				const order = this.order().filter((key) => key !== keyOf(row));
				order.splice(this._origin, 0, keyOf(row));
				this.arrange(order);
				this.release();
				this.say(texts.cancelled, row);
			},
			release() {
				this.handle(this.grabbed)?.setAttribute("aria-pressed", "false");
				this.grabbed = null;
			},
			onKeydown(event) {
				const row = event.target.closest(dataSelector("sortable-handle"))?.closest(dataSelector("sortable-item"));
				if (!row || row.parentElement !== this.$root) return;
				const step = {
					ArrowUp: -1,
					ArrowDown: 1
				}[event.key];
				if (step && event.altKey) {
					event.preventDefault();
					if (this.grabbed && this.grabbed !== row) this.drop();
					if (this.move(row, step)) {
						this.say(texts.moved, row);
						if (!this.grabbed) this.commit(row);
					}
					return;
				}
				if (step && this.grabbed === row) {
					event.preventDefault();
					if (this.move(row, step)) this.say(texts.moved, row);
					return;
				}
				if (event.key === " " || event.key === "Enter") {
					event.preventDefault();
					this.grabbed === row ? this.drop() : this.grab(row);
					return;
				}
				if (event.key === "Escape" && this.grabbed === row) {
					event.preventDefault();
					event.stopPropagation();
					this.cancel();
				}
			}
		};
	}
	// resources/js/components/submenu.js
	var submenu_exports = /* @__PURE__ */ __exportAll({ submenu: () => submenu });
	function submenu() {
		const _popover = popover({
			mode: "manual",
			position: "end",
			align: "start",
			margin: -4
		});
		return {
			..._popover,
			_i: null,
			inside: false,
			bindPopoverTrigger() {
				_popover.bindPopoverTrigger.call(this);
				const trigger = this.trigger;
				const panel = this.popoverElement;
				const cleanups = [];
				const on = (target, type, handler) => {
					target?.addEventListener(type, handler);
					cleanups.push(() => target?.removeEventListener(type, handler));
				};
				on(panel, "mouseenter", () => {
					this.inside = true;
					this.trigger?.setAttribute("data-active", "");
				});
				on(panel, "mouseleave", () => {
					this.inside = false;
					this.timerToClose();
				});
				on(trigger, "click", (event) => this.open(event.detail === 0));
				on(trigger, "keydown", (event) => {
					if (event.key !== (isRtl(trigger) ? "ArrowLeft" : "ArrowRight")) return;
					event.preventDefault();
					this.open(true);
				});
				on(panel, "keydown", (event) => {
					if (event.key !== (isRtl(trigger) ? "ArrowRight" : "ArrowLeft")) return;
					event.preventDefault();
					event.stopPropagation();
					this.close();
					trigger.focus();
				});
				on(trigger, "mouseenter", () => {
					if (trigger.disabled) return;
					clearTimeout(this._i);
					this.open(false);
				});
				on(trigger, "mouseleave", () => this.timerToClose());
				const unbindBase = this._unbindTrigger;
				this._unbindTrigger = () => {
					unbindBase?.();
					cleanups.forEach((cleanup) => cleanup());
				};
			},
			timerToClose() {
				clearTimeout(this._i);
				this._i = setTimeout(() => {
					if (!this.inside) {
						this.close();
						this.trigger?.removeAttribute("data-active");
					}
				}, 100);
			},
			destroy() {
				clearTimeout(this._i);
				_popover.destroy.call(this);
			}
		};
	}
	// resources/js/components/switch-all.js
	var switch_all_exports = /* @__PURE__ */ __exportAll({ switchAll: () => switchAll });
	function switchAll({ group = null } = {}) {
		return checkAll("switch", group);
	}
	// resources/js/components/tab.js
	var tab_exports = /* @__PURE__ */ __exportAll({ tab: () => tab });
	function tab({ selectFirst = null, orientation = null } = {}) {
		return {
			selected: null,
			own(selector) {
				return Array.from(this.$root.querySelectorAll(selector)).filter((el) => el.closest(dataSelector("tab-group")) === this.$root);
			},
			isOwnTab(target) {
				const tab = target.closest("[role=\"tab\"]");
				return !!tab && tab.closest(dataSelector("tab-group")) === this.$root;
			},
			tabs() {
				return this.own("[role=\"tab\"]").filter((el) => !el.disabled && el.getAttribute("aria-disabled") !== "true");
			},
			init() {
				const selected = this.own("[data-selected]")[0]?.dataset.name;
				const tabs = this.tabs();
				if (selected || selectFirst && tabs.length) this.$nextTick(() => {
					if (this.selected == null || this.selected === "") this.selected = selected ?? tabs[0]?.dataset.name;
				});
				const nextKey = orientation === "vertical" ? "arrow-down" : "arrow-right";
				const previousKey = orientation === "vertical" ? "arrow-up" : "arrow-left";
				const step = (forward) => orientation !== "vertical" && isRtl(this.$root) ? -forward : forward;
				bind(this.$root, {
					[`@keydown.${nextKey}`](event) {
						if (!this.isOwnTab(event.target)) return;
						event.preventDefault();
						this.focusTab(step(1), event.target);
					},
					[`@keydown.${previousKey}`](event) {
						if (!this.isOwnTab(event.target)) return;
						event.preventDefault();
						this.focusTab(step(-1), event.target);
					},
					["@keydown.home"](event) {
						if (!this.isOwnTab(event.target)) return;
						event.preventDefault();
						this.focusTab("first", event.target);
					},
					["@keydown.end"](event) {
						if (!this.isOwnTab(event.target)) return;
						event.preventDefault();
						this.focusTab("last", event.target);
					}
				});
			},
			panelOf(id) {
				return this.selected !== void 0 && document.getElementById(id) ? id : null;
			},
			isSelected(name) {
				return this.selected === name;
			},
			select(name) {
				if (this.selected === name) return;
				this.selected = name;
				emit(this.$root, "changed", { name });
			},
			focusTab(direction, current) {
				const tabs = this.tabs();
				if (!tabs.length) return;
				let next;
				if (direction === "first") next = tabs[0];
				else if (direction === "last") next = tabs.at(-1);
				else {
					const all = this.own("[role=\"tab\"]");
					let index = all.indexOf(current);
					do
						index = (index + direction + all.length) % all.length;
					while (!tabs.includes(all[index]));
					next = all[index];
				}
				next.focus();
				if (next.dataset.name) this.select(next.dataset.name);
			}
		};
	}
	// resources/js/components/table.js
	var table_exports = /* @__PURE__ */ __exportAll({ table: () => table });
	function columnVar(side, name) {
		return `--tallkit-column-${side}-${String(name).replace(/[^\w-]/g, "-")}`;
	}
	function table({ draggable = false, resizable = false, toggleable = false, pinnable = false, persist = null, minColumnWidth = 80, maxMinColumnWidth = 400, maxSelection = null, allSelectable = true } = {}) {
		const tableKey = storageKey("table", persist);
		const capped = dataKey("selection-capped");
		let root = null;
		return {
			_stopMorphHook: null,
			boundElements: /* @__PURE__ */ new WeakSet(),
			rows: [],
			selected: [],
			selectedIds: [],
			selectAllChecked: false,
			selectionAll: false,
			selectionEmitted: null,
			selectionEmittedAll: false,
			observer: null,
			columnNames: [],
			columnOrder: [],
			columnVisibility: {},
			columnVisibilityDefault: {},
			columnToggleable: [],
			columnLabels: {},
			columnShown: {},
			columnLocked: [],
			columnResizableNames: [],
			columnPinnable: [],
			columnPinned: {},
			columnPinnedDefault: {},
			columnFixedCount: 0,
			columnsDraggable: false,
			columnsResizable: false,
			columnOrderObserver: null,
			columnResizing: false,
			columnWidths: {},
			columnFixedWidths: {},
			columnMeasured: {},
			columnContentWidth: {},
			columnMinWidth: minColumnWidth,
			columnMaxMinWidth: maxMinColumnWidth || null,
			columnDefaultWidth: 160,
			columnMeasureObserver: null,
			columnMeasureFrame: null,
			columnStickyOffsets: {},
			columnStickyObserver: null,
			get selectionFull() {
				return maxSelection !== null && this.selectedIds.length >= maxSelection;
			},
			get columnAnchored() {
				return this.columnNames.filter((name) => this.columnLocked.includes(name) || this.columnPinned[name]);
			},
			init() {
				root = this.$root;
				this.resetSelection();
				bind(root, { [`@${eventName("table-reset")}.window`](event) {
					if (!event.detail?.id || event.detail.id === this.tableElement()?.id) this.resetSelection();
				} });
				const tbody = root.querySelector("table > tbody");
				if (tbody) {
					const controls = "[data-role=row-selection], [data-role=row-expanded], [data-role=row-tree]";
					const touchesRows = (record) => record.target === tbody || [...record.addedNodes, ...record.removedNodes].some((node) => node.nodeType === 1 && (node.matches(controls) || node.querySelector(controls)));
					this.observer = new MutationObserver((records) => {
						if (records.some(touchesRows)) this.update();
					});
					this.observer.observe(tbody, {
						childList: true,
						subtree: true
					});
					this._stopMorphHook = keepAttributesInside(tbody, (el) => el.closest("tbody") === tbody, (el, toEl) => {
						if (el.matches("tr[role=row]")) return [
							"data-state",
							"data-expanded",
							dataKey("tree-open"),
							...el.hasAttribute(dataKey("tree-parent")) ? ["id"] : []
						];
						if (el.matches("tr[data-role=row-expanded]")) return ["id"];
						if (el.matches("button[data-role=row-expanded]")) return ["aria-expanded", "aria-controls"];
						if (el.hasAttribute(capped)) return toEl.hasAttribute("disabled") ? [] : ["disabled", capped];
						return [];
					});
				}
				this.columnsInit();
			},
			destroy() {
				this.observer?.disconnect();
				this._stopMorphHook?.();
				this.columnOrderObserver?.disconnect();
				this.columnMeasureObserver?.disconnect();
				this.columnStickyObserver?.disconnect();
				cancelAnimationFrame(this.columnMeasureFrame);
			},
			tableElement() {
				return root?.querySelector("table") ?? null;
			},
			update() {
				const tbody = root?.querySelector("table > tbody");
				const trs = tbody ? Array.from(tbody.querySelectorAll(":scope > tr[role=\"row\"]")) : [];
				this.rows = trs.map((tr) => {
					const selection = tr.querySelector("[data-role=row-selection]");
					const expanded = tr.querySelectorAll("[data-role=row-expanded]");
					const tree = tr.querySelector("[data-role=row-tree]");
					const row = {
						el: tr,
						id: tr.dataset.id,
						selection,
						expanded,
						tree
					};
					if (tree && !this.boundElements.has(tree)) {
						this.boundElements.add(tree);
						bind(tree, { ["@click"]: () => {
							tr.toggleAttribute(dataKey("tree-open"));
							this._applyTree();
						} });
					}
					if (selection && !this.boundElements.has(selection)) {
						this.boundElements.add(selection);
						bind(selection, { ["@click"]() {
							this._updateRowState(row);
							this._syncSelect();
						} });
					}
					const unboundExpanded = Array.from(expanded).filter((el) => !this.boundElements.has(el));
					if (unboundExpanded.length) {
						unboundExpanded.forEach((el) => this.boundElements.add(el));
						bind(unboundExpanded, { ["@click"]: () => {
							row.el.dataset.expanded = row.el.dataset.expanded === "open" ? "close" : "open";
							this._updateRowState(row);
						} });
					}
					return row;
				});
				this.rows.forEach((row) => {
					if (row.selection && row.id !== void 0) {
						const all = this.selectionAll && !row.selection.disabled;
						setFieldChecked(row.selection, all || this.selectedIds.includes(row.id));
					}
					this._updateRowState(row);
				});
				this._applyTree();
				this._syncSelect(true);
			},
			_applyTree() {
				const byId = /* @__PURE__ */ new Map();
				const children = /* @__PURE__ */ new Map();
				const shown = /* @__PURE__ */ new Map();
				this.rows.forEach((row) => {
					const parent = row.el.getAttribute(dataKey("tree-parent"));
					byId.set(row.id, row);
					if (parent === null) return;
					if (!children.has(parent)) children.set(parent, []);
					children.get(parent).push(row);
				});
				this.rows.forEach((row) => {
					const parent = row.el.getAttribute(dataKey("tree-parent"));
					if (parent !== null) row.el.hidden = !(shown.get(parent) && byId.get(parent)?.el.hasAttribute(dataKey("tree-open")));
					shown.set(row.id, !row.el.hidden);
					if (row.tree) {
						const kids = children.get(row.id) ?? [];
						row.tree.setAttribute("aria-expanded", String(row.el.hasAttribute(dataKey("tree-open"))));
						kids.forEach((child) => {
							if (!child.el.id) child.el.id = randomId("table-row");
						});
						row.tree.setAttribute("aria-controls", kids.map((child) => child.el.id).join(" "));
					}
				});
			},
			_pickableRows() {
				return this.rows.filter((row) => row.selection && (!row.selection.disabled || row.selection.hasAttribute(capped)));
			},
			toggleAll() {
				let room = maxSelection === null ? 1e400 : maxSelection - this.selectedIds.length;
				const check = this.selectAllChecked && room > 0;
				this._pickableRows().forEach((row) => {
					if (check && !row.selection.checked && room-- <= 0) return;
					setFieldChecked(row.selection, check);
					this._updateRowState(row);
				});
				this._syncSelect();
			},
			resetSelection() {
				const active = document.activeElement;
				const bar = active?.closest?.(`${dataSelector("table-bulk-actions")}, ${dataSelector("table-selection-limit")}`);
				this.selected = [];
				this.selectedIds = [];
				this.selectAllChecked = false;
				this.selectionAll = false;
				this.update();
				if (!bar || !root.contains(bar)) return;
				const refocus = () => {
					const current = document.activeElement;
					if (current && current !== document.body && !bar.contains(current)) return;
					(root.querySelector("thead input[type=checkbox]:not(:disabled)") ?? root.querySelector("tbody [data-role=row-selection]:not(:disabled)"))?.focus();
				};
				const dialog = active.closest("dialog[open]");
				if (dialog && bar.contains(dialog)) {
					const done = () => {
						dialog.removeEventListener("close", done);
						dialog.removeEventListener("closed", done);
						this.$nextTick(refocus);
					};
					dialog.addEventListener("close", done);
					dialog.addEventListener("closed", done);
				} else this.$nextTick(refocus);
			},
			selectAllResults(all = true) {
				this.selectionAll = all && allSelectable && this.selectAllChecked;
				this._emitSelection();
			},
			_emitSelection(rowsChanged = false) {
				const detail = {
					ids: [...this.selectedIds],
					all: this.selectionAll
				};
				const key = JSON.stringify(detail);
				if (key === this.selectionEmitted) return;
				if (!(this.selectionEmitted === null || rowsChanged && detail.all && this.selectionEmittedAll)) emit(this.tableElement(), "selection-changed", detail);
				this.selectionEmitted = key;
				this.selectionEmittedAll = detail.all;
			},
			_updateRowState(row) {
				if (row.selection) row.el.dataset.state = row.selection.checked ? "checked" : "unchecked";
				const first = row.el.querySelector(`td${dataSelector("column-key")}`);
				if (first && (row.selection || row.expanded.length || row.tree)) {
					if (!first.id) first.id = randomId("table-row-name");
					[
						row.selection,
						...row.expanded,
						row.tree
					].forEach((el) => el?.setAttribute("aria-describedby", first.id));
				}
				if (row.expanded.length && !row.el.dataset.expanded) row.el.dataset.expanded = "close";
				if (row.expanded.length) {
					const details = row.el.nextElementSibling?.matches("[data-role=\"row-expanded\"]") ? row.el.nextElementSibling : null;
					if (details && !details.id) details.id = randomId("table-row-details");
					row.expanded.forEach((el) => {
						el.setAttribute("aria-expanded", String(row.el.dataset.expanded === "open"));
						if (details) el.setAttribute("aria-controls", details.id);
					});
				}
			},
			_syncSelect(rowsChanged = false) {
				const shownIds = this.rows.filter((row) => row.selection && row.id !== void 0).map((row) => row.id);
				this.selected = this.rows.filter((row) => row.selection?.checked);
				this.selectedIds = [...this.selectedIds.filter((id) => !shownIds.includes(id)), ...this.selected.map((row) => row.id).filter((id) => id !== void 0)];
				const rows = this._pickableRows();
				this.selectAllChecked = rows.length > 0 && rows.every((row) => row.selection.checked);
				if (rows.some((row) => !row.selection.checked)) this.selectionAll = false;
				this._capSelection();
				this._emitSelection(rowsChanged);
			},
			_capSelection() {
				const full = this.selectionFull;
				this.rows.forEach(({ selection }) => {
					if (!selection) return;
					if (full && !selection.checked && !selection.disabled) {
						selection.disabled = true;
						selection.setAttribute(capped, "");
					} else if (selection.hasAttribute(capped) && (!full || selection.checked)) {
						selection.disabled = false;
						selection.removeAttribute(capped);
					}
				});
			},
			columnHeaderRow() {
				return root?.querySelector(`table thead th${dataSelector("column-key")}`)?.parentElement ?? null;
			},
			columnsInit() {
				const header = this.columnHeaderRow();
				if (header) this.columnsRead(header);
				this.columnsVisibilityInit();
				if (this.columnsDraggable) this.columnsOrderInit();
				if (this.columnsResizable) this.columnsWidthsInit();
				if (this.columnPinnable.length || Object.values(this.columnPinnedDefault).includes(true)) this.columnsPinInit();
				this.$nextTick(() => emit(this.tableElement(), "ready"));
			},
			columnsRead(header) {
				const cells = Array.from(header.children).filter((th) => th.hasAttribute(dataKey("column-key")));
				const names = (attribute) => cells.filter((th) => th.hasAttribute(attribute)).map((th) => th.getAttribute(dataKey("column-key")));
				const draggableNames = names(dataKey("column-draggable"));
				this.columnNames = cells.map((th) => th.getAttribute(dataKey("column-key")));
				this.columnOrder = [...this.columnNames];
				this.columnVisibilityDefault = Object.fromEntries(cells.map((th) => [th.getAttribute(dataKey("column-key")), !th.hasAttribute(dataKey("column-hidden"))]));
				this.columnVisibility = { ...this.columnVisibilityDefault };
				this.columnToggleable = names(dataKey("column-toggleable"));
				this.columnLabels = Object.fromEntries(cells.map((th) => {
					const name = th.getAttribute(dataKey("column-key"));
					return [name, th.getAttribute(dataKey("column-label")) || th.textContent.trim() || name];
				}));
				this.columnLocked = this.columnNames.filter((name) => !draggableNames.includes(name));
				this.columnResizableNames = names(dataKey("column-resizable"));
				this.columnPinnable = names(dataKey("column-pinnable"));
				this.columnPinnedDefault = Object.fromEntries(cells.map((th) => [th.getAttribute(dataKey("column-key")), th.getAttribute(dataKey("column-sticky")) === "left"]));
				this.columnPinned = { ...this.columnPinnedDefault };
				this.columnFixedCount = header.children.length - cells.length;
				this.columnsDraggable = draggable && draggableNames.length > 1;
				this.columnsResizable = resizable && this.columnResizableNames.length > 0;
			},
			isColumnHidden(name) {
				return this.columnVisibility[name] === false;
			},
			columnsMenu() {
				return this.columnOrder.filter((name) => this.columnToggleable.includes(name)).map((name) => ({
					name,
					label: this.columnLabels[name] ?? name
				}));
			},
			columnHide(name) {
				this.columnVisibility[name] = false;
				this.$nextTick(() => this.$refs.showColumns?.focus());
			},
			columnsVisibilityInit() {
				if (toggleable) {
					const stored = getStoredPart(tableKey, "visibility");
					if (stored && typeof stored === "object" && !Array.isArray(stored)) Object.keys(this.columnVisibility).forEach((name) => {
						if (typeof stored[name] === "boolean") this.columnVisibility[name] = stored[name];
					});
				}
				this.columnShown = { ...this.columnVisibility };
				this.$watch("columnVisibility", (value) => {
					if (toggleable) setStoredPart(tableKey, "visibility", value);
					Object.keys(value).forEach((name) => {
						if (value[name] !== this.columnShown[name]) emit(this.tableElement(), "column-toggled", {
							name,
							visible: value[name]
						});
					});
					this.columnShown = { ...value };
					if (this.columnsResizable) this.columnScheduleMeasure();
				});
			},
			columnReset() {
				if (toggleable) this.columnResetVisibility();
				if (this.columnsDraggable) this.columnResetOrder();
				if (this.columnsResizable) this.columnResetWidths();
				if (this.columnPinnable.length) this.columnResetPins();
				this.tableElement()?.parentElement?.scrollTo({ left: 0 });
			},
			columnResetVisibility() {
				this.columnVisibility = { ...this.columnVisibilityDefault };
				this.$nextTick(() => removeStoredPart(tableKey, "visibility"));
			},
			columnsOrderInit() {
				const stored = getStoredPart(tableKey, "order");
				if (Array.isArray(stored)) {
					const known = this.columnOrder;
					const kept = [...new Set(stored)].filter((name) => known.includes(name));
					this.columnOrder = this.columnAnchor([...kept, ...known.filter((name) => !kept.includes(name))]);
				}
				this.$watch("columnOrder", (value) => {
					setStoredPart(tableKey, "order", value);
					this.applyColumnOrder();
					this.columnStickyRefresh();
				});
				this.applyColumnOrder();
				const table = this.tableElement();
				if (table) {
					this.columnOrderObserver = new MutationObserver(() => {
						if (!document.body.classList.contains("sorting")) this.applyColumnOrder();
					});
					this.columnOrderObserver.observe(table, {
						childList: true,
						subtree: true
					});
				}
			},
			columnSortConfig() {
				return {
					animation: prefersReducedMotion() ? 0 : 150,
					onMove: (event) => event.related.hasAttribute(dataKey("column-key")) && !this.columnAnchored.includes(event.related.getAttribute(dataKey("column-key"))),
					onStart: (event) => {
						document.body.classList.add("sorting");
						this.columnDragging(event.item.getAttribute(dataKey("column-key")));
						this.columnMeasured = this.columnsResizable && this.columnResizeActive() ? this.columnMeasure().data : {};
					},
					onChange: (event) => {
						const order = this.columnResolveOrder(event.to);
						if (!order) return;
						this.columnHold(event.to, order);
						this.applyColumnOrder(order, {
							skip: event.to,
							animate: true
						});
					},
					onEnd: () => {
						document.body.classList.remove("sorting");
						this.columnDragging(null);
					}
				};
			},
			columnDragging(key) {
				const table = this.tableElement();
				table?.querySelectorAll(dataSelector("column-key")).forEach((cell) => {
					if (cell.matches("col") || cell.closest("table") !== table) return;
					cell.toggleAttribute(dataKey("column-dragging"), key !== null && cell.getAttribute(dataKey("column-key")) === key);
				});
			},
			columnMovable(name) {
				return this.columnVisibility[name] && !this.columnAnchored.includes(name);
			},
			columnResolveOrder(row) {
				const movable = Array.from(row.children).map((cell) => cell.getAttribute(dataKey("column-key"))).filter((name) => name !== null && this.columnMovable(name));
				if (movable.length !== this.columnOrder.filter((name) => this.columnMovable(name)).length) return null;
				return this.columnOrder.map((name) => this.columnMovable(name) ? movable.shift() : name);
			},
			columnHold(row, order) {
				order.forEach((name, index) => {
					if (this.columnMovable(name)) return;
					const cells = Array.from(row.children).filter((cell) => cell.hasAttribute(dataKey("column-key")));
					const cell = cells.find((candidate) => candidate.getAttribute(dataKey("column-key")) === name);
					const others = cells.filter((candidate) => candidate !== cell);
					if (!cell || cells.indexOf(cell) === index) return;
					index < others.length ? others[index].before(cell) : others[others.length - 1].after(cell);
				});
			},
			columnSorted(row, key) {
				const cells = Array.from(row.children).filter((cell) => cell.hasAttribute(dataKey("column-key")));
				const item = cells.find((cell) => cell.getAttribute(dataKey("column-key")) === key);
				const others = cells.filter((cell) => cell !== item);
				if (item && others.length) {
					const index = cells.indexOf(item);
					index > 0 ? others[index - 1].after(item) : others[0].before(item);
				}
				const order = this.columnResolveOrder(row);
				if (!order) return;
				this.columnOrder = order;
				if (this.columnsResizable && this.columnResizeActive()) {
					const flexible = this.columnFlexible();
					this.columnNames.forEach((name) => {
						if (name !== flexible && this.columnResizableNames.includes(name) && this.columnVisibility[name] && this.columnWidths[name] === void 0) this.columnWidths[name] = this.columnMeasured[name] ?? this.columnDefaultWidth;
					});
				}
				this.applyColumnOrder();
			},
			applyColumnOrder(order = this.columnOrder, { skip = null, animate = false } = {}) {
				const table = this.tableElement();
				if (!table) return;
				const rank = (name) => order.indexOf(name);
				const rows = Array.from(table.querySelectorAll("tr, colgroup")).filter((row) => row !== skip && row.closest("table") === table);
				const dataCells = (row) => Array.from(row.children).filter((cell) => cell.hasAttribute(dataKey("column-key")));
				const moving = animate && !prefersReducedMotion() ? rows.flatMap(dataCells).filter((cell) => !cell.hidden && !cell.matches("col")) : [];
				const before = new Map(moving.map((cell) => [cell, cell.offsetLeft]));
				rows.forEach((row) => {
					const cells = dataCells(row);
					const sorted = [...cells].sort((a, b) => rank(a.getAttribute(dataKey("column-key"))) - rank(b.getAttribute(dataKey("column-key"))));
					if (sorted.every((cell, index) => cell === cells[index])) return;
					cells.map((cell) => {
						const slot = document.createComment("");
						cell.replaceWith(slot);
						return slot;
					}).forEach((slot, index) => slot.replaceWith(sorted[index]));
				});
				moving.forEach((cell) => {
					const distance = before.get(cell) - cell.offsetLeft;
					if (distance) cell.animate({ transform: [`translateX(${distance}px)`, "none"] }, {
						duration: 150,
						easing: "ease"
					});
				});
			},
			columnAnchor(order) {
				const locked = this.columnNames.filter((name) => this.columnLocked.includes(name));
				const rest = order.filter((name) => !locked.includes(name));
				locked.forEach((name) => rest.splice(this.columnNames.indexOf(name), 0, name));
				return rest;
			},
			columnResetOrder() {
				this.columnOrder = [...this.columnNames];
				this.$nextTick(() => removeStoredPart(tableKey, "order"));
			},
			columnsWidthsInit() {
				const stored = getStoredPart(tableKey, "widths");
				const widths = {};
				if (stored && typeof stored === "object" && !Array.isArray(stored)) this.columnResizableNames.forEach((name) => {
					if (typeof stored[name] === "number" && Number.isFinite(stored[name])) widths[name] = clamp(Math.round(stored[name]), this.columnMinWidth, 1e4);
				});
				if (Object.keys(widths).length) this.$nextTick(() => {
					this.columnFixedWidths = this.columnMeasure().fixed;
					this.columnContentWidth = this.columnMeasureContent();
					this.columnWidths = widths;
				});
				const table = this.tableElement();
				if (table) {
					this.columnMeasureObserver = new MutationObserver(() => this.columnScheduleMeasure());
					this.columnMeasureObserver.observe(table, {
						childList: true,
						subtree: true,
						characterData: true
					});
				}
			},
			columnResizeActive() {
				return Object.keys(this.columnWidths).length > 0;
			},
			columnFlexible() {
				return [...this.columnOrder].reverse().find((name) => this.columnVisibility[name]);
			},
			columnEffective(name, flexible = this.columnFlexible()) {
				if (!this.columnResizableNames.includes(name)) return this.columnFitFor(name);
				return Math.max(this.columnWidths[name] ?? (name === flexible ? 0 : this.columnDefaultWidth), this.columnMinFor(name));
			},
			columnStyle(name) {
				if (!this.columnResizeActive() || name === this.columnFlexible()) return "";
				return `width: ${this.columnEffective(name)}px`;
			},
			columnFixedStyle(role) {
				return this.columnResizeActive() && this.columnFixedWidths[role] ? `width: ${this.columnFixedWidths[role]}px` : "";
			},
			columnResizeStyle() {
				if (!this.columnResizeActive()) return "";
				const flexible = this.columnFlexible();
				return `table-layout: fixed; width: 100%; min-width: ${this.columnNames.filter((name) => this.columnVisibility[name]).reduce((sum, name) => sum + this.columnEffective(name, flexible), 0) + Object.values(this.columnFixedWidths).reduce((sum, width) => sum + width, 0)}px`;
			},
			columnTableStyle() {
				return [this.columnsResizable ? this.columnResizeStyle() : "", this.columnStickyStyle()].filter(Boolean).join("; ");
			},
			columnColspan() {
				return this.columnFixedCount + this.columnNames.filter((name) => this.columnVisibility[name]).length;
			},
			columnMeasure() {
				const table = this.tableElement();
				const row = this.columnHeaderRow();
				const cols = table?.querySelector("colgroup")?.children;
				const measured = {
					fixed: {},
					data: {}
				};
				if (!row || !cols) return measured;
				Array.from(row.children).forEach((th, index) => {
					const col = cols[index];
					if (!col || th.hidden) return;
					const width = Math.round(th.getBoundingClientRect().width);
					if (col.hasAttribute(dataKey("column-fixed"))) measured.fixed[col.getAttribute(dataKey("column-fixed"))] = width;
					else measured.data[col.getAttribute(dataKey("column-key"))] = width;
				});
				return measured;
			},
			columnResizeFreeze() {
				const measured = this.columnMeasure();
				const flexible = this.columnFlexible();
				Object.entries(measured.data).forEach(([name, width]) => {
					if (name !== flexible && this.columnResizableNames.includes(name) && this.columnWidths[name] === void 0) this.columnWidths[name] = width;
				});
				Object.entries(measured.fixed).forEach(([role, width]) => {
					if (this.columnFixedWidths[role] === void 0) this.columnFixedWidths[role] = width;
				});
			},
			columnMeasureContent() {
				const table = this.tableElement();
				const row = this.columnHeaderRow();
				const cols = Array.from(table?.querySelector("colgroup")?.children ?? []);
				const min = {};
				if (!row || !cols.length) return min;
				const aside = Array.from(table.querySelectorAll("tr")).filter((tr) => tr.closest("table") === table && tr !== row && !tr.hasAttribute("data-id"));
				const saved = {
					table: table.style.cssText,
					cols: cols.map((col) => col.style.cssText),
					rows: aside.map((tr) => tr.style.cssText)
				};
				table.style.cssText = "table-layout: auto; width: auto; min-width: 0";
				cols.forEach((col) => col.style.cssText = "");
				aside.forEach((tr) => tr.style.display = "none");
				Array.from(row.children).forEach((th, index) => {
					const name = cols[index]?.getAttribute(dataKey("column-key"));
					if (name && !th.hidden) min[name] = Math.ceil(th.getBoundingClientRect().width);
				});
				table.style.cssText = saved.table;
				cols.forEach((col, index) => col.style.cssText = saved.cols[index]);
				aside.forEach((tr, index) => tr.style.cssText = saved.rows[index]);
				return min;
			},
			columnMinFor(name) {
				return clamp(this.columnContentWidth[name] ?? 0, this.columnMinWidth, this.columnMaxMinWidth ?? 1e400);
			},
			columnFitFor(name) {
				return Math.max(this.columnMinWidth, this.columnContentWidth[name] ?? 0);
			},
			columnScheduleMeasure() {
				if (this.columnMeasureFrame) return;
				this.columnMeasureFrame = requestAnimationFrame(() => {
					this.columnMeasureFrame = null;
					if (!this.columnResizeActive() || this.columnResizing || document.body.classList.contains("sorting")) return;
					const min = this.columnMeasureContent();
					if (JSON.stringify(min) !== JSON.stringify(this.columnContentWidth)) this.columnContentWidth = min;
				});
			},
			columnResizeFit(name) {
				this.columnResizeFreeze();
				this.columnContentWidth = this.columnMeasureContent();
				this.columnWidths[name] = this.columnFitFor(name);
				this.columnSaveWidths();
			},
			columnResizeStart(name, event) {
				event.preventDefault();
				const handle = event.currentTarget;
				const startX = event.clientX;
				const startWidth = Math.round(handle.closest("th").getBoundingClientRect().width);
				const direction = isRtl(handle) ? -1 : 1;
				let started = false;
				let min = this.columnMinWidth;
				handle.setPointerCapture(event.pointerId);
				const move = (moveEvent) => {
					if (!started && Math.abs(moveEvent.clientX - startX) >= 3) {
						started = true;
						this.columnResizeFreeze();
						this.columnContentWidth = this.columnMeasureContent();
						min = this.columnMinFor(name);
						this.columnResizing = true;
						document.body.style.cursor = "col-resize";
					}
					if (!started) return;
					this.columnWidths[name] = Math.max(min, Math.round(startWidth + direction * (moveEvent.clientX - startX)));
				};
				const stop = () => {
					handle.removeEventListener("pointermove", move);
					handle.removeEventListener("pointerup", stop);
					handle.removeEventListener("pointercancel", stop);
					document.body.style.cursor = "";
					this.columnResizing = false;
					if (started) {
						this.columnSaveWidths();
						this.columnScheduleMeasure();
					}
				};
				handle.addEventListener("pointermove", move);
				handle.addEventListener("pointerup", stop);
				handle.addEventListener("pointercancel", stop);
			},
			columnResizeKey(name, event) {
				const handle = event.currentTarget;
				const [narrower, wider] = isRtl(handle) ? ["ArrowRight", "ArrowLeft"] : ["ArrowLeft", "ArrowRight"];
				if (event.key === "Enter") {
					event.preventDefault();
					this.columnResizeFit(name);
					return;
				}
				if (![
					narrower,
					wider,
					"Home"
				].includes(event.key)) return;
				event.preventDefault();
				this.columnResizeFreeze();
				this.columnContentWidth = this.columnMeasureContent();
				const min = this.columnMinFor(name);
				const width = Math.round(handle.closest("th").getBoundingClientRect().width);
				const step = (event.shiftKey ? 50 : 10) * (event.key === wider ? 1 : -1);
				this.columnWidths[name] = event.key === "Home" ? min : Math.max(min, width + step);
				this.columnSaveWidths();
				this.columnScheduleMeasure();
			},
			columnResizeValue(name, handle) {
				this.columnWidths[name];
				return Math.round(handle.closest("th")?.getBoundingClientRect().width ?? 0) || null;
			},
			columnSaveWidths() {
				setStoredPart(tableKey, "widths", this.columnWidths);
			},
			columnResetWidths() {
				this.columnWidths = {};
				this.columnFixedWidths = {};
				removeStoredPart(tableKey, "widths");
			},
			isColumnPinned(name) {
				return this.columnPinned[name] === true;
			},
			columnTogglePin(name) {
				if (!this.columnPinnable.includes(name)) return;
				this.columnPinned[name] = !this.columnPinned[name];
			},
			columnsPinInit() {
				if (pinnable) {
					const stored = getStoredPart(tableKey, "pinned");
					if (stored && typeof stored === "object" && !Array.isArray(stored)) this.columnPinnable.forEach((name) => {
						if (typeof stored[name] === "boolean") this.columnPinned[name] = stored[name];
					});
				}
				this.$watch("columnPinned", (value) => {
					if (pinnable) setStoredPart(tableKey, "pinned", value);
					this.$nextTick(() => this.columnStickyRefresh());
				});
				this.$nextTick(() => this.columnStickyObserve());
			},
			columnResetPins() {
				this.columnPinned = { ...this.columnPinnedDefault };
				this.$nextTick(() => removeStoredPart(tableKey, "pinned"));
			},
			columnStickyStyle() {
				return Object.entries(this.columnStickyOffsets).map(([name, left]) => `${columnVar("left", name)}: ${left}px`).join("; ");
			},
			columnStickyRefresh() {
				const row = this.columnHeaderRow();
				if (!row) return;
				let left = 0;
				const offsets = {};
				Array.from(row.children).forEach((th) => {
					const name = th.getAttribute(dataKey("column-key"));
					if (name === null || !this.columnPinned[name]) return;
					offsets[name] = Math.round(left * 100) / 100;
					if (!th.hidden) left += th.getBoundingClientRect().width;
				});
				if (JSON.stringify(offsets) !== JSON.stringify(this.columnStickyOffsets)) this.columnStickyOffsets = offsets;
			},
			columnStickyObserve() {
				const row = this.columnHeaderRow();
				this.columnStickyObserver?.disconnect();
				if (!row) return;
				this.columnStickyObserver = new ResizeObserver(() => this.columnStickyRefresh());
				Array.from(row.children).filter((th) => this.columnPinnable.includes(th.getAttribute(dataKey("column-key"))) || this.columnPinnedDefault[th.getAttribute(dataKey("column-key"))]).forEach((th) => this.columnStickyObserver.observe(th));
				this.columnStickyRefresh();
			}
		};
	}
	// resources/js/components/text-clamp.js
	var text_clamp_exports = /* @__PURE__ */ __exportAll({ textClamp: () => textClamp });
	function textClamp() {
		return {
			_measure: null,
			_resize: null,
			_mutation: null,
			expanded: false,
			long: false,
			init() {
				const text = this.$refs.text;
				this._measure = () => {
					if (text.isConnected) this.long = this.expanded || text.scrollHeight > text.clientHeight + 1;
				};
				this._resize = new ResizeObserver(() => this._measure());
				this._resize.observe(text);
				this._mutation = new MutationObserver(() => this.$nextTick(() => this._measure()));
				this._mutation.observe(text, {
					childList: true,
					characterData: true,
					subtree: true
				});
				document.fonts?.ready.then(() => this._measure());
			},
			toggle() {
				this.expanded = !this.expanded;
				this.$nextTick(() => this._measure());
			},
			expand() {
				if (!this.expanded) this.toggle();
			},
			destroy() {
				this._resize?.disconnect();
				this._mutation?.disconnect();
			}
		};
	}
	// resources/js/components/textarea.js
	var textarea_exports = /* @__PURE__ */ __exportAll({ textarea: () => textarea });
	function textarea({ maxRows = null, counter = null, length = 0 } = {}) {
		return {
			_resize: null,
			_modelEffect: null,
			_stopCommits: null,
			length,
			init() {
				const el = this.$el.querySelector("textarea");
				const minRows = toNumber(el.getAttribute("rows"));
				const autoRows = minRows && minRows > 0 && maxRows && maxRows > minRows;
				const sync = () => {
					if (counter) this.length = el.value.length;
					if (autoRows) this.resizeRows(el, minRows, maxRows);
				};
				sync();
				bind(el, { ["@input"]: sync });
				onFormReset(this.$root, el.form, sync);
				if (autoRows) {
					let width = 0;
					this._resize = new ResizeObserver(([entry]) => {
						if (entry.contentRect.width === width) return;
						width = entry.contentRect.width;
						this.resizeRows(el, minRows, maxRows);
					});
					this._resize.observe(el);
				}
				this.$nextTick(() => {
					if (!el._x_model) return;
					this._modelEffect = window.Alpine.effect(() => {
						el._x_model.get();
						this.$nextTick(sync);
					});
				});
				this._stopCommits = onLivewireCommit(({ component, succeed }) => {
					if (!component?.el?.contains(el)) return;
					succeed(() => this.$nextTick(sync));
				});
			},
			destroy() {
				this._stopCommits?.();
				this._resize?.disconnect();
				if (this._modelEffect) window.Alpine.release(this._modelEffect);
			},
			resizeRows(el, minRows, maxRows) {
				el.rows = minRows;
				const style = getComputedStyle(el);
				const padding = parseFloat(style.paddingTop) + parseFloat(style.paddingBottom);
				const lineHeight = toNumber(style.lineHeight) || toNumber(style.fontSize, 0) * 1.2 || 16;
				el.rows = clamp(Math.round((el.scrollHeight - padding) / lineHeight), minRows, maxRows);
			}
		};
	}
	// resources/js/components/time-elapsed.js
	var time_elapsed_exports = /* @__PURE__ */ __exportAll({ timeElapsed: () => timeElapsed });
	function timeElapsed() {
		return {
			_value: null,
			_start: 0,
			_stop: null,
			init() {
				this.tick();
				this._stop = everySecond(() => this.tick());
			},
			tick() {
				const seconds = this.$el.getAttribute(dataKey("time-elapsed"));
				if (seconds === null) return this.destroy();
				const value = this.$el.getAttribute("datetime");
				if (value !== this._value) {
					this._value = value;
					this._start = Date.now() - toNumber(seconds, 0) * 1e3;
				}
				this.$el.textContent = formatElapsed(Math.floor((Date.now() - this._start) / 1e3));
			},
			destroy() {
				this._stop?.();
				this._stop = null;
			}
		};
	}
	// resources/js/components/time-picker.js
	var time_picker_exports = /* @__PURE__ */ __exportAll({ timePicker: () => timePicker });
	var FORMATS = ["12-hour", "24-hour"];
	var MINUTES_IN_DAY = 1440;
	function timePicker({ value = null, multiple = null, format = null, locale = null, interval = null, min = null, max = null, unavailable = null, openTo = null, trigger = null, patternLetters = {}, typedMessages = {} } = {}) {
		if (format && !FORMATS.includes(format)) {
			console.warn(`[tallkit] tk:time-picker received an invalid "format" ("${format}"). Expected one of: ${FORMATS.join(", ")}. Falling back to the locale default.`);
			format = null;
		}
		interval = Math.max(1, toNumber(interval) || 30);
		openTo = openTo ? parseTypedTime(openTo) : null;
		multiple = Boolean(multiple);
		const parseRanges = (list) => parseCommaList(list).map((token) => {
			if (token.includes("-")) {
				const [start, end] = token.split("-").map((part) => parseTypedTime(part));
				return start && end ? [start, end] : null;
			}
			const single = parseTypedTime(token);
			return single ? [single, single] : null;
		}).filter(Boolean);
		const _popover = popover({
			mode: "dropdown",
			position: "bottom",
			align: "start",
			matchTriggerWidth: true
		});
		const _bindableField = bindableField({
			key: "time-picker",
			serialize() {
				return multiple ? (this.value ?? []).join(",") : this.value ?? null;
			},
			deserialize(raw) {
				return this.parseInitialValue(raw);
			}
		});
		return {
			..._popover,
			..._bindableField,
			...serverOptions(),
			minTime: min ? parseTypedTime(min) : null,
			maxTime: max ? parseTypedTime(max) : null,
			unavailableRanges: parseRanges(unavailable),
			rendered: false,
			value: null,
			typed: "",
			typing: false,
			typedInvalid: false,
			locale: resolveLocale(locale),
			destroy() {
				_popover.destroy.call(this);
				this.stopFollowingServerOptions();
			},
			setLimits({ min = null, max = null, unavailable = null } = {}) {
				this.minTime = min ? parseTypedTime(min) : null;
				this.maxTime = max ? parseTypedTime(max) : null;
				this.unavailableRanges = parseRanges(unavailable);
			},
			init() {
				_popover.init.call(this);
				this.followServerOptions((next) => this.setLimits(next));
				this.value = this.parseInitialValue(value);
				_bindableField.init.call(this);
				this.syncTyped();
				this.$watch("value", () => {
					if (!this.typing) this.syncTyped();
				});
				this.$watch("typed", () => {
					if (!this.typing) return;
					this.commitTyped();
				});
			},
			isDisabled() {
				return !!queryData(this.$root, "control")?.disabled;
			},
			open(focus = true) {
				if (this.isDisabled()) return;
				this.rendered = true;
				_popover.open.call(this, false);
				if (focus) this.$nextTick(() => requestAnimationFrame(() => this.focusSlot(focus)));
			},
			focusSlot(focus) {
				if (!this.isOpened()) return;
				const options = [...this.$root.querySelectorAll("[role=option]")].filter((option) => !option.disabled);
				const target = this.slotTarget();
				(focus === "last" ? options.at(-1) : target && !target.disabled ? target : options[0])?.focus();
			},
			slotTarget() {
				const selected = this.$root.querySelector("[role=option][aria-selected=\"true\"]");
				const time = selected ? null : !multiple && this.value || openTo;
				return selected ?? (time ? this.$root.querySelector(`[data-slot="${this.nearestSlot(time)}"]`) : null);
			},
			onOpen() {
				this.rendered = true;
				_popover.onOpen.call(this);
				this.$nextTick(() => this.scrollToSelected());
			},
			parseInitialValue(raw) {
				if (multiple) {
					if (!raw) return [];
					return (Array.isArray(raw) ? raw : parseCommaList(raw)).map((v) => parseTypedTime(v)).filter(Boolean);
				}
				if (!raw) return null;
				if (Array.isArray(raw)) raw = raw[0];
				return parseTypedTime(raw);
			},
			slots() {
				const values = [];
				for (let m = 0; m < MINUTES_IN_DAY; m += interval) values.push(`${padDatePart(Math.floor(m / 60))}:${padDatePart(m % 60)}`);
				return values;
			},
			isTimeDisabled(hhmm) {
				if (this.minTime && this.maxTime && this.minTime > this.maxTime) {
					if (hhmm > this.maxTime && hhmm < this.minTime) return true;
				} else {
					if (this.minTime && hhmm < this.minTime) return true;
					if (this.maxTime && hhmm > this.maxTime) return true;
				}
				return this.unavailableRanges.some(([start, end]) => hhmm >= start && hhmm <= end);
			},
			isSelected(hhmm) {
				if (multiple) return (this.value ?? []).includes(hhmm);
				return this.value === hhmm;
			},
			select(hhmm) {
				if (this.isDisabled()) return;
				if (this.isTimeDisabled(hhmm)) return;
				if (multiple) {
					this.toggleMultiple(hhmm);
					this.dispatchPicked(this.value);
					return;
				}
				this.value = this.value === hhmm ? null : hhmm;
				this.dispatchPicked(this.value);
				this.close();
			},
			toggleMultiple(hhmm) {
				const current = this.value ?? [];
				this.value = current.includes(hhmm) ? current.filter((v) => v !== hhmm) : [...current, hhmm].sort();
			},
			usesHour12() {
				if (format === "12-hour") return true;
				if (format === "24-hour") return false;
				try {
					return !!dateTimeFormatter(this.locale, { hour: "numeric" }).resolvedOptions().hour12;
				} catch {
					return false;
				}
			},
			formatter() {
				const hour12 = format === "12-hour" ? true : format === "24-hour" ? false : void 0;
				return dateTimeFormatter(this.locale, {
					hour: "numeric",
					minute: "2-digit",
					hour12
				});
			},
			formatSlot(hhmm) {
				const [h, m] = hhmm.split(":").map(Number);
				return this.formatter().format(new Date(2e3, 0, 1, h, m));
			},
			formatted() {
				if (multiple) return (this.value ?? []).length ? this.value.map((v) => this.formatSlot(v)).join(", ") : null;
				return this.value ? this.formatSlot(this.value) : null;
			},
			typable() {
				return trigger === "input" && !multiple;
			},
			maskPattern() {
				return this.usesHour12() ? "99:99 aa" : "99:99";
			},
			typedPlaceholder() {
				const pattern = `${patternLetters.hour ?? "hh"}:${patternLetters.minute ?? "mm"}`;
				return this.usesHour12() ? `${pattern} AM` : pattern;
			},
			typedInput() {
				return findFieldInput(this.field) ?? queryData(this.$root, "input");
			},
			setTypedError(message = null) {
				this.typedInvalid = !!message;
				typedError(this.typedInput(), message);
			},
			editable(hhmm) {
				if (!hhmm || !this.usesHour12()) return hhmm ?? "";
				const [h, m] = hhmm.split(":").map(Number);
				return `${padDatePart(h % 12 || 12)}:${padDatePart(m)} ${h < 12 ? "AM" : "PM"}`;
			},
			syncTyped() {
				if (!this.typable()) return;
				this.typed = this.editable(this.value);
				if (this.typedInvalid) this.setTypedError();
			},
			discardTyped() {
				if (!this.typable()) return;
				this.typing = false;
				this.syncTyped();
				const input = this.typedInput();
				if (input && input.value !== this.typed) input.value = this.typed;
			},
			onFieldReset() {
				this.discardTyped();
			},
			onExternalValue() {
				if (!this.typing) this.discardTyped();
			},
			commitTyped(final = false) {
				if (this.isDisabled()) return;
				if (!this.typable()) return;
				if (final && !this.typed.trim()) {
					this.setTypedError();
					if (this.value) {
						this.clear();
						this.dispatchPicked(this.value);
					}
					return;
				}
				const invalid = () => final && this.setTypedError(typedMessages.invalid ?? "Enter a valid time.");
				if ((this.typed.match(/\d/g) ?? []).length < 4) return invalid();
				if (!final && this.usesHour12() && !/[ap]m?\s*$/i.test(this.typed)) return;
				const parsed = parseTypedTime(this.typed);
				if (!parsed) return invalid();
				if (this.isTimeDisabled(parsed)) {
					if (final) this.setTypedError(typedMessages.unavailable ?? "This time is not available.");
					return;
				}
				this.setTypedError();
				if (parsed !== this.value) {
					this.value = parsed;
					this.dispatchPicked(parsed);
				}
			},
			onFieldTab(event) {
				if (!this.isOpened()) return;
				const next = focusTargetOutside(this.$root, { backward: event.shiftKey });
				if (!next) return;
				event.preventDefault();
				this.close();
				next.focus();
			},
			confirmTyped() {
				this.commitTyped(true);
				this.typing = false;
				if (!this.typedInvalid) this.syncTyped();
				this.close();
			},
			onFieldBlur(event) {
				if (!this.$root.contains(event.relatedTarget)) {
					this.confirmTyped();
					return;
				}
				this.commitTyped(true);
				this.typing = false;
				if (!this.typedInvalid) this.syncTyped();
			},
			clear() {
				this.value = multiple ? [] : null;
				this.discardTyped();
			},
			nearestSlot(hhmm) {
				const target = timeToMinutes(hhmm);
				const values = this.slots();
				return values.reduce((closest, slot) => Math.abs(timeToMinutes(slot) - target) < Math.abs(timeToMinutes(closest) - target) ? slot : closest, values[0]);
			},
			moveSlotFocus(event) {
				if (![
					"ArrowDown",
					"ArrowUp",
					"Home",
					"End"
				].includes(event.key)) return;
				const options = [...event.currentTarget.querySelectorAll("[role=option]")].filter((option) => !option.disabled);
				if (!options.length) return;
				event.preventDefault();
				const index = options.indexOf(document.activeElement);
				const next = {
					ArrowDown: Math.min(index + 1, options.length - 1),
					ArrowUp: Math.max(index - 1, 0),
					Home: 0,
					End: options.length - 1
				}[event.key];
				options[index === -1 ? 0 : next].focus();
			},
			scrollToSelected() {
				this.slotTarget()?.scrollIntoView({ block: "nearest" });
			}
		};
	}
	// resources/js/components/time-relative.js
	var time_relative_exports = /* @__PURE__ */ __exportAll({ timeRelative: () => timeRelative });
	function timeRelative() {
		return {
			_seconds: null,
			_start: 0,
			_shown: null,
			_stop: null,
			init() {
				this.tick();
				this._stop = everySecond(() => this.tick());
			},
			tick() {
				const seconds = this.$el.getAttribute(dataKey("time-relative"));
				if (seconds === null) return this.destroy();
				if (seconds !== this._seconds) {
					this._seconds = seconds;
					this._start = Date.now() - toNumber(seconds, 0) * 1e3;
					this._shown = null;
				}
				const elapsed = (Date.now() - this._start) / 1e3;
				const { unit, value } = relativeTimeParts(elapsed);
				const key = `${value} ${unit}`;
				if (this._shown === null) this._shown = key;
				else if (key !== this._shown) {
					this._shown = key;
					this.$el.textContent = formatRelativeTime(elapsed);
				}
			},
			destroy() {
				this._stop?.();
				this._stop = null;
			}
		};
	}
	// resources/js/components/timeline.js
	var timeline_exports = /* @__PURE__ */ __exportAll({ timeline: () => timeline });
	function timeline({ max }) {
		return {
			expanded: false,
			hidden: 0,
			_observer: null,
			init() {
				this.update();
				this.$el.setAttribute(dataKey("timeline-ready"), "");
				this._observer = new MutationObserver((mutations) => {
					if (mutations.some(({ target }) => target === this.$refs.list || target.parentNode === this.$refs.list)) this.update();
				});
				this._observer.observe(this.$refs.list, {
					childList: true,
					attributeFilter: ["hidden"],
					subtree: true
				});
			},
			update() {
				const items = [...this.$refs.list.children];
				this.hidden = this.expanded ? 0 : Math.max(items.length - max, 0);
				items.forEach((item, index) => item.toggleAttribute("hidden", !this.expanded && index >= max));
			},
			expand() {
				const first = this.$refs.list.children[max];
				this.expanded = true;
				this.update();
				if (first) {
					first.tabIndex = -1;
					first.focus();
				}
			},
			destroy() {
				this._observer?.disconnect();
			}
		};
	}
	// resources/js/components/tinymce.js
	var tinymce_exports = /* @__PURE__ */ __exportAll({ tinymce: () => tinymce });
	var GROUPS$1 = {
		text: { toolbar: "bold italic underline strikethrough | removeformat" },
		heading: { toolbar: "blocks" },
		color: { toolbar: "forecolor backcolor" },
		size: { toolbar: "fontsize" },
		script: { toolbar: "subscript superscript" },
		align: { toolbar: "alignleft aligncenter alignright alignjustify" },
		link: {
			plugins: "link autolink",
			toolbar: "link"
		},
		list: {
			plugins: "lists",
			toolbar: "numlist bullist"
		},
		media: {
			plugins: "image media",
			toolbar: "image media"
		},
		table: {
			plugins: "table",
			toolbar: "table"
		},
		quote: { toolbar: "blockquote" },
		code: {
			plugins: "code codesample",
			toolbar: "code codesample"
		}
	};
	function resolveConfig(toolbar) {
		const groups = parseToolbar(toolbar, EDITOR_GROUP_ORDER) ?? EDITOR_GROUP_ORDER;
		if (!groups.length) return {
			plugins: "",
			toolbar: false
		};
		return {
			plugins: groups.map((group) => GROUPS$1[group]?.plugins).filter(Boolean).join(" "),
			toolbar: ["undo redo", ...groups.map((group) => GROUPS$1[group]?.toolbar).filter(Boolean)].join(" | ")
		};
	}
	var LANGUAGES = "https://cdn.jsdelivr.net/npm/tinymce-i18n@26/langs8";
	var CDN = "https://cdn.jsdelivr.net/npm/tinymce@8";
	async function loadLanguage(locale) {
		if (!locale) return null;
		const [language, region] = String(locale).replaceAll("_", "-").split("-");
		if (language.toLowerCase() === "en") return null;
		const candidates = [...new Set([
			region ? `${language.toLowerCase()}-${region.toUpperCase()}` : null,
			language.toLowerCase(),
			`${language.toLowerCase()}-${language.toUpperCase()}`
		].filter(Boolean))];
		for (const name of candidates) try {
			await loadScript(`${LANGUAGES}/${name}.js`);
			return name;
		} catch {}
		return null;
	}
	function tinymce({ options = {}, scripts = [], styles = [], toolbar = null, upload = null, messages = {}, title = null, locale = null } = {}) {
		const _loadable = loadable();
		let editor = null;
		return {
			..._loadable,
			...dataOptions(),
			...editorField(),
			_stopColorScheme: null,
			getEditor() {
				return editor;
			},
			init() {
				this.initField();
				this.load(() => loadRemoteAssets(() => typeof window.tinymce?.init === "function", `${CDN}/tinymce.min.js`, null, {
					scripts,
					styles
				}).then(() => this.mount()));
				this._stopColorScheme = onColorSchemeChange(() => this.remount());
			},
			remount() {
				if (!editor || this.isDestroyed()) return;
				editor.remove();
				editor = null;
				this.mount().catch((e) => this.fail(e));
			},
			applyExternalValue(value) {
				editor?.setContent(value ?? "");
			},
			async mount() {
				if (this.isDestroyed()) return;
				const { plugins, toolbar: buttons } = resolveConfig(toolbar);
				const dark = isDarkMode();
				const extra = mergeOptions(options, this.getDataOptions(this.input));
				const language = await loadLanguage(locale);
				const [created] = await window.tinymce.init({
					...language ? { language } : {},
					target: this.input,
					license_key: "gpl",
					...document.querySelector(`script[src="${CDN}/tinymce.min.js"]`) ? {
						base_url: CDN,
						suffix: ".min"
					} : {},
					menubar: false,
					plugins,
					toolbar: buttons,
					promotion: false,
					branding: false,
					skin: dark ? "oxide-dark" : "oxide",
					content_css: dark ? "dark" : "default",
					...dark ? { content_style: ":root { color-scheme: dark; } html, body { background: transparent; }" } : {},
					...upload?.url ? { images_upload_handler: (blobInfo) => this.uploadImage(blobInfo) } : {},
					convert_urls: false,
					...title ? { iframe_aria_text: title } : {},
					...extra,
					setup: (instance) => {
						instance.on("change input undo redo", () => {
							this.sync(instance.getContent());
						});
						extra.setup?.(instance);
					}
				});
				if (this.isDestroyed()) {
					created?.remove();
					return;
				}
				editor = created;
				editor.iframeElement?.setAttribute("title", title || editor.options?.get?.("iframe_aria_text") || "Rich Text Area");
				this.followLockState((locked) => editor?.mode.set(locked ? "readonly" : "design"));
				this.followFieldAria(() => editor?.iframeElement);
				emit(this.input, "rendered", { editor }, { later: true });
				if (dark !== isDarkMode()) this.remount();
			},
			async uploadImage(blobInfo) {
				const blob = blobInfo.blob();
				const file = new File([blob], blobInfo.filename(), { type: blob.type });
				try {
					return await uploadEditorFile(file, {
						type: "image",
						upload,
						messages
					});
				} catch (e) {
					throw {
						message: reportUploadFailed(this.input ?? this.$root, e, {
							file,
							type: "image",
							messages,
							notify: false
						}),
						remove: true
					};
				}
			},
			destroy() {
				_loadable.destroy.call(this);
				this.stopFollowingField();
				this._stopColorScheme?.();
				editor?.remove();
				editor = null;
			}
		};
	}
	// resources/js/components/tiptap.js
	var tiptap_exports = /* @__PURE__ */ __exportAll({ tiptap: () => tiptap });
	var DEFAULT_TIPTAP_VERSION = "3.30.3";
	var esm = (pkg, version) => {
		return `https://esm.sh/${pkg}@${version}?deps=${["@tiptap/core", "@tiptap/pm"].filter((dep) => dep !== pkg).map((dep) => `${dep}@${version}`).join(",")}`;
	};
	var GROUPS = {
		text: {},
		heading: {},
		color: {
			scripts: (v) => [esm("@tiptap/extension-text-style", v)],
			extensions: ([textStyle]) => [textStyle.TextStyleKit]
		},
		size: {
			scripts: (v) => [esm("@tiptap/extension-text-style", v)],
			extensions: ([textStyle]) => [textStyle.TextStyleKit]
		},
		script: {
			scripts: (v) => [esm("@tiptap/extension-subscript", v), esm("@tiptap/extension-superscript", v)],
			extensions: ([subscript, superscript]) => [subscript.default, superscript.default]
		},
		align: {
			scripts: (v) => [esm("@tiptap/extension-text-align", v)],
			extensions: ([textAlign]) => [textAlign.default.configure({ types: ["heading", "paragraph"] })]
		},
		link: {},
		list: {},
		media: {
			scripts: (v) => [esm("@tiptap/extension-image", v), esm("@tiptap/core", v)],
			extensions: ([image, core]) => [image.default.configure({
				allowBase64: true,
				resize: {
					enabled: true,
					alwaysPreserveAspectRatio: true
				}
			}), core.Node.create({
				name: "video",
				group: "block",
				atom: true,
				draggable: true,
				addAttributes() {
					return {
						src: { default: null },
						width: {
							default: null,
							renderHTML: (attrs) => attrs.width ? { style: `width: ${attrs.width}` } : {}
						}
					};
				},
				parseHTML() {
					return [{ tag: "video" }];
				},
				renderHTML({ HTMLAttributes }) {
					return ["video", core.mergeAttributes({ controls: "" }, HTMLAttributes)];
				},
				addCommands() {
					return { setVideo: (options) => ({ commands }) => commands.insertContent({
						type: this.name,
						attrs: options
					}) };
				}
			})]
		},
		table: {
			scripts: (v) => [esm("@tiptap/extension-table", v)],
			extensions: ([table]) => [table.TableKit]
		},
		quote: {},
		code: {}
	};
	function tiptap({ options = {}, scripts = [], styles = [], toolbar = null, upload = {}, version = null, messages = {}, labelledBy = null } = {}) {
		const _loadable = loadable();
		const resolvedVersion = version || DEFAULT_TIPTAP_VERSION;
		let editor = null;
		const message = (key) => messages[key] ?? { linkUrl: "Link URL" }[key];
		return {
			..._loadable,
			...dataOptions(),
			...editorField(),
			groups: [],
			extraModules: [],
			tick: 0,
			getEditor() {
				return editor;
			},
			init() {
				this.initField();
				const groups = parseToolbar(toolbar, EDITOR_GROUP_ORDER) ?? EDITOR_GROUP_ORDER;
				this.groups = groups;
				this.load(async () => {
					const [{ Editor }, { default: StarterKit }] = await loadRemoteModule([esm("@tiptap/core", resolvedVersion), esm("@tiptap/starter-kit", resolvedVersion)]);
					const extensions = [StarterKit];
					for (const group of groups) {
						const config = GROUPS[group];
						const groupScripts = config?.scripts?.(resolvedVersion);
						if (!groupScripts?.length) continue;
						const mods = await loadRemoteModule(groupScripts);
						for (const extension of config.extensions?.(mods) ?? []) {
							if (!extension || extensions.includes(extension)) continue;
							extensions.push(extension);
						}
					}
					if (scripts.length) this.extraModules = await loadRemoteModule(scripts);
					await loadStyle(styles);
					this.mount(Editor, extensions);
				});
			},
			applyExternalValue(value) {
				editor.commands.setContent(value ?? "", { emitUpdate: false });
			},
			run(command) {
				const chain = editor.chain().focus();
				if (command === "heading1") chain.toggleHeading({ level: 1 });
				else if (command === "heading2") chain.toggleHeading({ level: 2 });
				else if (command === "heading3") chain.toggleHeading({ level: 3 });
				else if (command.startsWith("align")) chain.setTextAlign(command.slice(5).toLowerCase());
				else if (command === "link") {
					const url = window.prompt(message("linkUrl"), editor.getAttributes("link").href ?? "");
					if (url === null) return;
					url.trim() ? chain.setLink({ href: url.trim() }) : chain.unsetLink();
				} else if (command === "image") this.$refs.imageInput?.click();
				else if (command === "video") this.$refs.videoInput?.click();
				else if (command === "table") chain.insertTable({
					rows: 3,
					cols: 3,
					withHeaderRow: true
				});
				else chain[`toggle${command.charAt(0).toUpperCase()}${command.slice(1)}`]?.();
				chain.run();
			},
			handleUpload(file, type) {
				return uploadEditorFile(file, {
					type,
					upload,
					messages
				});
			},
			async insertImage(event) {
				const input = event.target;
				const file = input.files?.[0];
				input.value = "";
				if (!file) return;
				try {
					const src = await this.handleUpload(file, "image");
					if (!editor) return;
					editor.chain().focus().setImage({
						src,
						alt: file.name
					}).run();
				} catch (e) {
					this.uploadFailed(e, file, "image");
				}
			},
			async insertVideo(event) {
				const input = event.target;
				const file = input.files?.[0];
				input.value = "";
				if (!file) return;
				try {
					const src = await this.handleUpload(file, "video");
					if (!editor) return;
					editor.chain().focus().setVideo({ src }).run();
				} catch (e) {
					this.uploadFailed(e, file, "video");
				}
			},
			uploadFailed(error, file, type) {
				reportUploadFailed(this.input ?? this.$root, error, {
					file,
					type,
					messages
				});
			},
			textStyle(attr) {
				this.tick;
				return editor?.getAttributes("textStyle")[attr] ?? null;
			},
			isActive(command) {
				this.tick;
				if (!editor) return false;
				if (command === "heading1") return editor.isActive("heading", { level: 1 });
				if (command === "heading2") return editor.isActive("heading", { level: 2 });
				if (command === "heading3") return editor.isActive("heading", { level: 3 });
				if (command.startsWith("align")) return editor.isActive({ textAlign: command.slice(5).toLowerCase() });
				return editor.isActive(command);
			},
			setColor(value) {
				value ? editor.chain().focus().setColor(value).run() : editor.chain().focus().unsetColor().run();
			},
			setBackgroundColor(value) {
				value ? editor.chain().focus().setBackgroundColor(value).run() : editor.chain().focus().unsetBackgroundColor().run();
			},
			setFontSize(value) {
				value ? editor.chain().focus().setFontSize(value).run() : editor.chain().focus().unsetFontSize().run();
			},
			mount(EditorClass, extensions) {
				if (this.isDestroyed()) return;
				const extra = mergeOptions(options, this.getDataOptions(this.input));
				editor = new EditorClass({
					...mergeOptions({
						element: this.$refs.root,
						content: this.input.value ?? "",
						editorProps: { attributes: {
							class: "tallkit-tiptap-content",
							[dataKey("control")]: "",
							role: "textbox",
							"aria-multiline": "true",
							...labelledBy ? { "aria-labelledby": labelledBy } : {}
						} }
					}, extra),
					extensions: [...extensions, ...extra.extensions ?? []],
					onUpdate: (props) => {
						this.sync(props.editor.isEmpty ? "" : props.editor.getHTML());
						extra.onUpdate?.(props);
					},
					onTransaction: (props) => {
						this.tick++;
						extra.onTransaction?.(props);
					}
				});
				this.followLockState((locked) => {
					if (editor && editor.isEditable === locked) editor.setEditable(!locked);
				}, () => queryData(this.$root, "editor-toolbar"));
				this.followFieldAria(() => editor?.view.dom);
				this.initToolbarKeys();
				emit(this.input, "rendered", { editor }, { later: true });
			},
			pressedState(command) {
				if ([
					"link",
					"image",
					"video",
					"table"
				].includes(command)) return null;
				return this.isActive(command) ? "true" : "false";
			},
			initToolbarKeys() {
				const toolbar = queryData(this.$root, "editor-toolbar");
				if (!toolbar) return;
				const items = () => Array.from(toolbar.querySelectorAll("button")).filter((el) => !el.closest("[popover]") && !el.disabled && isRendered(el));
				const makeCurrent = (current) => {
					items().forEach((el) => el.setAttribute("tabindex", el === current ? "0" : "-1"));
				};
				makeCurrent(items()[0]);
				toolbar.addEventListener("focusin", (event) => {
					if (items().includes(event.target)) makeCurrent(event.target);
				});
				toolbar.addEventListener("keydown", (event) => {
					const list = items();
					const index = list.indexOf(event.target);
					if (index === -1) return;
					const rtl = isRtl(toolbar);
					const step = {
						ArrowRight: rtl ? -1 : 1,
						ArrowLeft: rtl ? 1 : -1
					}[event.key];
					let next = null;
					if (step) next = list[(index + step + list.length) % list.length];
					else if (event.key === "Home") next = list[0];
					else if (event.key === "End") next = list.at(-1);
					if (!next) return;
					event.preventDefault();
					makeCurrent(next);
					next.focus();
				});
			},
			destroy() {
				_loadable.destroy.call(this);
				this.stopFollowingField();
				editor?.destroy();
				editor = null;
			}
		};
	}
	// resources/js/components/toast.js
	var toast_exports = /* @__PURE__ */ __exportAll({ toast: () => toast });
	function toast({ flashed = [], texts = {} } = {}) {
		texts = {
			loading: "Loading...",
			success: "Success!",
			error: "Error!",
			...texts
		};
		let pageVisible = true;
		let userActive = true;
		let idleTimer = null;
		const listeners = [];
		return {
			toasts: [],
			init() {
				const active = window[TOAST_CONTAINER_KEY];
				if (active && active !== this.$el && active.isConnected) {
					console.warn("[tallkit] There is already a <tk:toast> on the page: this one stays inert.");
					flashed.forEach((detail) => sendToastEvent(eventName("toast"), detail));
					return;
				}
				window[TOAST_CONTAINER_KEY] = this.$el;
				bind(this.$el, {
					[`@${eventName("toast")}.document`](e) {
						this.addToast(e.detail);
					},
					[`@${eventName("toast-close")}.document`](e) {
						this.removeToast(e.detail.id);
					}
				});
				window[TOAST_READY_KEY] = true;
				(window[TOAST_QUEUE_KEY] ?? []).forEach(({ event, detail, promise, messages }) => {
					if (promise) this.promise(promise, messages);
					if (event === eventName("toast")) this.addToast(detail);
					if (event === eventName("toast-close")) this.removeToast(detail.id);
				});
				window[TOAST_QUEUE_KEY] = [];
				flashed.forEach((detail) => this.addToast(detail));
				this.initAttentionListeners();
			},
			initAttentionListeners() {
				pageVisible = !document.hidden;
				let ticking = false;
				const resetIdleTimer = () => {
					clearTimeout(idleTimer);
					idleTimer = setTimeout(() => {
						userActive = false;
						this.syncAttention();
					}, 1e4);
				};
				const markActive = () => {
					if (ticking) return;
					ticking = true;
					requestAnimationFrame(() => {
						userActive = true;
						resetIdleTimer();
						this.syncAttention();
						ticking = false;
					});
				};
				const add = (target, event, handler, options) => {
					target.addEventListener(event, handler, options);
					listeners.push(() => target.removeEventListener(event, handler, options));
				};
				add(document, "visibilitychange", () => {
					pageVisible = !document.hidden;
					this.syncAttention();
				});
				[
					"pointermove",
					"pointerdown",
					"keydown",
					"wheel"
				].forEach((event) => {
					add(window, event, markActive, { passive: true });
				});
				resetIdleTimer();
			},
			destroy() {
				listeners.forEach((off) => off());
				clearTimeout(idleTimer);
				if (window[TOAST_CONTAINER_KEY] === this.$el) {
					window[TOAST_CONTAINER_KEY] = null;
					window[TOAST_READY_KEY] = false;
				}
			},
			syncAttention() {
				const shouldRun = pageVisible && userActive;
				this.toasts.forEach((toast) => {
					if (!toast.duration || !toast.attentionAware) return;
					if (shouldRun && toast.pausedByAttention) toast.resume("attention");
					if (!shouldRun && !toast.pausedByAttention) toast.pause("attention");
				});
			},
			addToast(props) {
				const currentToast = props.id ? this.toasts.find((t) => t.id === props.id) : null;
				if (currentToast) {
					if (currentToast.closing) {
						clearTimeout(currentToast.removal);
						Object.assign(currentToast, {
							closing: false,
							visible: true
						});
						this.updateToast(currentToast.id, props);
						currentToast.restart();
						return currentToast;
					}
					return this.updateToast(currentToast.id, props);
				}
				const position = normalizePosition(props.position);
				const maxStack = props.maxStack ?? 5;
				if (maxStack !== false) {
					const sameSlot = this.toasts.filter((t) => t.position === position && !t.closing);
					if (sameSlot.length >= maxStack) {
						const oldest = sameSlot.slice().sort((a, b) => a.createdAt - b.createdAt)[0];
						if (oldest) this.removeToast(oldest.id);
					}
				}
				const toast = createToast(props, position, this);
				this.toasts.push(toast);
				this.announce(toast);
				this.$nextTick(() => {
					toast.visible = true;
					toast.start();
					this.syncAttention();
				});
				return toast;
			},
			updateToast(id, data) {
				const toast = this.toasts.find((t) => t.id === id);
				if (!toast) return;
				const allowed = [
					"title",
					"message",
					"type",
					"size",
					"duration",
					"position",
					"attentionAware",
					"progress",
					"pauseOnHover",
					"swipe",
					"invert",
					"actions"
				];
				for (const key in data) {
					if (!allowed.includes(key) || key === "duration") continue;
					toast[key] = key === "actions" ? normalizeActions(data[key]) : key === "position" ? normalizePosition(data[key]) : data[key];
				}
				if ("title" in data || "message" in data) toast.html = data.html === true;
				toast.resetSwipe();
				if ("title" in data || "message" in data || "type" in data) this.announce(toast);
				if (data.duration !== void 0) {
					toast.duration = resolveDuration(data.duration, toast.title, toast.message, toast.actions?.length > 0);
					toast.restart();
				}
				return toast;
			},
			announce(toast) {
				const text = (value) => toast.html ? new DOMParser().parseFromString(String(value ?? ""), "text/html").body.textContent : String(value ?? "");
				announce([text(toast.title), text(toast.message)].map((part) => part.trim()).filter(Boolean).join(". "), ["error", "warning"].includes(toast.type) ? "assertive" : "polite");
			},
			showContent(el, value, html) {
				if (html) el.innerHTML = value ?? "";
				else el.textContent = value ?? "";
			},
			removeToast(id) {
				const toast = this.toasts.find((t) => t.id === id);
				if (!toast) return;
				const el = queryData(document, "toast-id", id);
				const focusTarget = el?.contains(document.activeElement) ? focusTargetOutside(el) : null;
				toast.stop();
				toast.visible = false;
				toast.closing = true;
				focusTarget?.focus({ preventScroll: true });
				toast.removal = setTimeout(() => {
					this.toasts = this.toasts.filter((t) => t !== toast);
				}, 300);
			},
			getToastsByPosition(position) {
				return this.toasts.filter((t) => t.position === position);
			},
			notify(props) {
				return this.addToast(props);
			},
			success(message, props = {}) {
				return this.notify({
					title: message,
					type: "success",
					...props
				});
			},
			error(message, props = {}) {
				return this.notify({
					title: message,
					type: "error",
					...props
				});
			},
			info(message, props = {}) {
				return this.notify({
					title: message,
					type: "info",
					...props
				});
			},
			warning(message, props = {}) {
				return this.notify({
					title: message,
					type: "warning",
					...props
				});
			},
			loading(message, props = {}) {
				return this.notify({
					title: message,
					type: "loading",
					duration: false,
					progress: false,
					swipe: false,
					...props
				});
			},
			group(props, key) {
				const existing = this.toasts.find((t) => t.groupKey === key && !t.closing);
				if (existing) {
					existing.count = (existing.count || 1) + 1;
					existing.meta = {
						...existing.meta || {},
						count: existing.count
					};
					existing.resetSwipe();
					existing.restart();
					this.announce(existing);
					return existing;
				}
				return this.addToast({
					...props,
					groupKey: key,
					count: 1,
					meta: { count: 1 }
				});
			},
			promise(promise, messages = {}) {
				const toast = this.loading(messages.loading ?? texts.loading);
				const resolveMessage = (msg, data) => typeof msg === "function" ? msg(data) : msg;
				promise.then((data) => {
					if (!this.toasts.find((t) => t.id === toast.id)) return;
					this.updateToast(toast.id, {
						title: resolveMessage(messages.success, data) ?? texts.success,
						type: "success",
						duration: readingDuration(resolveMessage(messages.success, data)),
						progress: true,
						swipe: true
					});
				}).catch((error) => {
					if (!this.toasts.find((t) => t.id === toast.id)) return;
					this.updateToast(toast.id, {
						title: resolveMessage(messages.error, error) ?? texts.error,
						type: "error",
						duration: readingDuration(resolveMessage(messages.error, error)) * 1.3,
						progress: true,
						swipe: true
					});
				});
				return promise;
			},
			queue(props, max = 3) {
				const visible = this.toasts.filter((t) => t.visible);
				if (visible.length >= max) {
					const oldest = visible.slice().sort((a, b) => a.createdAt - b.createdAt)[0];
					this.removeToast(oldest.id);
				}
				return this.addToast(props);
			},
			dedupe(props, windowMs = 2e3) {
				const now = Date.now();
				const exists = this.toasts.find((t) => !t.closing && t.title === props.title && t.type === props.type && now - t.createdAt < windowMs);
				if (exists) return exists;
				return this.addToast(props);
			}
		};
	}
	function createToast(props, position, manager) {
		const duration = resolveDuration(props.duration, props.title, props.message, props.actions?.length > 0);
		return window.Alpine.reactive({
			createdAt: Date.now(),
			...props,
			id: props.id ?? randomId("toast"),
			duration,
			position,
			html: props.html === true,
			attentionAware: props.attentionAware ?? true,
			progress: props.progress ?? true,
			pauseOnHover: props.pauseOnHover ?? true,
			swipe: props.swipe ?? true,
			actions: normalizeActions(props.actions),
			visible: false,
			...toastCountdown(duration, manager),
			...toastSwipe(manager)
		});
	}
	var PAUSED_BY = {
		hover: "pausedByHover",
		focus: "pausedByFocus",
		attention: "pausedByAttention"
	};
	function toastCountdown(duration, manager) {
		let remaining = duration;
		let startedAt = 0;
		let pausedAt = null;
		let timer = null;
		let animation = null;
		const bar = (id) => queryData(document, "toast-id", id)?.querySelector(dataSelector("toast-progress"));
		return {
			total: duration,
			pausedByHover: false,
			pausedByFocus: false,
			pausedByAttention: false,
			start() {
				if (!this.duration) return;
				startedAt = performance.now();
				timer = setTimeout(() => manager.removeToast(this.id), remaining);
				if (animation?.playState === "paused") {
					animation.play();
					return;
				}
				animation = bar(this.id)?.animate?.([{ transform: `scaleX(${remaining / this.total})` }, { transform: "scaleX(0)" }], {
					duration: remaining,
					easing: "linear",
					fill: "forwards"
				}) ?? null;
			},
			pause(reason = "attention") {
				this[PAUSED_BY[reason] ?? PAUSED_BY.attention] = true;
				if (!this.duration || pausedAt) return;
				pausedAt = performance.now();
				if (timer) remaining = Math.max(remaining - (pausedAt - startedAt), 0);
				this.stop();
			},
			resume(reason = "attention") {
				this[PAUSED_BY[reason] ?? PAUSED_BY.attention] = false;
				if (this.pausedByHover || this.pausedByFocus || this.pausedByAttention) return;
				if (!pausedAt) return;
				pausedAt = null;
				this.start();
			},
			stop() {
				clearTimeout(timer);
				timer = null;
				animation?.pause();
			},
			restart() {
				this.stop();
				animation?.cancel();
				animation = null;
				pausedAt = null;
				remaining = this.total = this.duration;
				if (!this.visible || !this.duration) return;
				this.start();
				if (this.pausedByHover) this.pause("hover");
				if (this.pausedByFocus) this.pause("focus");
				if (this.pausedByAttention) this.pause("attention");
				manager.syncAttention();
			}
		};
	}
	function toastSwipe(manager) {
		return {
			swiping: false,
			startX: 0,
			startY: 0,
			currentX: 0,
			currentY: 0,
			lockDirection: null,
			onPointerDown(e) {
				if (!this.swipe) return;
				this.swiping = true;
				this.startX = e.clientX;
				this.startY = e.clientY;
				this.lockDirection = null;
			},
			onPointerMove(e) {
				if (!this.swipe || !this.swiping) return;
				this.currentX = e.clientX - this.startX;
				this.currentY = e.clientY - this.startY;
				if (!this.lockDirection && Math.max(Math.abs(this.currentX), Math.abs(this.currentY)) > 4) {
					this.lockDirection = Math.abs(this.currentX) > Math.abs(this.currentY) ? "x" : "y";
					if (this.lockDirection === "x") e.currentTarget.setPointerCapture?.(e.pointerId);
				}
				if (this.lockDirection === "x") e.preventDefault();
			},
			onPointerCancel() {
				this.resetSwipe();
			},
			onPointerUp(e) {
				if (!this.swipe) return;
				this.swiping = false;
				if (this.lockDirection !== "x") {
					this.resetSwipe();
					return;
				}
				const threshold = e.currentTarget.offsetWidth * .4;
				if (Math.abs(this.currentX) > threshold) manager.removeToast(this.id);
				else this.resetSwipe();
			},
			resetSwipe() {
				this.swiping = false;
				this.currentX = 0;
				this.currentY = 0;
				this.lockDirection = null;
			}
		};
	}
	function normalizeActions(actions) {
		return (actions ?? []).map((action) => ({
			loading: false,
			...action,
			href: safeUrl(action.href),
			run() {
				let result;
				if (this.onClick) result = this.onClick();
				else if (this.method) {
					const component = window.Livewire?.find(this.component);
					if (!component) {
						console.warn(`[tallkit] Toast action "${this.label}" could not find Livewire component "${this.component}" to call "${this.method}".`, this);
						return;
					}
					result = component.call(this.method, ...normalizeParams(this.params));
				} else if (this.event) {
					window.Livewire?.dispatch(this.event, this.params ?? {});
					return;
				} else {
					console.warn(`[tallkit] Toast action "${this.label}" has no onClick, method, event, or href handler.`, this);
					return;
				}
				if (result instanceof Promise) {
					this.loading = true;
					result.finally(() => {
						this.loading = false;
					});
				}
			}
		}));
	}
	function normalizeParams(params) {
		if (params == null) return [];
		return Array.isArray(params) ? params : Object.values(params);
	}
	function resolveDuration(duration, title, message, hasActions = false) {
		if (duration === false) return null;
		if (duration === true) return readingDuration(title, message);
		if (duration == null) return hasActions ? null : readingDuration(title, message);
		return toMilliseconds(duration, readingDuration(title, message));
	}
	function normalizePosition(position) {
		position ??= "bottom-right";
		if (position === "top") return "top-right";
		if (position === "bottom") return "bottom-right";
		return position;
	}
	// resources/js/components/toc.js
	var toc_exports = /* @__PURE__ */ __exportAll({ toc: () => toc });
	function scrollerOf(el) {
		for (let node = el.parentElement; node && node !== document.body && node !== document.documentElement; node = node.parentElement) if (node.scrollHeight > node.clientHeight && /auto|scroll|overlay/.test(getComputedStyle(node).overflowY)) return node;
		return window;
	}
	function viewOf(scroller) {
		if (scroller === window) {
			const html = document.documentElement;
			return {
				top: 0,
				bottom: window.innerHeight,
				padding: parseFloat(getComputedStyle(html).scrollPaddingTop) || 0,
				scrolls: html.scrollHeight > window.innerHeight + 1,
				atStart: window.scrollY <= 0,
				atEnd: window.scrollY + window.innerHeight >= html.scrollHeight - 1
			};
		}
		const top = scroller.getBoundingClientRect().top + scroller.clientTop;
		return {
			top,
			bottom: top + scroller.clientHeight,
			padding: parseFloat(getComputedStyle(scroller).scrollPaddingTop) || 0,
			scrolls: true,
			atStart: scroller.scrollTop <= 0,
			atEnd: scroller.scrollTop + scroller.clientHeight >= scroller.scrollHeight - 1
		};
	}
	function marginOf(el) {
		return parseFloat(getComputedStyle(el).scrollMarginTop) || 0;
	}
	function toc({ target = "main", levels = [2, 3] } = {}) {
		return {
			items: [],
			current: null,
			_observed: null,
			_headings: [],
			_key: "",
			_frame: null,
			_buildFrame: null,
			_locked: false,
			_lockTimeout: null,
			_observer: null,
			_onScroll: null,
			_onScrollEnd: null,
			_stopNavigated: null,
			init() {
				this._onScroll = () => this.schedule();
				this._onScrollEnd = () => this.unlock();
				document.addEventListener("scroll", this._onScroll, {
					capture: true,
					passive: true
				});
				document.addEventListener("scrollend", this._onScrollEnd, {
					capture: true,
					passive: true
				});
				this._stopNavigated = onLivewireNavigated(() => this.build());
				window.addEventListener("resize", this._onScroll, { passive: true });
				this.build();
			},
			destroy() {
				document.removeEventListener("scroll", this._onScroll, { capture: true });
				document.removeEventListener("scrollend", this._onScrollEnd, { capture: true });
				this._stopNavigated?.();
				window.removeEventListener("resize", this._onScroll);
				this._observer?.disconnect();
				cancelAnimationFrame(this._frame);
				cancelAnimationFrame(this._buildFrame);
				clearTimeout(this._lockTimeout);
			},
			build() {
				const root = target && document.querySelector(target) || document;
				const observed = root === document ? document.body : root;
				if (observed !== this._observed) {
					this._observed = observed;
					this.observe(observed);
				}
				const selector = levels.map((level) => `h${level}[id]`).join(", ");
				const skipped = (el) => {
					const skip = el.closest("[data-toc-skip]");
					return skip !== null && skip !== root && root.contains(skip);
				};
				this._headings = Array.from(root.querySelectorAll(selector)).filter((el) => el.id !== "" && !skipped(el) && !this.$root.contains(el));
				const items = this._headings.map((el) => {
					const level = Number(el.tagName.slice(1));
					const copy = el.cloneNode(true);
					copy.querySelector(`a[href="#${CSS.escape(el.id)}"]`)?.remove();
					return {
						id: el.id,
						label: (el.dataset.tocLabel?.trim() || copy.textContent).replace(/\s+/g, " ").trim(),
						level,
						depth: levels.indexOf(level)
					};
				});
				const key = JSON.stringify(items);
				if (key !== this._key) {
					this._key = key;
					this.items = items;
				}
				this.spy();
			},
			observe(el) {
				this._observer?.disconnect();
				this._observer = new MutationObserver((records) => {
					if (records.every((record) => this.$root.contains(record.target))) return;
					cancelAnimationFrame(this._buildFrame);
					this._buildFrame = requestAnimationFrame(() => this.build());
				});
				this._observer.observe(el, {
					subtree: true,
					childList: true,
					characterData: true,
					attributeFilter: [
						"id",
						"data-toc-label",
						"data-toc-skip"
					]
				});
			},
			schedule() {
				if (this._frame) return;
				this._frame = requestAnimationFrame(() => {
					this._frame = null;
					this.spy();
				});
			},
			spy() {
				if (this._locked) return;
				const headings = this._headings.filter((el) => el.isConnected && el.getClientRects().length);
				if (!headings.length) {
					this.select(null);
					return;
				}
				const view = viewOf(scrollerOf(headings[0]));
				let current = headings[0];
				for (const el of headings) {
					if (el.getBoundingClientRect().top - view.top > view.padding + marginOf(el) + 1) break;
					current = el;
				}
				if (view.scrolls && !view.atStart && view.atEnd) {
					const visible = headings.filter((el) => {
						const top = el.getBoundingClientRect().top;
						return top >= view.top && top < view.bottom;
					});
					if (visible.length) current = visible.at(-1);
				}
				this.select(current.id);
			},
			select(id) {
				if (this.current === id) return;
				this.current = id;
				emit(this.$root, "changed", { id }, { later: true });
			},
			go(event, id) {
				if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
				const heading = this._headings.find((el) => el.id === id);
				if (!heading?.isConnected) return;
				event.preventDefault();
				this.lock();
				this.select(id);
				const behavior = prefersReducedMotion() ? "auto" : "smooth";
				const scroller = scrollerOf(heading);
				if (scroller === window) heading.scrollIntoView({
					behavior,
					block: "start"
				});
				else {
					const view = viewOf(scroller);
					scroller.scrollTo({
						top: scroller.scrollTop + heading.getBoundingClientRect().top - view.top - view.padding - marginOf(heading),
						behavior
					});
				}
				history.replaceState(history.state, "", `#${encodeURIComponent(id)}`);
				if (!heading.hasAttribute("tabindex")) heading.setAttribute("tabindex", "-1");
				heading.focus({ preventScroll: true });
			},
			lock() {
				this._locked = true;
				clearTimeout(this._lockTimeout);
				this._lockTimeout = setTimeout(() => this.unlock(), 1e3);
			},
			unlock() {
				if (!this._locked) return;
				this._locked = false;
				clearTimeout(this._lockTimeout);
			}
		};
	}
	// resources/js/components/toggle.js
	var toggle_exports = /* @__PURE__ */ __exportAll({ toggle: () => toggle });
	function toggle({ action = null, model = null, delay = null, minDuration = null } = {}) {
		return {
			blocking: false,
			busy: false,
			busyShownAt: null,
			delayTimeout: null,
			minDurationTimeout: null,
			_stopCommits: null,
			init() {
				const input = this.$root.querySelector("input[type=\"checkbox\"]");
				if (hasLivewire()) this.watchLivewireCommits();
				bind(input, {
					[":aria-busy"]: () => this.blocking ? "true" : null,
					[":aria-disabled"]: () => this.blocking && !input.disabled ? "true" : null,
					["@click"](event) {
						if (this.blocking) event.preventDefault();
					}
				});
			},
			watchLivewireCommits() {
				this._stopCommits = onLivewireCommit(({ component, commit, succeed, fail }) => {
					if (component?.el !== this.$el && !component?.el?.contains(this.$el)) return;
					const matchesAction = action && commit?.calls?.some((call) => call.method === action);
					const matchesModel = model && Object.prototype.hasOwnProperty.call(commit?.updates ?? {}, model);
					if (!matchesAction && !matchesModel) return;
					clearTimeout(this.delayTimeout);
					clearTimeout(this.minDurationTimeout);
					this.blocking = true;
					this.delayTimeout = startTimeout(() => {
						this.busy = true;
						this.busyShownAt = Date.now();
					}, delay, 150);
					const stop = () => {
						this.blocking = false;
						clearTimeout(this.delayTimeout);
						if (!this.busy) return;
						const remaining = toMilliseconds(minDuration, 700) - (Date.now() - this.busyShownAt);
						if (remaining > 0) this.minDurationTimeout = startTimeout(() => {
							this.busy = false;
						}, remaining);
						else this.busy = false;
					};
					succeed(stop);
					fail(stop);
				});
			},
			destroy() {
				clearTimeout(this.delayTimeout);
				clearTimeout(this.minDurationTimeout);
				this._stopCommits?.();
			}
		};
	}
	// resources/js/components/tree.js
	var tree_exports = /* @__PURE__ */ __exportAll({ tree: () => tree });
	var ITEM = "[role=treeitem]";
	function tree({ value = null, checkable = false, selectable = false, expanded = false, persist = null } = {}) {
		const storage = browserStorage("local");
		const persistKey = persist ? storageKey("tree", persist) : null;
		const _bindableField = bindableField({
			key: "tree-field",
			serialize() {
				return checkable ? (this.value ?? []).join(",") : this.value ?? null;
			},
			deserialize(raw) {
				if (!checkable) return raw === null || raw === void 0 || raw === "" ? null : String(raw);
				if (Array.isArray(raw)) return raw.map(String);
				return raw ? String(raw).split(",").filter(Boolean) : [];
			},
			toWire: checkable ? function() {
				return [...this.value ?? []];
			} : null
		});
		return {
			..._bindableField,
			tree: null,
			value: checkable ? value ?? [] : value,
			typed: "",
			_typedTimeout: null,
			_observer: null,
			_stopMorphHook: null,
			_stopLabelFocus: null,
			init() {
				_bindableField.init.call(this);
				this.tree = this.$root.querySelector("[role=tree]");
				if (!this.tree) return;
				const stored = persistKey ? storage.get(persistKey) : null;
				if (Array.isArray(stored)) this.parents().forEach((item) => this.setExpanded(item, stored.includes(this.itemValue(item)), false));
				else if (expanded) this.parents().forEach((item) => this.setExpanded(item, true, false));
				if (selectable && this.value !== null && this.value !== void 0) this.reveal(this.find(this.value));
				this.sync();
				this.$watch("value", () => this.sync());
				const own = (el) => el?.closest?.("[role=tree]") === this.tree;
				this._stopMorphHook = [keepAttributesInside(this.tree, (el) => el.getAttribute("role") === "treeitem" && own(el), (el, toEl) => [
					...toEl.hasAttribute("aria-expanded") ? ["aria-expanded"] : [],
					"aria-checked",
					"aria-selected",
					"tabindex"
				]), onSubtreeMorph(this.tree, ({ el, toEl }) => {
					if (el.getAttribute("role") === "group" && own(el)) toEl.hidden = el.hidden;
				})];
				this._observer = new MutationObserver(() => this.sync());
				this._observer.observe(this.tree, {
					childList: true,
					subtree: true
				});
				this._stopLabelFocus = focusOnLabelClick(this.tree, () => this.focusItem(this.visibleItems().find((item) => item.getAttribute("tabindex") === "0")));
				this.tree.addEventListener("keydown", (event) => this.onKeydown(event));
				this.tree.addEventListener("click", (event) => this.onClick(event));
				this.tree.addEventListener("focusin", (event) => {
					const item = event.target.closest(ITEM);
					if (item && own(item)) this.setCurrent(item);
				});
			},
			destroy() {
				this._observer?.disconnect();
				this._stopMorphHook?.forEach((stop) => stop());
				this._stopLabelFocus?.();
				clearTimeout(this._typedTimeout);
			},
			items() {
				return Array.from(this.tree.querySelectorAll(ITEM));
			},
			parents() {
				return this.items().filter((item) => this.isParent(item));
			},
			visibleItems() {
				return this.items().filter((item) => !item.parentElement.closest("[role=group][hidden]"));
			},
			find(value) {
				return this.items().find((item) => this.itemValue(item) === String(value)) ?? null;
			},
			reveal(item) {
				for (let parent = item && this.parentItem(item); parent; parent = this.parentItem(parent)) this.setExpanded(parent, true, false);
			},
			itemValue(item) {
				return item.getAttribute(dataKey("tree-item")) ?? "";
			},
			isParent(item) {
				return item.hasAttribute("aria-expanded");
			},
			isExpanded(item) {
				return item.getAttribute("aria-expanded") === "true";
			},
			isDisabled(item) {
				const disabled = item.closest("[aria-disabled=true]");
				return !!disabled && this.tree.contains(disabled);
			},
			group(item) {
				return item.querySelector(":scope > [role=group]");
			},
			children(item) {
				const group = item ? this.group(item) : this.tree;
				return group ? Array.from(group.querySelectorAll(`:scope > ${ITEM}`)) : [];
			},
			parentItem(item) {
				const parent = item.parentElement.closest(ITEM);
				return parent && this.tree.contains(parent) ? parent : null;
			},
			setExpanded(item, open, notify = true) {
				if (!this.isParent(item) || this.isExpanded(item) === open) return;
				item.setAttribute("aria-expanded", String(open));
				const group = this.group(item);
				if (group) group.hidden = !open;
				if (!notify) return;
				if (persistKey) storage.set(persistKey, this.parents().filter((parent) => this.isExpanded(parent)).map((parent) => this.itemValue(parent)));
				emit(this.$root, "toggled", {
					value: this.itemValue(item),
					expanded: open
				});
			},
			toggle(item) {
				this.setExpanded(item, !this.isExpanded(item));
			},
			setCurrent(item) {
				this.items().forEach((other) => {
					const tabindex = other === item ? "0" : "-1";
					if (other.getAttribute("tabindex") !== tabindex) other.setAttribute("tabindex", tabindex);
				});
			},
			focusItem(item) {
				if (!item) return;
				this.setCurrent(item);
				item.focus();
			},
			syncChecks() {
				const checked = new Set(this.value ?? []);
				const counts = /* @__PURE__ */ new Map();
				this.items().reverse().forEach((item) => {
					let total = 0;
					let on = 0;
					if (this.isParent(item) && this.children(item).length) this.children(item).forEach((child) => {
						const count = counts.get(child);
						total += count.total;
						on += count.on;
					});
					else {
						total = 1;
						on = checked.has(this.itemValue(item)) ? 1 : 0;
					}
					counts.set(item, {
						total,
						on
					});
					const state = on === 0 ? "false" : on === total ? "true" : "mixed";
					if (item.getAttribute("aria-checked") !== state) item.setAttribute("aria-checked", state);
				});
			},
			syncSelection() {
				const selected = this.value === null || this.value === void 0 ? null : String(this.value);
				this.items().forEach((item) => {
					const state = String(this.itemValue(item) === selected);
					if (item.getAttribute("aria-selected") !== state) item.setAttribute("aria-selected", state);
				});
			},
			sync() {
				if (checkable) this.syncChecks();
				if (selectable) this.syncSelection();
				const items = this.visibleItems();
				if (!items.find((item) => item.getAttribute("tabindex") === "0")) this.setCurrent(items.find((item) => item.getAttribute("aria-selected") === "true") ?? items.find((item) => item.getAttribute("aria-checked") === "true") ?? items[0]);
			},
			leaves(item) {
				if (!this.isParent(item) || !this.children(item).length) return [item];
				return Array.from(item.querySelectorAll(ITEM)).filter((leaf) => !this.isParent(leaf) || !this.children(leaf).length);
			},
			check(item) {
				if (this.isDisabled(item)) return;
				const enabled = this.leaves(item).filter((leaf) => !this.isDisabled(leaf)).map((leaf) => this.itemValue(leaf));
				if (!enabled.length) return;
				const current = new Set(this.value ?? []);
				const on = enabled.every((leaf) => current.has(leaf));
				enabled.forEach((leaf) => on ? current.delete(leaf) : current.add(leaf));
				this.value = [...current];
				emit(this.$root, "checked", { value: [...this.value] });
			},
			select(item) {
				if (this.isDisabled(item)) return;
				this.value = this.itemValue(item);
				emit(this.$root, "selected", { value: this.value });
			},
			activate(item) {
				if (checkable) this.check(item);
				else if (selectable) this.select(item);
				else this.toggle(item);
			},
			onClick(event) {
				const item = event.target.closest(ITEM);
				if (!item || !this.tree.contains(item)) return;
				this.focusItem(item);
				if (event.target.closest(dataSelector("tree-toggle"))?.closest(ITEM) === item) {
					this.toggle(item);
					return;
				}
				this.activate(item);
			},
			onKeydown(event) {
				const item = event.target.closest(ITEM);
				if (!item || event.target !== item || event.altKey || event.ctrlKey || event.metaKey) return;
				const items = this.visibleItems();
				const index = items.indexOf(item);
				const rtl = isRtl(this.$root);
				const handled = {
					ArrowDown: () => this.focusItem(items[index + 1]),
					ArrowUp: () => this.focusItem(items[index - 1]),
					Home: () => this.focusItem(items[0]),
					End: () => this.focusItem(items[items.length - 1]),
					out: () => {
						if (!this.isParent(item)) return;
						if (this.isExpanded(item)) this.focusItem(this.children(item)[0]);
						else this.setExpanded(item, true);
					},
					in: () => {
						if (this.isParent(item) && this.isExpanded(item)) this.setExpanded(item, false);
						else this.focusItem(this.parentItem(item));
					},
					Enter: () => this.activate(item),
					" ": () => this.activate(item),
					"*": () => this.children(this.parentItem(item)).forEach((sibling) => this.setExpanded(sibling, true))
				}[{
					ArrowRight: rtl ? "in" : "out",
					ArrowLeft: rtl ? "out" : "in"
				}[event.key] ?? event.key];
				if (handled) {
					event.preventDefault();
					handled();
					return;
				}
				if (event.key.length === 1 && event.key.trim()) this.typeAhead(event.key, items, item);
			},
			typeAhead(key, items, item) {
				clearTimeout(this._typedTimeout);
				this.typed += key.toLowerCase();
				this._typedTimeout = setTimeout(() => this.typed = "", 500);
				const search = [...this.typed].every((char) => char === this.typed[0]) ? this.typed[0] : this.typed;
				const start = items.indexOf(item);
				const from = search.length === 1 ? start + 1 : start;
				const ordered = [...items.slice(from), ...items.slice(0, from)];
				const label = (el) => el.querySelector(`:scope > * > ${dataSelector("tree-label")}`)?.textContent.trim().toLowerCase() ?? "";
				this.focusItem(ordered.find((el) => label(el).startsWith(search)));
			}
		};
	}
	// resources/js/components/upload.js
	var upload_exports = /* @__PURE__ */ __exportAll({ upload: () => upload });
	var PREVIEWABLE_TYPES = [
		"image",
		"video",
		"audio",
		"pdf"
	];
	var UPLOAD_ACTIONS = [
		"_startUpload",
		"_finishUpload",
		"_uploadErrored"
	];
	var uploadingForms = /* @__PURE__ */ new WeakMap();
	var guardingUploads = false;
	function guardUploads() {
		if (guardingUploads) return;
		guardingUploads = true;
		document.addEventListener("submit", (event) => {
			if (!uploadingForms.get(event.target)?.size) return;
			event.preventDefault();
			event.stopImmediatePropagation();
		}, true);
	}
	function setUploading(form, owner, active) {
		const owners = uploadingForms.get(form) ?? /* @__PURE__ */ new Set();
		uploadingForms.set(form, owners);
		active ? owners.add(owner) : owners.delete(owner);
		const busy = owners.size > 0;
		const mark = dataKey("uploading");
		for (const button of form.elements) {
			if (!button.matches(`button[type=submit]${dataSelector("button-loading")}`)) continue;
			if (busy && !button.disabled) {
				button.disabled = true;
				button.setAttribute(mark, "");
				button._tallkitUploading = onElementMorph(button, ({ toEl }) => {
					toEl.setAttribute("disabled", "");
					toEl.setAttribute(mark, "");
				});
			} else if (!busy && button.hasAttribute(mark)) {
				button.disabled = false;
				button.removeAttribute(mark);
				button._tallkitUploading?.();
				delete button._tallkitUploading;
			}
		}
	}
	var draggingFiles = (event) => !!event?.dataTransfer?.types?.includes("Files");
	function droppedFiles(event) {
		const items = Array.from(event.dataTransfer?.items ?? []).filter((item) => item.kind === "file");
		if (!items.length) return Array.from(event.dataTransfer?.files ?? []);
		return items.filter((item) => !item.webkitGetAsEntry?.()?.isDirectory).map((item) => item.getAsFile()).filter(Boolean);
	}
	function upload({ wireModel = false, multiple = false, droppable = true, maxSize = null, maxSizes = {}, maxFiles = null, sortable = false, invalid = false, files = [], tooLargeMessage = "The file may not be larger than :size.", invalidTypeMessage = "This file type is not allowed.", tooManyFilesMessage = "Too many files selected.", uploadFailedMessage = "The file could not be uploaded.", movedMessage = "Moved to position :position of :total.", addedMessage = ":name added.", removedMessage = ":name removed.", sortHint = "Drag, or press Alt and an arrow key, to move it.", sortHintId = null, previewName = null, fileTypes = {} } = {}) {
		const fromServer = (file) => ({
			id: file.id ?? randomId("upload-file"),
			raw: null,
			name: file.name ?? "",
			size: file.size ?? 0,
			url: file.url ?? null,
			value: file.value ?? null,
			type: file.type ?? "unknown",
			status: file.status ?? "done",
			progress: file.progress ?? 100,
			error: null,
			clientError: false,
			tmpFilename: file.tmpFilename ?? null,
			previewLoaded: false,
			previewFailed: false
		});
		return {
			dragOver: false,
			dragIndex: null,
			dragOverIndex: null,
			sortable,
			previewId: null,
			sortHint,
			sortHintId,
			files: files.map(fromServer),
			queue: [],
			batchIds: [],
			activeId: null,
			needsValueSync: false,
			_root: null,
			_stopCommits: null,
			_stopActions: null,
			_failedId: null,
			_requiredEffect: null,
			_uploadingEffect: null,
			_releaseForm: null,
			wired() {
				return !!(this.$wire && wireModel);
			},
			multiple() {
				return this.$refs.fileInput?.multiple ?? multiple;
			},
			accept() {
				return this.$refs.fileInput?.accept || null;
			},
			activeFiles() {
				return this.files.filter((file) => file.status === "uploading" || file.status === "queued");
			},
			hasPendingUploads() {
				return this.activeFiles().length > 0;
			},
			aggregateProgress() {
				if (!this.batchIds.length) return 100;
				const total = this.batchIds.reduce((sum, id) => {
					const file = this.find(id);
					if (!file || file.status === "done" || file.status === "error" || file.status === "cancelled") return sum + 100;
					return sum + file.progress;
				}, 0);
				return Math.round(total / this.batchIds.length);
			},
			hasFiles() {
				return this.files.some((file) => file.status !== "error" && file.status !== "cancelled");
			},
			hasError() {
				return this.files.some((file) => file.status === "error");
			},
			isInvalid() {
				return invalid || this.hasError();
			},
			previewFile() {
				return this.find(this.previewId);
			},
			init() {
				this._root = this.$root;
				bind(this.$refs.fileInput, { ["@change"](e) {
					const target = e.target;
					const picked = Array.from(target.files ?? []);
					if (this.wired()) target.value = "";
					this.addFiles(picked);
				} });
				const input = this.$refs.fileInput;
				if (input?.required) this._requiredEffect = window.Alpine.effect(() => {
					input.required = !this.files.some((file) => file.status === "done");
				});
				if (input?.form) {
					const form = input.form;
					guardUploads();
					this._uploadingEffect = window.Alpine.effect(() => setUploading(form, this._root, this.hasPendingUploads()));
					this._releaseForm = () => setUploading(form, this._root, false);
				}
				if (this.wired()) {
					this._stopCommits = onLivewireCommit(({ component, succeed }) => {
						if (!component?.el?.contains(this.$root)) return;
						succeed(() => this.$nextTick(() => this.syncFromServer()));
					});
					this._stopActions = window.Livewire?.interceptAction?.(({ action, onError, onFailure }) => {
						if (action.component?.id !== this.$wire.$id || !UPLOAD_ACTIONS.includes(action.name)) return;
						if (action.params?.[0] !== wireModel) return;
						const fail = () => this.failUpload(this.activeId);
						onFailure(fail);
						onError(fail);
					});
				}
				if (!this.wired() && this.$refs.fileInput?.form) {
					const initial = this.files.map((file) => ({ ...file }));
					onFormReset(this.$root, this.$refs.fileInput.form, () => {
						this.files.forEach((file) => this.revoke(file));
						this.queue = [];
						this.batchIds = [];
						this.activeId = null;
						this.previewId = null;
						this.files = initial.map((file) => ({ ...file }));
						this.syncInput();
					});
				}
				if (!droppable) return;
				bind(queryData(this.$root, "upload-dropzone"), {
					["@dragover.prevent"](e) {
						if (this.dragIndex !== null || !draggingFiles(e) || this.$refs.fileInput?.matches(":disabled")) return;
						this.dragOver = true;
					},
					["@dragleave.prevent"](e) {
						if (e.currentTarget && e.currentTarget.contains(e.relatedTarget)) return;
						this.dragOver = false;
					},
					["@drop.prevent"](e) {
						this.dragOver = false;
						this.addFiles(droppedFiles(e));
					}
				});
			},
			destroy() {
				this.files.forEach((file) => this.revoke(file));
				this._stopCommits?.();
				this._stopActions?.();
				if (this._requiredEffect) window.Alpine.release(this._requiredEffect);
				if (this._uploadingEffect) window.Alpine.release(this._uploadingEffect);
				this._releaseForm?.();
			},
			syncInput() {
				if (this.wired() || !this.$refs.fileInput) return;
				try {
					const transfer = new DataTransfer();
					this.files.filter((file) => file.raw && file.status !== "error").forEach((file) => transfer.items.add(file.raw));
					this.$refs.fileInput.files = transfer.files;
				} catch {}
			},
			syncFromServer() {
				if (!this.wired() || this.activeId || this.hasPendingUploads()) return;
				const server = [].concat(this.$wire.get(wireModel) ?? []).filter((value) => value !== null && value !== "");
				const shown = this.files.filter((file) => file.status === "done");
				const holds = (file, value) => file.value !== null && file.value === value || !!file.tmpFilename && typeof value === "string" && value.endsWith(`:${file.tmpFilename}`);
				if (server.length === shown.length && server.every((value) => shown.some((file) => holds(file, value)))) return;
				let state = this._root.nextElementSibling;
				while (state && !state.matches(dataSelector("upload-state"))) state = state.nextElementSibling;
				if (!state) return;
				try {
					const next = JSON.parse(state.textContent || "[]").map((file) => {
						const entry = fromServer(file);
						const before = entry.tmpFilename && this.files.find((shown) => shown.tmpFilename === entry.tmpFilename);
						if (before && !entry.url && before.url) {
							entry.url = before.url;
							entry.raw = before.raw;
							before.url = null;
						}
						return entry;
					});
					this.files.forEach((file) => this.revoke(file));
					this.files = next;
				} catch {}
			},
			selectFile() {
				this.$refs.fileInput.click();
			},
			viewFile(id) {
				this.previewId = id;
				if (!this.previewFile()) {
					this.previewId = null;
					return;
				}
				if (previewName && PREVIEWABLE_TYPES.includes(this.previewFile().type) && !this.previewFile().previewFailed) {
					this.$dispatch(eventName("modal-show"), { name: previewName });
					return;
				}
				this.openFile();
			},
			openFile() {
				const url = this.previewFile()?.url;
				if (!url) return;
				window.open(url, "_blank", "noopener");
			},
			addFiles(fileList) {
				if (!fileList?.length || this.$refs.fileInput?.matches(":disabled")) return;
				if (!this.multiple()) {
					const error = this.validate(fileList[0]);
					if (error) {
						this.files = this.files.filter((file) => !file.clientError);
						this.files.push(this.createFileEntry(fileList[0], error));
						this.syncInput();
						this.syncFieldError();
						return;
					}
					if (this.activeId) this.cancelUpload(this.activeId);
					this.files.forEach((file) => {
						this.revoke(file);
						this.detachFromWire(file);
					});
					this.files = [];
					this.queue = [];
				}
				const incoming = Array.from(fileList);
				const kept = this.files.filter((file) => file.status !== "error" && file.status !== "cancelled").length;
				const remaining = this.multiple() ? maxFiles ? Math.max(maxFiles - kept, 0) : 1e400 : 1;
				const accepted = incoming.slice(0, remaining);
				const rejected = this.multiple() && maxFiles ? incoming.slice(remaining) : [];
				if (!this.activeId && !this.queue.length) this.batchIds = [];
				accepted.forEach((raw) => {
					const entry = this.createFileEntry(raw);
					this.files.push(entry);
					if (!entry.error) {
						this.queue.push(entry.id);
						this.batchIds.push(entry.id);
						announce(format$1(addedMessage, { name: entry.name }));
					}
				});
				rejected.forEach((raw) => this.files.push(this.createFileEntry(raw, tooManyFilesMessage)));
				this.processQueue();
				this.syncInput();
				this.syncFieldError();
			},
			createFileEntry(raw, error = this.validate(raw)) {
				const type = fileType(raw.name, raw.type, fileTypes);
				const url = PREVIEWABLE_TYPES.includes(type) && !error ? URL.createObjectURL(raw) : null;
				return {
					id: randomId("upload-file"),
					raw,
					name: raw.name,
					size: raw.size,
					url,
					value: null,
					type,
					status: error ? "error" : "queued",
					progress: 0,
					error,
					clientError: !!error,
					tmpFilename: null,
					previewLoaded: false,
					previewFailed: false
				};
			},
			validate(file) {
				const limit = maxSizes[fileType(file.name, file.type, fileTypes)] ?? maxSizes.default ?? maxSize;
				if (limit && file.size > limit * 1024) return format$1(tooLargeMessage, { size: formatUploadSize(limit) });
				if (this.accept() && !this.matchesAccept(file, this.accept())) return invalidTypeMessage;
				return null;
			},
			matchesAccept(file, accept) {
				const type = file.type.toLowerCase();
				return accept.split(",").some((rule) => {
					rule = rule.trim().toLowerCase();
					if (!rule) return false;
					if (rule === "*/*") return true;
					if (rule.startsWith(".")) return file.name.toLowerCase().endsWith(rule);
					if (rule.endsWith("/*")) return type.startsWith(rule.slice(0, -1));
					return type === rule;
				});
			},
			processQueue() {
				if (this.activeId || !this.queue.length) return;
				const entry = this.find(this.queue.shift());
				if (!entry) {
					this.processQueue();
					return;
				}
				this.activeId = entry.id;
				entry.status = "uploading";
				if (!this.wired()) {
					entry.status = "done";
					entry.progress = 100;
					this.activeId = null;
					this.$nextTick(() => this.processQueue());
					return;
				}
				if (this.multiple() && !Array.isArray(this.$wire.get(wireModel))) this.$wire.set(wireModel, [], false);
				this.$wire.upload(wireModel, entry.raw, (tmpFilename) => {
					this.keepFocus(entry.id);
					entry.status = "done";
					entry.progress = 100;
					entry.tmpFilename = tmpFilename;
					this.activeId = null;
					this.processQueue();
					this.syncValues();
				}, (message) => {
					this.keepFocus(entry.id);
					entry.status = "error";
					entry.error = message || uploadFailedMessage;
					this.activeId = null;
					this.processQueue();
					this.syncValues();
					this.$nextTick(() => {
						const rendered = findInField(this._root, "error")?.textContent?.trim();
						if (rendered) entry.error = rendered;
					});
				}, (e) => {
					entry.progress = e.detail.progress;
				}, () => {
					const failed = this._failedId === entry.id;
					this.keepFocus(entry.id);
					this._failedId = null;
					entry.status = failed ? "error" : "cancelled";
					if (failed) entry.error = uploadFailedMessage;
					this.activeId = null;
					this.processQueue();
					this.syncValues();
				});
			},
			canRetry(file) {
				return !!file.raw && (file.status === "cancelled" || file.status === "error" && !file.clientError);
			},
			retryUpload(id) {
				const entry = this.find(id);
				if (!entry || !this.canRetry(entry)) return;
				const kept = this.files.filter((file) => file !== entry && file.status !== "error" && file.status !== "cancelled").length;
				if (this.multiple() && maxFiles && kept >= maxFiles) {
					entry.status = "error";
					entry.error = tooManyFilesMessage;
					entry.clientError = true;
					return;
				}
				entry.status = "queued";
				entry.error = null;
				entry.progress = 0;
				this.queue.unshift(entry.id);
				if (!this.batchIds.includes(entry.id)) this.batchIds.push(entry.id);
				this.processQueue();
				this.syncInput();
				this.syncFieldError();
			},
			failUpload(id) {
				if (id === null || this.find(id)?.status !== "uploading") return;
				this._failedId = id;
				this.$wire.cancelUpload(wireModel);
			},
			cancelUpload(id) {
				if (id !== this.activeId || !this.wired()) return;
				this.$wire.cancelUpload(wireModel);
				setTimeout(() => {
					if (this.activeId === id) {
						this.activeId = null;
						this.processQueue();
					}
				}, 3e3);
			},
			removeFile(id) {
				const index = this.files.findIndex((file) => file.id === id);
				if (index === -1) return;
				const entry = this.files[index];
				if (entry.id === this.activeId) this.cancelUpload(id);
				else this.queue = this.queue.filter((queuedId) => queuedId !== id);
				const hadFocus = this._root.contains(document.activeElement);
				this.revoke(entry);
				this.files.splice(index, 1);
				this.detachFromWire(entry);
				this.syncInput();
				this.syncFieldError();
				announce(format$1(removedMessage, { name: entry.name }));
				if (hadFocus) this.$nextTick(() => {
					const items = queryAllData(this._root, "upload-item");
					this.focusIn(items[index] ?? items[index - 1]);
				});
			},
			keepFocus(id) {
				const item = queryData(this._root, "upload-item", id) ?? this._root;
				if (!item.contains(document.activeElement)) return;
				this.$nextTick(() => {
					if (!item.contains(document.activeElement) || !isRendered(document.activeElement)) this.focusIn(item);
				});
			},
			focusIn(item) {
				(Array.from(item?.querySelectorAll("button") ?? []).find((el) => isRendered(el) && !el.disabled) ?? this.$refs.fileInput)?.focus();
			},
			detachFromWire(entry) {
				if (!this.wired()) return;
				if (entry.tmpFilename) {
					const first = [].concat(this.$wire.get(wireModel) ?? [])[0];
					if (!this.multiple() || typeof first === "string" && first.startsWith("livewire-file:")) {
						this.$wire.removeUpload(wireModel, entry.tmpFilename);
						return;
					}
					this.needsValueSync = true;
					this.syncValues();
					return;
				}
				if (entry.value === null) return;
				if (!this.multiple()) {
					this.$wire.set(wireModel, null);
					return;
				}
				this.needsValueSync = true;
				this.syncValues();
			},
			syncValues() {
				if (!this.needsValueSync || !this.wired() || this.hasPendingUploads()) return;
				this.needsValueSync = false;
				const held = [].concat(this.$wire.get(wireModel) ?? []);
				const signed = (tmpFilename) => held.find((value) => typeof value === "string" && value.startsWith("livewire-file:") && value.endsWith(`:${tmpFilename}`)) ?? null;
				this.$wire.set(wireModel, this.files.map((file) => file.value ?? (file.tmpFilename ? signed(file.tmpFilename) : null)).filter((value) => value !== null && value !== void 0));
			},
			syncFieldError() {
				if (this.isInvalid()) return;
				findInField(this._root, "error")?.remove();
			},
			revoke(entry) {
				if (entry.raw && entry.url) URL.revokeObjectURL(entry.url);
			},
			find(id) {
				return this.files.find((file) => file.id === id) ?? null;
			},
			dragStart(index, e) {
				if (!this.sortable) return;
				this.dragIndex = index;
				e.dataTransfer?.setData("text/plain", String(index));
			},
			dragOverTile(index, e) {
				if (this.dragIndex === index) return;
				if (this.dragIndex === null && (!droppable || !draggingFiles(e) || this.$refs.fileInput?.matches(":disabled"))) return;
				this.dragOverIndex = index;
			},
			dragLeaveTile(index, e) {
				if (this.dragOverIndex !== index) return;
				if (e.currentTarget && e.currentTarget.contains(e.relatedTarget)) return;
				this.dragOverIndex = null;
			},
			dropOnTile(index, e) {
				this.dragOverIndex = null;
				this.dragOver = false;
				const fileList = droppedFiles(e);
				if (fileList.length) {
					if (droppable) this.addFiles(fileList);
					return;
				}
				this.drop(index);
			},
			drop(index) {
				if (!this.sortable || this.dragIndex === null || this.dragIndex === index) return;
				this.move(this.dragIndex, index);
				this.dragIndex = null;
			},
			move(from, to) {
				const [moved] = this.files.splice(from, 1);
				this.files.splice(to, 0, moved);
				if (this.multiple() && this.wired()) {
					this.needsValueSync = true;
					this.syncValues();
				}
				this.syncInput();
			},
			moveByKey(index, key) {
				if (!this.sortable) return;
				const rtl = isRtl(this._root);
				const to = index + (key === "up" || key === (rtl ? "right" : "left") ? -1 : 1);
				if (to < 0 || to >= this.files.length) return;
				const focused = document.activeElement;
				this.move(index, to);
				this.$nextTick(() => {
					if (focused?.isConnected && document.activeElement !== focused) focused.focus();
					announce(format$1(movedMessage, {
						position: to + 1,
						total: this.files.length
					}));
				});
			},
			dragEnd() {
				this.dragIndex = null;
				this.dragOverIndex = null;
			},
			formatSize(bytes) {
				return formatFileSize(bytes);
			}
		};
	}
	// resources/js/alpine.js
	var ALPINE_VERSION = "3";
	var ALPINE_URL = (name) => `https://unpkg.com/${name}@${ALPINE_VERSION}/dist/cdn.min.js`;
	var ALPINE_PLUGINS = [
		"@alpinejs/collapse",
		"@alpinejs/focus",
		"@alpinejs/persist",
		"@alpinejs/resize",
		"@alpinejs/mask",
		"@alpinejs/sort"
	];
	var loadFromUnpkg = (name) => loadScript(ALPINE_URL(name));
	function loadAlpine() {
		return Promise.allSettled(ALPINE_PLUGINS.map(loadFromUnpkg)).then(() => loadFromUnpkg("alpinejs"));
	}
	var installed = /* @__PURE__ */ new WeakSet();
	function install(Alpine, tallkit) {
		if (!Alpine || installed.has(Alpine)) return;
		installed.add(Alpine);
		window.Alpine ??= Alpine;
		registerAlpineComponents(Alpine);
		installIgnoredFieldSync();
		installCurrentLinkSync();
		installRefocus();
		installSubmitGuard();
		installClickGuards();
		installTooltips();
		tooltipDirective(Alpine);
		tallkit.appearance = Alpine.reactive(tallkit.appearance);
		Alpine.store(PREFIX, tallkit);
		Alpine.magic(PREFIX, () => tallkit);
		Alpine.magic("tk", () => tallkit);
	}
	function bootAlpine(tallkit, { load = true } = {}) {
		let started = false;
		document.addEventListener("alpine:init", () => {
			started = true;
			if (window.Alpine) {
				install(window.Alpine, tallkit);
				return;
			}
			console.warn("[tallkit] Alpine started without `window.Alpine`: register tallkit with `Alpine.plugin(tallkit)` (dist/tallkit.esm.js).");
		});
		if (window.Alpine) {
			warnIfAlreadyStarted();
			install(window.Alpine, tallkit);
			return;
		}
		onReady(() => {
			if (window.Alpine || started) return;
			if (!load) {
				console.warn("[tallkit] No Alpine found on the page, and loading it is turned off (tallkit.load_alpine).");
				return;
			}
			loadAlpine().catch((e) => console.error("[tallkit] Alpine could not be loaded.", e));
		});
	}
	function registerAlpineComponents(Alpine) {
		const components = Object.fromEntries(Object.values([
			address_form_exports,
			alert_component_exports,
			apexcharts_exports,
			appearance_selector_exports,
			aside_exports,
			autocomplete_exports,
			badge_exports,
			calendar_exports,
			carousel_exports,
			chartjs_exports,
			checkbox_all_exports,
			clearable_exports,
			color_picker_exports,
			combobox_exports,
			composer_exports,
			confirm_phrase_exports,
			confirm_exports,
			cookie_banner_exports,
			copyable_exports,
			credit_card_exports,
			date_picker_exports,
			datetime_picker_exports,
			disclosure_group_exports,
			disclosure_exports,
			echarts_exports,
			editorjs_exports,
			fetchable_exports,
			file_preview_exports,
			form_actions_exports,
			form_exports,
			frappe_charts_exports,
			full_calendar_exports,
			header_exports,
			highlightjs_exports,
			image_fallback_exports,
			input_stepper_exports,
			input_viewable_exports,
			kanban_exports,
			label_exports,
			listbox_exports,
			loadable_exports,
			menu_checkbox_exports,
			menu_radio_exports,
			menu_exports,
			modal_trigger_exports,
			modal_exports,
			money_exports,
			nav_indicator_exports,
			notification_item_exports,
			notification_exports,
			otp_exports,
			phone_exports,
			popover_exports,
			pretty_print_json_exports,
			progress_exports,
			quill_exports,
			range_exports,
			rating_exports,
			scrollable_exports,
			sidebar_exports,
			slider_exports,
			sortable_list_exports,
			submenu_exports,
			switch_all_exports,
			tab_exports,
			table_exports,
			text_clamp_exports,
			textarea_exports,
			time_elapsed_exports,
			time_picker_exports,
			time_relative_exports,
			timeline_exports,
			tinymce_exports,
			tiptap_exports,
			toast_exports,
			toc_exports,
			toggle_exports,
			tree_exports,
			upload_exports
		]).flatMap((module) => Object.entries(module).filter(([, v]) => typeof v === "function")));
		for (const [name, fn] of Object.entries(components)) Alpine.data(name, fn);
	}
	function warnIfAlreadyStarted() {
		if (Array.from(document.querySelectorAll("[x-data]")).some((el) => el._x_dataStack)) console.warn("[tallkit] Alpine had already started when tallkit loaded: load tallkit.js before Alpine (or Livewire).");
	}
	function onReady(callback) {
		if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", callback, { once: true });
		else callback();
	}
	// resources/js/appearance.js
	var STORAGE_KEY = storageKey("appearance");
	var MODES = [
		"system",
		"light",
		"dark"
	];
	var toMode = (value) => MODES.includes(value) ? value : null;
	var storedMode = () => toMode(storedText(STORAGE_KEY));
	var systemDark = () => window.matchMedia("(prefers-color-scheme: dark)");
	var listening = false;
	function listen() {
		if (listening) return;
		listening = true;
		onLivewireNavigated(() => window.tallkit.appearance.show(window.tallkit.appearance.mode));
		window.addEventListener("storage", (event) => {
			if (event.key === STORAGE_KEY || event.key === null) window.tallkit.appearance.show(toMode(event.newValue) ?? window.tallkit.appearance.initial);
		});
		systemDark().addEventListener("change", () => {
			if (window.tallkit.appearance.mode === "system") window.tallkit.appearance.show("system");
		});
	}
	var appearance = {
		initial: "system",
		mode: storedMode() ?? "system",
		dark: false,
		init(initial) {
			this.initial = toMode(initial) ?? "system";
			this.show(storedMode() ?? this.initial);
			listen();
		},
		isDark() {
			return isDarkMode();
		},
		isLight() {
			return !this.isDark();
		},
		show(mode) {
			this.dark = mode === "dark" || mode === "system" && systemDark().matches;
			document.documentElement.classList.toggle("dark", this.dark);
			this.mode = mode;
		},
		apply(mode, { persist = true } = {}) {
			if (!toMode(mode)) return;
			this.show(mode);
			if (persist) setStoredText(STORAGE_KEY, mode);
		},
		toggle(event, options = {}) {
			if (!(typeof document.startViewTransition === "function" && !prefersReducedMotion()) || !event) return this.apply(this.isDark() ? "light" : "dark");
			document.documentElement.classList.add("tallkit-appearance-transition");
			const transition = document.startViewTransition(() => this.apply(this.isDark() ? "light" : "dark"));
			transition.finished.finally(() => document.documentElement.classList.remove("tallkit-appearance-transition"));
			const rect = event.currentTarget?.getBoundingClientRect?.();
			const fromKeyboard = !event.clientX && !event.clientY && rect;
			const x = fromKeyboard ? rect.left + rect.width / 2 : event.clientX || 0;
			const y = fromKeyboard ? rect.top + rect.height / 2 : event.clientY || 0;
			const endRadius = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
			transition.ready.then(() => {
				const clipPath = [`circle(0px at ${x}px ${y}px)`, `circle(${endRadius}px at ${x}px ${y}px)`];
				document.documentElement.animate({ clipPath: this.isDark() ? [...clipPath].reverse() : clipPath }, {
					duration: 300,
					easing: "ease-in",
					...options || {},
					pseudoElement: this.isDark() ? "::view-transition-old(root)" : "::view-transition-new(root)"
				});
			}).catch(() => {});
		}
	};
	// resources/js/confirm.js
	function confirm(options = {}) {
		const question = typeof options === "string" ? { message: options } : { ...options };
		const dialog = document.querySelector(dataSelector("confirm"));
		if (!dialog || !window.Alpine) {
			const text = question.message ?? question.title ?? "";
			const phrase = question.phrase === null || question.phrase === void 0 ? "" : String(question.phrase).trim();
			if (phrase !== "") return Promise.resolve((window.prompt(`${text}\n\n${phrase}`, "") ?? "").trim() === phrase);
			return Promise.resolve(window.confirm(text));
		}
		return window.Alpine.$data(dialog).ask(question);
	}
	// resources/js/core.js
	var tallkit = {
		announce,
		choice,
		format: format$1,
		copy: (text) => copyText(text),
		formatMoney,
		plugin,
		appearance,
		confirm,
		consent,
		toast: toast$1,
		tooltip,
		loadScript,
		loadStyle,
		modal: (name) => {
			return {
				show: () => {
					emit(document, eventName("modal-show"), { name });
				},
				close: () => {
					emit(document, eventName("modal-close"), { name });
				}
			};
		},
		modals: () => {
			return { close: () => {
				emit(document, eventName("modal-close"));
			} };
		}
	};
	function exposeGlobals() {
		if (window.tallkit) return;
		window.TALLKit = window.tallkit = tallkit;
		markPlatform();
		onLivewireNavigated(() => markPlatform());
		emit(document, eventName("init"));
	}
	function plugin(Alpine) {
		if (window.tallkit && window.tallkit !== tallkit) return window.tallkit.plugin?.(Alpine);
		exposeGlobals();
		install(Alpine, tallkit);
	}
	// resources/js/tallkit.js
	var isFirstCopy = !window.tallkit;
	exposeGlobals();
	if (isFirstCopy) {
		const { loadAlpine, tooltip } = readScriptOptions(document.currentScript);
		if (tooltip) tallkit.tooltip.configure(tooltip);
		bootAlpine(tallkit, { load: loadAlpine });
	}
	exports.tallkit = tallkit;
});
