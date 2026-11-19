(function () {
	'use strict';

	function initAvailabilityDateSubmit() {
		var form = document.querySelector('.reservation-availability__search');
		var date = form && form.querySelector('input[name="check_in_date"]');
		var button = form && form.querySelector('button[name="availability_search"]');
		var category = document.getElementById('reservation-resource-category');
		if (!form) return;
		if (category) {
			category.addEventListener('change', function () {
				form.noValidate = true;
				form.submit();
			});
		}
		if (!date || !button || !category || category.value !== 'rancho') return;

		var submitted = false;
		date.addEventListener('change', function () {
			if (!date.value || submitted) return;
			submitted = true;
			if (form.requestSubmit) {
				form.requestSubmit(button);
			} else {
				var search = document.createElement('input');
				search.type = 'hidden';
				search.name = 'availability_search';
				search.value = '1';
				form.appendChild(search);
				form.submit();
			}
		});
	}

	function initResourceSelection() {
		var choice = document.querySelector('[name="resource_choice"]');
		var type = document.querySelector('[name="resource_type"]');
		var space = document.querySelector('[name="fk_space"]');
		var category = document.getElementById('reservation-resource-category');
		var categoryPost = document.getElementById('reservation-resource-category-value');
		if (!choice || !type || !space || !category || !categoryPost) return;

		function sync() {
			var selected = choice.value.split(':');
			type.value = selected[0] || '';
			space.value = selected[1] || '';
			document.querySelectorAll('[data-cabin-card-value]').forEach(function (card) {
				var isSelected = card.getAttribute('data-cabin-card-value') === choice.value;
				card.classList.toggle('is-selected', isSelected);
				var button = card.querySelector('.reservation-cabin-card__select');
				var status = card.querySelector('.reservation-cabin-card__status');
				if (isSelected && status && !card.classList.contains('is-busy')) status.textContent = 'Seleccionado';
				else if (status && !card.classList.contains('is-busy')) status.textContent = 'Disponible';
				if (button) button.textContent = isSelected ? (selected[0] === 'rancho' ? 'Rancho seleccionado' : 'Cabina seleccionada') : (selected[0] === 'rancho' ? 'Seleccionar rancho' : 'Seleccionar cabina');
			});
		}

		function filterResources() {
			var selectedCategory = category.value;
			choice.querySelectorAll('optgroup').forEach(function (group) {
				group.hidden = group.getAttribute('data-resource-category') !== selectedCategory;
			});
			if (choice.selectedOptions.length && choice.selectedOptions[0].parentElement.getAttribute('data-resource-category') !== selectedCategory) choice.value = '';
			categoryPost.value = selectedCategory;
			sync();
		}

		category.addEventListener('change', filterResources);
		choice.addEventListener('change', sync);
		document.addEventListener('click', function (event) {
			var button = event.target.closest('[data-space-value], [data-cabin-value]');
			if (!button) return;
			var value = button.getAttribute('data-space-value') || button.getAttribute('data-cabin-value');
			var wasSelected = choice.value === value;
			category.value = value.split(':')[0];
			filterResources();
			choice.value = wasSelected ? '' : value;
			sync();
			choice.dispatchEvent(new Event('change', { bubbles: true }));
			choice.scrollIntoView({ behavior: 'smooth', block: 'center' });
		});
		filterResources();
		sync();
	}

	function initReservationList() {
		var input = document.getElementById('reservation-search');
		var table = input && input.closest('form').nextElementSibling;
		var sort = document.getElementById('reservation-sort-select');
		if (!input || !table || !sort) return;

		var rows = Array.prototype.slice.call(table.querySelectorAll('tr.oddeven'));
		function filterRows() {
			var term = input.value.trim().toLocaleLowerCase();
			rows.forEach(function (row) {
				row.hidden = term !== '' && row.textContent.toLocaleLowerCase().indexOf(term) === -1;
			});
		}

		input.addEventListener('input', filterRows);
		sort.addEventListener('change', function () {
			var direction = document.querySelector('#reservation-sort input[name="sort_direction"]').value;
			var url = new URL(window.location.href);
			url.searchParams.set('sort_by', sort.value);
			url.searchParams.set('sort_direction', direction);
			window.location.href = url.toString();
		});
		filterRows();
	}

	initAvailabilityDateSubmit();
	initResourceSelection();
	initReservationList();
}());
