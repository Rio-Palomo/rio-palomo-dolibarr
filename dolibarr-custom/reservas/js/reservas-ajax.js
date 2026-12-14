(function () {
	'use strict';
	if (window.__reservasAjaxInstalled) return;
	window.__reservasAjaxInstalled = true;
	var currentRequest = null;
	var appSelector = '.reservas-app';
	var loadingStyle = document.createElement('style');
	loadingStyle.textContent = '.reservas-app.reservas-is-loading{opacity:.62;pointer-events:none;transition:opacity .12s ease}.reservas-app.reservas-is-loading:after{content:"Actualizando…";position:fixed;right:18px;bottom:18px;z-index:9999;padding:8px 12px;border-radius:4px;background:#333;color:#fff;font:14px sans-serif;pointer-events:none}';
	document.head.appendChild(loadingStyle);

	function isModuleUrl(value) {
		try {
			var url = new URL(value, window.location.href);
			return url.origin === window.location.origin && /\/custom\/reservas\//.test(url.pathname) && !/reservations_export\.php$/.test(url.pathname);
		} catch (error) { return false; }
	}

	function appendSubmitter(data, submitter) {
		if (submitter && submitter.name && !data.has(submitter.name)) data.append(submitter.name, submitter.value);
	}

	function runModuleScripts(doc, app, pageUrl) {
		var scripts = Array.prototype.filter.call(doc.querySelectorAll('script'), function (script) {
			var source = script.getAttribute('src');
			var inlineDolibarrNotice = !source && /\$\.jnotify\s*\(/.test(script.textContent || '');
			return (source && source.indexOf('/reservas/js/') !== -1) || (!source && script.closest(appSelector)) || inlineDolibarrNotice;
		});
		return scripts.reduce(function (chain, oldScript) {
			return chain.then(function () {
				return new Promise(function (resolve) {
					var script = document.createElement('script');
					var source = oldScript.getAttribute('src');
					var nonce = oldScript.nonce || oldScript.getAttribute('nonce');
					if (nonce) script.setAttribute('nonce', nonce);
					if (source) {
						script.src = new URL(source, pageUrl).href;
						script.onload = script.onerror = resolve;
						document.body.appendChild(script);
					} else {
						script.textContent = oldScript.textContent;
						document.body.appendChild(script);
						script.remove();
						resolve();
					}
				});
			});
		}, Promise.resolve());
	}

	function render(url, options, historyMode) {
		if (currentRequest) currentRequest.abort();
		currentRequest = new AbortController();
		var oldApp = document.querySelector(appSelector);
		if (oldApp) { oldApp.setAttribute('aria-busy', 'true'); oldApp.classList.add('reservas-is-loading'); }
		return fetch(url, Object.assign({ credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: currentRequest.signal }, options || {}))
			.then(function (response) { return response.text().then(function (html) { return { response: response, html: html }; }); })
			.then(function (result) {
				var doc = new DOMParser().parseFromString(result.html, 'text/html');
				var newApp = doc.querySelector(appSelector);
				if (!result.response.ok || !newApp || !oldApp) { window.location.assign(result.response.url || url); return; }
				var notices = Array.prototype.filter.call(doc.querySelectorAll('.error, .warning, .ok, .info'), function (notice) {
					return !notice.closest(appSelector);
				});
				var targetUrl = new URL(result.response.url || url, window.location.href);
				Array.prototype.forEach.call(doc.querySelectorAll('link[rel="stylesheet"][href*="/reservas/css/"]'), function (source) {
					var stylesheetUrl = new URL(source.getAttribute('href'), targetUrl.href).href;
					var alreadyLoaded = Array.prototype.some.call(document.head.querySelectorAll('link[rel="stylesheet"]'), function (link) { return link.href === stylesheetUrl; });
					if (alreadyLoaded) return;
					var stylesheet = document.createElement('link');
					stylesheet.rel = 'stylesheet';
					stylesheet.href = stylesheetUrl;
					document.head.appendChild(stylesheet);
				});
				if (historyMode === 'push') history.pushState({}, '', targetUrl.pathname + targetUrl.search + targetUrl.hash);
				else if (historyMode === 'replace') history.replaceState({}, '', targetUrl.pathname + targetUrl.search + targetUrl.hash);
				oldApp.replaceWith(document.importNode(newApp, true));
				var activeApp = document.querySelector(appSelector);
				Array.prototype.forEach.call(activeApp.querySelectorAll('link[rel="stylesheet"][href*="/reservas/css/"]'), function (stylesheet) { stylesheet.remove(); });
				notices.forEach(function (notice) {
					var copy = document.importNode(notice, true);
					copy.classList.add('reservas-ajax-message');
					activeApp.insertBefore(copy, activeApp.firstChild);
				});
				var oldTabs = document.querySelector('.fiche .tabs');
				var newTabs = doc.querySelector('.fiche .tabs');
				if (oldTabs && newTabs) oldTabs.replaceWith(document.importNode(newTabs, true));
				var oldTitle = document.querySelector('.fichetitle');
				var newTitle = doc.querySelector('.fichetitle');
				if (oldTitle && newTitle) oldTitle.replaceWith(document.importNode(newTitle, true));
				document.title = doc.title || document.title;
				return runModuleScripts(doc, activeApp, targetUrl.href).then(function () {
					activeApp.removeAttribute('aria-busy');
					activeApp.classList.remove('reservas-is-loading');
					window.dispatchEvent(new CustomEvent('reservas:updated', { detail: { url: targetUrl.href } }));
				});
			})
			.catch(function (error) {
				if (error.name === 'AbortError') return;
				window.location.assign(url);
			});
	}

	document.addEventListener('click', function (event) {
		var link = event.target.closest ? event.target.closest('a[href]') : null;
		if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || link.target || link.hasAttribute('download') || !isModuleUrl(link.href)) return;
		var destination = new URL(link.href, window.location.href);
		if (destination.pathname === window.location.pathname && destination.search === window.location.search && destination.hash) return;
		event.preventDefault();
		render(link.href, { method: 'GET' }, 'push');
	});

	document.addEventListener('submit', function (event) {
		var form = event.target;
		if (!(form instanceof HTMLFormElement) || form.target || form.hasAttribute('data-full-submit')) return;
		var submitter = event.submitter;
		// The form has a hidden input named "action". That input shadows the
		// HTMLFormElement.action property, so read the HTML attribute explicitly.
		var action = (submitter && submitter.getAttribute('formaction')) || form.getAttribute('action') || window.location.href;
		if (!isModuleUrl(action) || /reservations_export\.php$/.test(new URL(action, location.href).pathname)) return;
		event.preventDefault();
		var method = ((submitter && submitter.formMethod) || form.method || 'GET').toUpperCase();
		var data = new FormData(form);
		appendSubmitter(data, submitter);
		var url = new URL(action, window.location.href);
		var options = { method: method };
		if (method === 'GET') {
			var keys = new Set();
			data.forEach(function (value, key) { keys.add(key); });
			keys.forEach(function (key) { url.searchParams.delete(key); });
			data.forEach(function (value, key) { if (typeof value === 'string') url.searchParams.append(key, value); });
		} else options.body = data;
		window.__reservasMutationPending = method !== 'GET';
		render(url.href, options, method === 'GET' ? 'push' : 'replace').then(function () {
			window.__reservasMutationPending = false;
		}, function () {
			window.__reservasMutationPending = false;
		});
	});

	window.addEventListener('popstate', function () { render(window.location.href, { method: 'GET' }, 'none'); });
	window.ReservasAjax = {
		navigate: function (url) { return render(url, { method: 'GET' }, 'push'); }
	};
}());
