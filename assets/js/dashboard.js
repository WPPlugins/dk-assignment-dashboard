/* File: /assets/js/dashboard.js */
jQuery(function ($) {

	const t9n = DKNMADB.i18n;

	const tasksById = {};
	let tasksList = [];

	let sortState = { key: null, dir: 'asc' };
	let includeCompleted = false;

	function escapeHtml(str) {
		return $('<div>').text(str == null ? '' : String(str)).html();
	}

	/* ---------- SORTING ---------- */

	function compareDefault(a, b) {
		const pa = parseInt(a.priority || 0, 10);
		const pb = parseInt(b.priority || 0, 10);
		if (pa !== pb) return pa - pb;

		const da = (a.due_date || '').trim();
		const db = (b.due_date || '').trim();
		const ta = da ? Date.parse(da + 'T00:00:00') : Number.MAX_SAFE_INTEGER;
		const tb = db ? Date.parse(db + 'T00:00:00') : Number.MAX_SAFE_INTEGER;
		if (ta !== tb) return ta - tb;

		const tla = (a.title || '').toLowerCase();
		const tlb = (b.title || '').toLowerCase();
		if (tla < tlb) return -1;
		if (tla > tlb) return 1;
		return 0;
	}

	function compareByKey(a, b, key) {
		if (!key) return compareDefault(a, b);

		if (key === 'priority') {
			const pa = parseInt(a.priority || 0, 10);
			const pb = parseInt(b.priority || 0, 10);
			if (pa !== pb) return pa - pb;
			return compareDefault(a, b);
		}

		if (key === 'due_date') {
			const da = (a.due_date || '').trim();
			const db = (b.due_date || '').trim();
			const ta = da ? Date.parse(da + 'T00:00:00') : Number.MAX_SAFE_INTEGER;
			const tb = db ? Date.parse(db + 'T00:00:00') : Number.MAX_SAFE_INTEGER;
			if (ta !== tb) return ta - tb;
			return compareDefault(a, b);
		}

		if (key === 'title') {
			const ta = (a.title || '').toLowerCase();
			const tb = (b.title || '').toLowerCase();
			if (ta < tb) return -1;
			if (ta > tb) return 1;
			return compareDefault(a, b);
		}

		if (key === 'assigned_name') {
			const aa = (a.assigned_name || '').toLowerCase();
			const ab = (b.assigned_name || '').toLowerCase();
			if (aa < ab) return -1;
			if (aa > ab) return 1;
			return compareDefault(a, b);
		}

		return compareDefault(a, b);
	}

	function applySort(list) {
		const arr = list.slice();
		const key = sortState.key;
		const dir = sortState.dir;

		arr.sort((a, b) => {
			const cmp = compareByKey(a, b, key);
			return dir === 'desc' ? -cmp : cmp;
		});

		return arr;
	}

	function updateSortIcons() {
		$('#dknm-adb-table thead th.dknm-adb-sort').each(function () {
			const th = $(this);
			const key = th.data('sort');
			const icon = th.find('.dknm-adb-sort-icon');

			if (!icon.length) return;

			if (sortState.key === key) {
				icon.text(sortState.dir === 'desc' ? '↓' : '↑');
			} else {
				icon.text('↕');
			}
		});
	}

	/* ---------- RENDER ---------- */

	function renderTasks() {
		const body = $('#dknm-adb-body').empty();

		if (!tasksList.length) {
			body.append($('<tr>').append($('<td colspan="4">').text(t9n.noTasks)));
			updateSortIcons();
			return;
		}

		const sorted = applySort(tasksList);

		sorted.forEach(t => {
			body.append(`
				<tr data-id="${t.id}" class="${t.completed ? 'dknm-adb-completed-row' : ''}">
					<td>
						<a href="#" class="dknm-adb-view">${escapeHtml(t.title)}</a>
					</td>
					<td>${escapeHtml(t.assigned_name)}</td>
					<td>${escapeHtml(t.due_date_display || '—')}</td>
					<td>${parseInt(t.priority || 0, 10) || ''}</td>
				</tr>
			`);
		});

		updateSortIcons();
	}

	/* ---------- MODALS ---------- */

	function openEditModal(task = null) {
		const isEdit = task && task.id;

		$('#dknm-adb-task-id').val(isEdit ? task.id : 0);
		$('#dknm-adb-title').val(isEdit ? task.title : '');
		$('#dknm-adb-description').val(isEdit ? task.description : '');
		$('#dknm-adb-related-search').val(isEdit ? (task.related_title || '') : '');
		$('#dknm-adb-related-id').val(isEdit ? (task.related_id || '') : '');
		$('#dknm-adb-assigned-user').val(isEdit ? task.assigned_user_id : DKNMADB.currentUserId);
		$('#dknm-adb-due-date').val(isEdit ? (task.due_date || '') : '');
		$('#dknm-adb-priority').val(isEdit ? task.priority : 3);
		$('#dknm-adb-completed').prop('checked', isEdit ? !!task.completed : false);

		const buttons = {};
		buttons[isEdit ? t9n.update : t9n.add] = saveTask;

		if (isEdit) {
			buttons[t9n.delete] = function () {
				if (!confirm(t9n.confirmDelete)) return;
				deleteTask(task.id);
			};
		}

		buttons[t9n.cancel] = function () {
			$(this).dialog('close');
		};

		$('#dknm-adb-modal').dialog({
			modal: true,
			width: 620,
			title: isEdit ? t9n.edit : t9n.add,
			buttons: buttons
		});
	}

	function openViewModal(task) {
		if (!task || !task.id) return;

		$('#dknm-adb-view-task-id').val(task.id);
		$('#dknm-adb-view-title').text(task.title || '');
		$('#dknm-adb-view-description').text(task.description || '');
		$('#dknm-adb-view-assigned').text(task.assigned_name || '');
		$('#dknm-adb-view-due').text(task.due_date_display || '—');
		$('#dknm-adb-view-priority').text(task.priority || '');
		$('#dknm-adb-view-completed-text').text(task.completed ? t9n.yes : t9n.no);

		if (task.related_edit_link && task.related_title) {
			$('#dknm-adb-view-related-link')
				.attr('href', task.related_edit_link)
				.text(task.related_title);
			$('#dknm-adb-view-related-row').show();
		} else {
			$('#dknm-adb-view-related-row').hide();
		}

		$('#dknm-adb-view-modal').dialog({
			modal: true,
			width: 620,
			title: t9n.view,
			buttons: {
				[t9n.edit]: function () {
					$(this).dialog('close');
					openEditModal(task);
				},
				[t9n.close]: function () {
					$(this).dialog('close');
				}
			}
		});
	}

	/* ---------- AJAX ---------- */

	function fetchTasks() {
		$.post(DKNMADB.ajaxUrl, {
			action: 'dknm_adb_list',
			nonce: DKNMADB.nonce,
			include_completed: includeCompleted ? 1 : 0
		}, function (resp) {

			tasksList = [];
			Object.keys(tasksById).forEach(k => delete tasksById[k]);

			if (!resp.success || !resp.data) {
				renderTasks();
				return;
			}

			resp.data.forEach(t => {
				tasksById[t.id] = t;
				tasksList.push(t);
			});

			renderTasks();
		});
	}

	function saveTask() {
		$.post(DKNMADB.ajaxUrl, {
			action: 'dknm_adb_save',
			nonce: DKNMADB.nonce,
			id: $('#dknm-adb-task-id').val(),
			title: $('#dknm-adb-title').val(),
			description: $('#dknm-adb-description').val(),
			related_post_id: $('#dknm-adb-related-id').val(),
			assigned_user_id: $('#dknm-adb-assigned-user').val(),
			due_date: $('#dknm-adb-due-date').val(),
			priority: $('#dknm-adb-priority').val(),
			completed: $('#dknm-adb-completed').is(':checked') ? 1 : 0
		}, function () {
			$('#dknm-adb-modal').dialog('close');
			fetchTasks();
		});
	}

	function deleteTask(id) {
		$.post(DKNMADB.ajaxUrl, {
			action: 'dknm_adb_delete',
			nonce: DKNMADB.nonce,
			id: id
		}, function () {
			$('#dknm-adb-modal').dialog('close');
			fetchTasks();
		});
	}

	/* ---------- EVENTS ---------- */

	$('#dknm-adb-add').on('click', () => openEditModal());

	$('#dknm-adb-view-completed').on('change', function () {
		includeCompleted = $(this).is(':checked');
		fetchTasks();
	});

	$('#dknm-adb-body').on('click', '.dknm-adb-view', function (e) {
		e.preventDefault();
		const id = $(this).closest('tr').data('id');
		openViewModal(tasksById[id]);
	});

	$('#dknm-adb-table thead').on('click', 'th.dknm-adb-sort', function () {
		const key = $(this).data('sort');

		if (sortState.key === key) {
			sortState.dir = (sortState.dir === 'asc') ? 'desc' : 'asc';
		} else {
			sortState.key = key;
			sortState.dir = 'asc';
		}

		renderTasks();
	});

	$('#dknm-adb-related-search').autocomplete({
		minLength: 2,
		appendTo: '#dknm-adb-modal',
		source(request, response) {
			$.post(DKNMADB.ajaxUrl, {
				action: 'dknm_adb_search_posts',
				nonce: DKNMADB.nonce,
				term: request.term
			}, function (resp) {
				response(resp.success ? resp.data : []);
			});
		},
		select(event, ui) {
			$('#dknm-adb-related-id').val(ui.item.id);
		}
	});

	/* ---------- INIT ---------- */

	fetchTasks();
});