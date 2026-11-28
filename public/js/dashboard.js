(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		const hub = document.querySelector('.wpc-hub');
		if (!hub) return;

		// 1. Theme Toggle (Light / Dark)
		const themeBtn = hub.querySelector('.wpc-hub-theme-toggle');
		const savedTheme = localStorage.getItem('wpc_hub_theme');
		if (savedTheme === 'dark') {
			hub.setAttribute('data-theme', 'dark');
			if (themeBtn) themeBtn.setAttribute('aria-pressed', 'true');
		}

		if (themeBtn) {
			themeBtn.addEventListener('click', function () {
				const isDark = hub.getAttribute('data-theme') === 'dark';
				const next = isDark ? 'light' : 'dark';
				hub.setAttribute('data-theme', next);
				localStorage.setItem('wpc_hub_theme', next);
				themeBtn.setAttribute('aria-pressed', String(!isDark));
			});
		}

		// 2. Live Guide Search
		const searchInput = hub.querySelector('.wpc-hub-guide-search');
		const guides = hub.querySelectorAll('.wpc-hub-guide');
		const noResults = hub.querySelector('.wpc-hub-guides-empty-search');

		if (searchInput && guides.length) {
			searchInput.addEventListener('input', function () {
				const q = searchInput.value.trim().toLowerCase();
				let visible = 0;
				guides.forEach(function (guide) {
					const text = guide.textContent.toLowerCase();
					const match = !q || text.includes(q);
					guide.style.display = match ? '' : 'none';
					if (match) visible++;
				});
				if (noResults) {
					noResults.style.display = visible === 0 ? 'block' : 'none';
				}
			});
		}

		// 3. Copy Site Diagnostics
		const copyBtn = hub.querySelector('.wpc-hub-copy-diag');
		if (copyBtn) {
			copyBtn.addEventListener('click', function () {
				const diag = copyBtn.getAttribute('data-diag') || '';
				if (!diag) return;
				navigator.clipboard.writeText(diag).then(function () {
					const orig = copyBtn.textContent;
					copyBtn.textContent = 'Copied!';
					setTimeout(function () {
						copyBtn.textContent = orig;
					}, 2000);
				});
			});
		}
	});
})();
