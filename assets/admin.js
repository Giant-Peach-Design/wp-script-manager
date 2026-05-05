(function () {
	function syncTypeRows() {
		var select = document.querySelector('[data-gp-type-select]');
		if (!select) return;
		var current = select.value;
		document.querySelectorAll('[data-gp-type-row]').forEach(function (row) {
			var types = row.getAttribute('data-gp-type-row').split(',');
			row.style.display = types.indexOf(current) === -1 ? 'none' : '';
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		var select = document.querySelector('[data-gp-type-select]');
		if (select) {
			select.addEventListener('change', syncTypeRows);
			syncTypeRows();
		}
	});
})();
