(function () {
	'use strict';

	function init() {
		var form = document.querySelector('.mailcoins-mail-in__form');
		if (!form || !window.mailcoinsConfig || !window.mailcoinsConfig.ajaxUrl) {
			return;
		}
		var status = form.querySelector('.mailcoins-mail-in__status');
		var submit = form.querySelector('button[type="submit"]');

		form.addEventListener('submit', function (event) {
			event.preventDefault();
			if (status) {
				status.textContent = '';
				status.classList.remove('is-error', 'is-success');
			}
			if (submit) {
				submit.disabled = true;
			}

			var data = new FormData(form);
			fetch(window.mailcoinsConfig.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: data
			})
				.then(function (response) {
					return response.json().then(function (json) {
						return { ok: response.ok, json: json };
					});
				})
				.then(function (result) {
					var message = (result.json && result.json.data && result.json.data.message) || '';
					if (result.ok && result.json && result.json.success) {
						form.reset();
						if (status) {
							status.textContent = message || 'Thanks!';
							status.classList.add('is-success');
						}
					} else {
						if (status) {
							status.textContent = message || 'Something went wrong. Please try again.';
							status.classList.add('is-error');
						}
					}
				})
				.catch(function () {
					if (status) {
						status.textContent = 'Network error. Please try again.';
						status.classList.add('is-error');
					}
				})
				.then(function () {
					if (submit) {
						submit.disabled = false;
					}
				});
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
