(function ($) {
	'use strict';

	var cfg = window.iwiellAdmin || {};
	var strings = cfg.strings || {};
	var nextSectionIndex = 0;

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

	function escapeHtml(value) {
		return String(value)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function postTypeOptions() {
		var types = cfg.postTypes || [
			{ name: 'page', label: 'Page' },
			{ name: 'post', label: 'Post' }
		];
		return types
			.map(function (t) {
				return '<option value="' + escapeHtml(t.name) + '">' + escapeHtml(t.label) + '</option>';
			})
			.join('');
	}

	function seedCounters() {
		var maxSection = -1;
		$('#iwiell-sections .iwiell-section').each(function () {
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
		$('#iwiell-sections .iwiell-section').each(function (si) {
			$(this)
				.find('[name]')
				.each(function () {
					this.name = this.name.replace(/^sections\[\d+\]/, 'sections[' + si + ']');
				});
			$(this)
				.find('.iwiell-link')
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
		var form = document.getElementById('iwiell-llms-form');
		if (!form) {
			return {};
		}
		var data = {
			summary: form.summary ? form.summary.value : '',
			extra: form.extra ? form.extra.value : '',
			exclude_noindex: form.exclude_noindex ? form.exclude_noindex.checked : true,
			use_iworks_llms: form.use_iworks_llms ? form.use_iworks_llms.checked : false,
			sections: []
		};
		$(form)
			.find('.iwiell-section')
			.each(function () {
				var $s = $(this);
				var items = [];
				$s.find('.iwiell-link').each(function () {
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
				showError(failMessage(jqXHR, textStatus));
			});
	}

	function sectionHtml(i) {
		return (
			'<div class="iwiell-section">' +
			'<p class="iwiell-section-toolbar">' +
			'<button type="button" class="button iwiell-section-up">' +
			escapeHtml(strings.moveSectionUp || 'Move section up') +
			'</button> ' +
			'<button type="button" class="button iwiell-section-down">' +
			escapeHtml(strings.moveSectionDown || 'Move section down') +
			'</button> ' +
			'<button type="button" class="button-link iwiell-remove-section">' +
			escapeHtml(strings.remove || 'Remove') +
			'</button></p>' +
			'<p><label>' +
			escapeHtml(strings.sectionTitle || 'Section title') +
			' <input type="text" name="sections[' +
			i +
			'][title]" value="' +
			escapeHtml(strings.sectionDefault || 'Section') +
			'" /></label></p>' +
			'<p><label>' +
			escapeHtml(strings.source || 'Source') +
			' <select name="sections[' +
			i +
			'][mode]"><option value="query">' +
			escapeHtml(strings.fromPostType || 'From a post type') +
			'</option><option value="manual">' +
			escapeHtml(strings.manualLinks || 'Manual links') +
			'</option></select></label> ' +
			'<label>' +
			escapeHtml(strings.postType || 'Post type') +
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
			'<div class="iwiell-links"></div>' +
			'<p><button type="button" class="button-link iwiell-add-link">' +
			escapeHtml(strings.addLink || 'Add link') +
			'</button></p></div>'
		);
	}

	function linkHtml(i, j) {
		return (
			'<div class="iwiell-link"><p>' +
			'<label>' +
			escapeHtml(strings.linkUrl || 'Link URL') +
			' <input type="url" name="sections[' +
			i +
			'][items][' +
			j +
			'][url]" placeholder="" /></label> ' +
			'<label>' +
			escapeHtml(strings.linkTitle || 'Link title') +
			' <input type="text" name="sections[' +
			i +
			'][items][' +
			j +
			'][title]" /></label> ' +
			'<label>' +
			escapeHtml(strings.linkDescription || 'Link description') +
			' <input type="text" name="sections[' +
			i +
			'][items][' +
			j +
			'][description]" /></label> ' +
			'<button type="button" class="button iwiell-link-up">' +
			escapeHtml(strings.moveLinkUp || 'Move link up') +
			'</button> ' +
			'<button type="button" class="button iwiell-link-down">' +
			escapeHtml(strings.moveLinkDown || 'Move link down') +
			'</button> ' +
			'<button type="button" class="button-link iwiell-remove-link">' +
			escapeHtml(strings.remove || 'Remove') +
			'</button></p></div>'
		);
	}

	$(function () {
		seedCounters();
		$('#iwiell-llms-form').on('change input', 'input, textarea, select', function () {
			refreshPreview();
		});
		$('#iwiell-llms-form').on('submit', function () {
			renumberFields();
		});
		$('#iwiell-robots-form').on('change', 'input', function () {
			refreshPreview();
		});
		$('#iwiell-add-section').on('click', function () {
			var i = nextSectionIndex;
			nextSectionIndex += 1;
			var $html = $(sectionHtml(i));
			$html.data('nextLink', 0);
			$('#iwiell-sections').append($html);
			refreshPreview();
		});
		$('#iwiell-sections').on('click', '.iwiell-remove-section', function () {
			$(this).closest('.iwiell-section').remove();
			refreshPreview();
		});
		$('#iwiell-sections').on('click', '.iwiell-section-up', function () {
			var $s = $(this).closest('.iwiell-section');
			$s.prev('.iwiell-section').before($s);
			refreshPreview();
		});
		$('#iwiell-sections').on('click', '.iwiell-section-down', function () {
			var $s = $(this).closest('.iwiell-section');
			$s.next('.iwiell-section').after($s);
			refreshPreview();
		});
		$('#iwiell-sections').on('click', '.iwiell-add-link', function () {
			var $s = $(this).closest('.iwiell-section');
			var iMatch = ($s.find('[name^="sections["]').first().attr('name') || '').match(/^sections\[(\d+)\]/);
			var i = iMatch ? iMatch[1] : '0';
			var j = nextLinkIndex($s);
			$s.find('.iwiell-links').append(linkHtml(i, j));
			refreshPreview();
		});
		$('#iwiell-sections').on('click', '.iwiell-remove-link', function () {
			$(this).closest('.iwiell-link').remove();
			refreshPreview();
		});
		$('#iwiell-sections').on('click', '.iwiell-link-up', function () {
			var $l = $(this).closest('.iwiell-link');
			$l.prev('.iwiell-link').before($l);
			refreshPreview();
		});
		$('#iwiell-sections').on('click', '.iwiell-link-down', function () {
			var $l = $(this).closest('.iwiell-link');
			$l.next('.iwiell-link').after($l);
			refreshPreview();
		});
	});
})(window.jQuery);
