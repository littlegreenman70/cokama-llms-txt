(function ($) {
	'use strict';

	function __(text, domain) {
		return window.wp && window.wp.i18n ? window.wp.i18n.__(text, domain) : text;
	}

	var cfg = window.cokama_llAdmin || {};
	var strings = cfg.strings || {};
	var nextSectionIndex = 0;
	var previewTimer = null;
	var previewSeq = 0;

	function showError(message) {
		var el = document.getElementById('cokama-ll-error');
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

	function isExpiredSession(jqXHR) {
		if (!jqXHR) {
			return false;
		}
		if (jqXHR.status === 403) {
			return true;
		}
		return typeof jqXHR.responseText === 'string' && jqXHR.responseText.trim() === '-1';
	}

	function failMessage(jqXHR, textStatus) {
		if (isExpiredSession(jqXHR)) {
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

	function escapeHtml(value) {
		return String(value)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function postTypeOptions() {
		var types = cfg.postTypes || [
			{ name: 'page', label: __('Page', 'cokama-llms-txt') },
			{ name: 'post', label: __('Post', 'cokama-llms-txt') }
		];
		return types
			.map(function (t) {
				return '<option value="' + escapeHtml(t.name) + '">' + escapeHtml(t.label) + '</option>';
			})
			.join('');
	}

	function seedCounters() {
		var maxSection = -1;
		$('#cokama-ll-sections .cokama-ll-section').each(function () {
			var $s = $(this);
			var linkMax = -1;
			$s.find('[name]').each(function () {
				var name = this.name || '';
				var sm = name.match(/^sections\[(\d+)\]/);
				if (sm) {
					var n = parseInt(sm[1], 10);
					if (n > maxSection) {
						maxSection = n;
					}
				}
				var lm = name.match(/\[items\]\[(\d+)\]/);
				if (lm) {
					var ln = parseInt(lm[1], 10);
					if (ln > linkMax) {
						linkMax = ln;
					}
				}
			});
			$s.data('nextLink', linkMax + 1);
		});
		nextSectionIndex = maxSection + 1;
	}

	function nextLinkIndex($s) {
		var current = parseInt($s.data('nextLink'), 10);
		if (isNaN(current)) {
			current = 0;
		}
		$s.data('nextLink', current + 1);
		return current;
	}

	function renumberFields() {
		$('#cokama-ll-sections .cokama-ll-section').each(function (si) {
			$(this)
				.find('[name]')
				.each(function () {
					this.name = this.name.replace(/^sections\[\d+\]/, 'sections[' + si + ']');
				});
			$(this)
				.find('.cokama-ll-link')
				.each(function (li) {
					$(this)
						.find('[name]')
						.each(function () {
							this.name = this.name.replace(/\[items\]\[\d+\]/, '[items][' + li + ']');
						});
				});
		});
	}

	function payloadFromLlmsForm() {
		var form = document.getElementById('cokama-ll-llms-form');
		if (!form) {
			return {};
		}
		var data = {
			summary: form.summary ? form.summary.value : '',
			extra: form.extra ? form.extra.value : '',
			exclude_noindex: form.exclude_noindex ? form.exclude_noindex.checked : true,
			sections: []
		};
		if (form.use_cokama_llms) {
			data.use_cokama_llms = form.use_cokama_llms.checked;
			data.use_cokama_llms_present = 1;
		}
		$(form)
			.find('.cokama-ll-section')
			.each(function () {
				var $s = $(this);
				var items = [];
				$s.find('.cokama-ll-link').each(function () {
					var $link = $(this);
					items.push({
						url: $link.find('input[type="url"]').val() || '',
						title: $link.find('input[name$="[title]"]').val() || '',
						description: $link.find('input[name$="[description]"]').val() || ''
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
		var form = document.getElementById('cokama-ll-robots-form');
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
		window.clearTimeout(previewTimer);
		previewTimer = window.setTimeout(runPreview, 300);
	}

	function runPreview() {
		var seq = ++previewSeq;
		var llmsPre = document.getElementById('cokama-ll-llms-preview');
		var robotsPre = document.getElementById('cokama-ll-robots-preview');
		var payload = llmsPre ? payloadFromLlmsForm() : payloadFromRobotsForm();
		$.ajax({
			url: cfg.ajaxUrl,
			method: 'POST',
			timeout: 20000,
			data: {
				action: 'cokama_ll_preview',
				nonce: cfg.nonce,
				payload: JSON.stringify(payload)
			}
		})
			.done(function (res) {
				if (seq !== previewSeq) {
					return;
				}
				if (!res || !res.success) {
					showError((res && res.data && res.data.message) || strings.ajaxFailed || '');
					return;
				}
				if (llmsPre) {
					llmsPre.textContent = res.data.llms || '';
				}
				if (robotsPre) {
					robotsPre.textContent = res.data.robots || '';
				}
			})
			.fail(function (jqXHR, textStatus) {
				if (seq !== previewSeq) {
					return;
				}
				showError(failMessage(jqXHR, textStatus));
			});
	}

	function sectionHtml(i) {
		return (
			'<div class="cokama-ll-section">' +
			'<p class="cokama-ll-section-toolbar">' +
			'<button type="button" class="button cokama-ll-section-up">' +
			escapeHtml(strings.moveSectionUp || __('Move section up', 'cokama-llms-txt')) +
			'</button> ' +
			'<button type="button" class="button cokama-ll-section-down">' +
			escapeHtml(strings.moveSectionDown || __('Move section down', 'cokama-llms-txt')) +
			'</button> ' +
			'<button type="button" class="button-link cokama-ll-remove-section">' +
			escapeHtml(strings.remove || __('Remove', 'cokama-llms-txt')) +
			'</button></p>' +
			'<p><label>' +
			escapeHtml(strings.sectionTitle || __('Section title', 'cokama-llms-txt')) +
			' <input type="text" name="sections[' +
			i +
			'][title]" value="' +
			escapeHtml(strings.sectionDefault || __('Section', 'cokama-llms-txt')) +
			'" /></label></p>' +
			'<p><label>' +
			escapeHtml(strings.source || __('Source', 'cokama-llms-txt')) +
			' <select name="sections[' +
			i +
			'][mode]"><option value="query">' +
			escapeHtml(strings.fromPostType || __('From a post type', 'cokama-llms-txt')) +
			'</option><option value="manual">' +
			escapeHtml(strings.manualLinks || __('Manual links', 'cokama-llms-txt')) +
			'</option></select></label> ' +
			'<label>' +
			escapeHtml(strings.postType || __('Post type', 'cokama-llms-txt')) +
			' <select name="sections[' +
			i +
			'][post_type]">' +
			postTypeOptions() +
			'</select></label></p>' +
			'<input type="hidden" name="sections[' +
			i +
			'][id]" value="sec' +
			i +
			'" />' +
			'<input type="hidden" name="sections[' +
			i +
			'][max]" value="20" />' +
			'<div class="cokama-ll-links"></div>' +
			'<p><button type="button" class="button-link cokama-ll-add-link">' +
			escapeHtml(strings.addLink || __('Add link', 'cokama-llms-txt')) +
			'</button></p></div>'
		);
	}

	function linkHtml(i, j) {
		return (
			'<div class="cokama-ll-link"><p>' +
			'<label>' +
			escapeHtml(strings.linkUrl || __('Link URL', 'cokama-llms-txt')) +
			' <input type="url" name="sections[' +
			i +
			'][items][' +
			j +
			'][url]" placeholder="" /></label> ' +
			'<label>' +
			escapeHtml(strings.linkTitle || __('Link title', 'cokama-llms-txt')) +
			' <input type="text" name="sections[' +
			i +
			'][items][' +
			j +
			'][title]" /></label> ' +
			'<label>' +
			escapeHtml(strings.linkDescription || __('Link description', 'cokama-llms-txt')) +
			' <input type="text" name="sections[' +
			i +
			'][items][' +
			j +
			'][description]" /></label> ' +
			'<button type="button" class="button cokama-ll-link-up">' +
			escapeHtml(strings.moveLinkUp || __('Move link up', 'cokama-llms-txt')) +
			'</button> ' +
			'<button type="button" class="button cokama-ll-link-down">' +
			escapeHtml(strings.moveLinkDown || __('Move link down', 'cokama-llms-txt')) +
			'</button> ' +
			'<button type="button" class="button-link cokama-ll-remove-link">' +
			escapeHtml(strings.remove || __('Remove', 'cokama-llms-txt')) +
			'</button></p></div>'
		);
	}

	$(function () {
		seedCounters();
		$('#cokama-ll-llms-form').on('change input', 'input, textarea, select', function () {
			refreshPreview();
		});
		$('#cokama-ll-llms-form').on('submit', function () {
			renumberFields();
		});
		$('#cokama-ll-robots-form').on('change', 'input', function () {
			refreshPreview();
		});
		$('#cokama-ll-add-section').on('click', function () {
			var i = nextSectionIndex;
			nextSectionIndex += 1;
			var $html = $(sectionHtml(i));
			$html.data('nextLink', 0);
			$('#cokama-ll-sections').append($html);
			refreshPreview();
		});
		$('#cokama-ll-sections').on('click', '.cokama-ll-remove-section', function () {
			$(this).closest('.cokama-ll-section').remove();
			refreshPreview();
		});
		$('#cokama-ll-sections').on('click', '.cokama-ll-section-up', function () {
			var $s = $(this).closest('.cokama-ll-section');
			$s.prev('.cokama-ll-section').before($s);
			refreshPreview();
		});
		$('#cokama-ll-sections').on('click', '.cokama-ll-section-down', function () {
			var $s = $(this).closest('.cokama-ll-section');
			$s.next('.cokama-ll-section').after($s);
			refreshPreview();
		});
		$('#cokama-ll-sections').on('click', '.cokama-ll-add-link', function () {
			var $s = $(this).closest('.cokama-ll-section');
			var iMatch = ($s.find('[name^="sections["]').first().attr('name') || '').match(/^sections\[(\d+)\]/);
			var i = iMatch ? iMatch[1] : '0';
			var j = nextLinkIndex($s);
			$s.find('.cokama-ll-links').append(linkHtml(i, j));
			refreshPreview();
		});
		$('#cokama-ll-sections').on('click', '.cokama-ll-remove-link', function () {
			$(this).closest('.cokama-ll-link').remove();
			refreshPreview();
		});
		$('#cokama-ll-sections').on('click', '.cokama-ll-link-up', function () {
			var $l = $(this).closest('.cokama-ll-link');
			$l.prev('.cokama-ll-link').before($l);
			refreshPreview();
		});
		$('#cokama-ll-sections').on('click', '.cokama-ll-link-down', function () {
			var $l = $(this).closest('.cokama-ll-link');
			$l.next('.cokama-ll-link').after($l);
			refreshPreview();
		});
	});
})(window.jQuery);
