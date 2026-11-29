(function ($) {
	'use strict';

	var cfg = window.iwiellAdmin || {};

	function showError(message) {
		var el = document.getElementById('iwiell-error');
		if (!el) {
			return;
		}
		el.hidden = false;
		el.className = 'notice notice-error';
		el.innerHTML = '';
		var p = document.createElement('p');
		p.textContent = message;
		el.appendChild(p);
		el.scrollIntoView({ behavior: 'smooth', block: 'start' });
	}

	function failMessage(jqXHR, textStatus) {
		var strings = cfg.strings || {};
		if (jqXHR && (jqXHR.status === 403 || (jqXHR.responseText && jqXHR.responseText.indexOf('-1') !== -1))) {
			return strings.nonceFailed || strings.ajaxFailed;
		}
		if (jqXHR && jqXHR.status === 500) {
			return strings.server || strings.ajaxFailed;
		}
		if (textStatus === 'timeout') {
			return strings.timeout || strings.ajaxFailed;
		}
		return strings.ajaxFailed;
	}

	function payloadFromLlmsForm() {
		var form = document.getElementById('iwiell-llms-form');
		if (!form) {
			return {};
		}
		var data = {
			summary: form.summary ? form.summary.value : '',
			extra: form.extra ? form.extra.value : '',
			exclude_noindex: form.exclude_noindex ? form.exclude_noindex.checked : true,
			full_enabled: form.full_enabled ? form.full_enabled.checked : false,
			use_iworks_llms: form.use_iworks_llms ? form.use_iworks_llms.checked : false,
			sections: []
		};
		$(form)
			.find('.iwiell-section')
			.each(function () {
				var $s = $(this);
				var items = [];
				$s.find('input[type="url"]').each(function () {
					var $url = $(this);
					var name = $url.attr('name') || '';
					var base = name.replace(/\[url\]$/, '');
					items.push({
						url: $url.val(),
						title: $s.find('input[name="' + base + '[title]"]').val() || '',
						description: $s.find('input[name="' + base + '[description]"]').val() || ''
					});
				});
				data.sections.push({
					id: $s.find('input[name$="[id]"]').val(),
					title: $s.find('input[name$="[title]"]').first().val(),
					mode: $s.find('select[name$="[mode]"]').val(),
					post_type: $s.find('select[name$="[post_type]"]').val(),
					max: $s.find('input[name$="[max]"]').val() || 20,
					top_level_only: $s.find('input[name$="[top_level_only]"]').length ? 1 : 0,
					items: items
				});
			});
		return data;
	}

	function payloadFromRobotsForm() {
		var form = document.getElementById('iwiell-robots-form');
		var crawlers = {};
		if (!form) {
			return { preset: 'custom', crawlers: crawlers };
		}
		$(form)
			.find('input[type="radio"]:checked')
			.each(function () {
				var name = this.name || '';
				var m = name.match(/^crawlers\[(.+)\]$/);
				if (m) {
					crawlers[m[1]] = this.value;
				}
			});
		return { preset: 'custom', crawlers: crawlers };
	}

	function refreshPreview() {
		if (!cfg.ajaxUrl) {
			return;
		}
		var llmsPre = document.getElementById('iwiell-llms-preview');
		var robotsPre = document.getElementById('iwiell-robots-preview');
		var payload = llmsPre ? payloadFromLlmsForm() : payloadFromRobotsForm();
		$.ajax({
			url: cfg.ajaxUrl,
			method: 'POST',
			timeout: 20000,
			data: {
				action: 'iwiell_preview',
				nonce: cfg.nonce,
				payload: JSON.stringify(payload)
			}
		})
			.done(function (res) {
				if (!res || !res.success) {
					showError((res && res.data && res.data.message) || (cfg.strings && cfg.strings.ajaxFailed) || '');
					return;
				}
				if (llmsPre) {
					llmsPre.textContent = res.data.llms || '';
				}
				if (robotsPre) {
					robotsPre.textContent = res.data.robots || (cfg.strings && cfg.strings.none) || '(none. Allow all adds no extra lines.)';
				}
			})
			.fail(function (jqXHR, textStatus) {
				showError(failMessage(jqXHR, textStatus));
			});
	}

	$(function () {
		$('#iwiell-llms-form').on('change input', 'input, textarea, select', function () {
			refreshPreview();
		});
		$('#iwiell-robots-form').on('change', 'input', function () {
			refreshPreview();
		});
		$('#iwiell-add-section').on('click', function () {
			var i = $('#iwiell-sections .iwiell-section').length;
			var html =
				'<div class="iwiell-section"><p><label>Section title <input type="text" name="sections[' +
				i +
				'][title]" value="Section" /></label> <button type="button" class="button-link iwiell-remove-section">Remove</button></p>' +
				'<p><label>Source <select name="sections[' +
				i +
				'][mode]"><option value="query">From a post type</option><option value="manual">Manual links</option></select></label> ' +
				'<label>Post type <select name="sections[' +
				i +
				'][post_type]"><option value="page">Page</option><option value="post">Post</option></select></label></p>' +
				'<input type="hidden" name="sections[' +
				i +
				'][id]" value="sec' +
				i +
				'" />' +
				'<input type="hidden" name="sections[' +
				i +
				'][max]" value="20" />' +
				'<p><button type="button" class="button-link iwiell-add-link">Add link</button></p></div>';
			$('#iwiell-sections').append(html);
			refreshPreview();
		});
		$('#iwiell-sections').on('click', '.iwiell-remove-section', function () {
			$(this).closest('.iwiell-section').remove();
			refreshPreview();
		});
		$('#iwiell-sections').on('click', '.iwiell-add-link', function () {
			var $s = $(this).closest('.iwiell-section');
			var i = $('#iwiell-sections .iwiell-section').index($s);
			var j = $s.find('input[type="url"]').length;
			$(this)
				.parent()
				.before(
					'<p>Link <input type="url" name="sections[' +
						i +
						'][items][' +
						j +
						'][url]" placeholder="" /> <input type="text" name="sections[' +
						i +
						'][items][' +
						j +
						'][title]" /> <input type="text" name="sections[' +
						i +
						'][items][' +
						j +
						'][description]" /></p>'
				);
		});
	});
})(window.jQuery);
