/* global jQuery, inlineEditPost, helanakQuickPrices, ajaxurl */
(function ($) {
	'use strict';
	$(function () {
		var request = null;
		var sequence = 0;
		var nativeSave = inlineEditPost.save;

		function openPrices(id) {
			sequence += 1;
			var current = sequence;
			if (request) { request.abort(); }
			var $row = $('#edit-' + id);
			var $panel = $row.find('.helanak-quick-prices');
			if (!$row.length || $('#woocommerce_inline_' + id + ' .product_type').text() !== 'variable') { return; }
			$panel.insertBefore($row.find('.inline-edit-save')).prop('hidden', false);
			$panel.find('tbody').empty();
			$panel.find('[name="helanak_variation_prices"]').val('{}');
			$panel.attr('aria-busy', 'true');
			$panel.find('.helanak-quick-prices-status').text(helanakQuickPrices.loading);
			$panel.find('.helanak-quick-prices-retry').prop('hidden', true);
			request = $.post(ajaxurl, { action: 'helanak_quick_edit_prices', product_id: id, nonce: helanakQuickPrices.nonce });
			request.done(function (response) {
				if (current !== sequence || !$.contains(document, $row[0])) { return; }
				if (!response.success) {
					$panel.find('.helanak-quick-prices-status').text(response.data && response.data.limit ? helanakQuickPrices.limit : helanakQuickPrices.failed);
					$panel.find('.helanak-quick-prices-retry').prop('hidden', false);
					return;
				}
				var rows = response.data.rows;
				var $tbody = $panel.find('tbody');
				var columns = $panel.find('thead [data-helanak-field]').map(function () {
					var $heading = $(this);
					var field = $heading.attr('data-helanak-field');
					var headingId = 'helanak-' + field + '-heading-' + id;
					$heading.attr('id', headingId);
					return { field: field, headingId: headingId, label: $heading.text() };
				}).get();
				$panel.find('.helanak-quick-prices-status').text(rows.length ? '' : helanakQuickPrices.empty);
				$.each(rows, function (index, item) {
					var rowLabelId = 'helanak-variation-label-' + item.id;
					var $tr = $('<tr>').attr('data-helanak-variation', item.id).data({
						original: item.original,
						measurementsOriginal: item.measurements_original
					});
					$('<th scope="row">').attr('id', rowLabelId).text(item.label + ' (#' + item.id + ')').appendTo($tr);
					$.each(columns, function (position, column) {
						var value = item[column.field];
						var $cell = $('<td>').appendTo($tr);
						$('<span class="helanak-quick-prices-label" aria-hidden="true">').text(column.label).appendTo($cell);
						$('<input type="text" inputmode="decimal" autocomplete="off" dir="ltr">')
							.attr('data-helanak-field', column.field)
							.attr('aria-labelledby', column.headingId + ' ' + rowLabelId)
							.attr('maxlength', '32').val(value).data('initial', value).appendTo($cell);
					});
					$tr.appendTo($tbody);
				});
			}).fail(function (xhr, status) {
				if (status === 'abort' || current !== sequence || !$.contains(document, $row[0])) { return; }
				$panel.find('.helanak-quick-prices-status').text(xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.limit ? helanakQuickPrices.limit : helanakQuickPrices.failed);
				$panel.find('.helanak-quick-prices-retry').prop('hidden', false);
			}).always(function () {
				if (current === sequence && $.contains(document, $row[0])) { $panel.attr('aria-busy', 'false'); }
			});
		}

		$('#the-list').on('click.helanakQuickPrices', '.editinline', function () {
			var id = inlineEditPost.getId(this);
			window.setTimeout(function () { openPrices(id); }, 0);
		}).on('click.helanakQuickPrices', '.helanak-quick-prices-retry', function () {
			openPrices($(this).closest('.inline-edit-row').attr('id').replace('edit-', ''));
		});

		inlineEditPost.save = function (object) {
			var id = typeof object === 'object' ? this.getId(object) : object;
			var $panel = $('#edit-' + id + ' .helanak-quick-prices');
			var changes = {};
			$panel.find('tbody tr').each(function () {
				var $tr = $(this);
				var edited = {};
				$tr.find('input[data-helanak-field]').each(function () {
					var $input = $(this);
					if ($input.val() !== $input.data('initial')) {
						edited[$input.attr('data-helanak-field')] = $input.val();
					}
				});
				if ($.isEmptyObject(edited)) { return; }
				edited.original = $tr.data('original');
				edited.measurements_original = $tr.data('measurementsOriginal');
				changes[$tr.attr('data-helanak-variation')] = edited;
			});
			$panel.find('[name="helanak_variation_prices"]').val(JSON.stringify(changes));
			return nativeSave.apply(this, arguments);
		};
	});
})(jQuery);
