/* File: /assets/js/adminbar.js */
jQuery(function ($) {

	const $node = $('#wp-admin-bar-dknm-adb-adminbar');
	const $count = $node.find('.dknm-adb-count');

	if (!$count.length) return;

	$.post(DKNMADBAdminBar.ajaxUrl, {
		action: 'dknm_adb_adminbar_count',
		nonce: DKNMADBAdminBar.nonce
	}, function (resp) {

		if (!resp.success || !resp.data) return;

		const count = parseInt(resp.data.count, 10);
		if (!count) return;

		$count
			.text(count)
			.show();
	});
});