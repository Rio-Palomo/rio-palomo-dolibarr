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
				if (button && form.requestSubmit) {
					form.requestSubmit(button);
				} else {
					var search = form.querySelector('input[name="availability_search"]');
					if (!search) {
						search = document.createElement('input');
						search.type = 'hidden';
						search.name = 'availability_search';
						form.appendChild(search);
					}
					search.value = '1';
					form.submit();
				}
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
		var app = document.querySelector('.reservas-app');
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
		if (app) app.addEventListener('click', function (event) {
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

		function filterRows() {
			var term = input.value.trim().toLocaleLowerCase();
			var currentTable = document.querySelector('.reservation-list-shell');
			if (!currentTable) return;
			currentTable.querySelectorAll('tr.oddeven').forEach(function (row) {
				row.hidden = term !== '' && row.textContent.toLocaleLowerCase().indexOf(term) === -1;
			});
		}

		input.addEventListener('input', filterRows);
		sort.addEventListener('change', function () {
			var direction = document.querySelector('#reservation-sort input[name="sort_direction"]').value;
			var url = new URL(window.location.href);
			url.searchParams.set('sort_by', sort.value);
			url.searchParams.set('sort_direction', direction);
			var app = document.querySelector('.reservas-app');
			if (window.ReservasAjax && app) window.ReservasAjax.navigate(url.toString());
			else window.location.href = url.toString();
		});
		filterRows();

		function refreshReservationStatuses() {
			if (document.hidden) return;
			// Do not let the background GET race a reservation status/create POST.
			if (window.__reservasMutationPending) return;
			if (!document.querySelector('.reservation-row[data-reservation-id]')) return;
			if (refreshingStatuses) return;
			refreshingStatuses = true;

			fetch(window.location.href, { credentials: 'same-origin', cache: 'no-store' })
				.then(function (response) {
					return response.ok ? response.text() : '';
				})
				.then(function (html) {
					if (!html) return;
					var refreshedDocument = new DOMParser().parseFromString(html, 'text/html');
					// Dolibarr rotates its CSRF token on requests. Keep the live forms
					// in sync with the token returned by this status refresh.
					var refreshedToken = refreshedDocument.querySelector('input[name="token"]');
					if (refreshedToken) {
						document.querySelectorAll('.reservas-app input[name="token"]').forEach(function (tokenInput) {
							tokenInput.value = refreshedToken.value;
						});
					}
					refreshedDocument.querySelectorAll('.reservation-row[data-reservation-id]').forEach(function (refreshedRow) {
						var id = refreshedRow.getAttribute('data-reservation-id');
						var currentRow = document.querySelector('.reservation-row[data-reservation-id="' + id + '"]');
						if (!currentRow) return;

						var refreshedStatusClass = Array.prototype.find.call(refreshedRow.classList, function (name) {
							return name.indexOf('reservation-row--') === 0;
						});
						var currentStatusClass = Array.prototype.find.call(currentRow.classList, function (name) {
							return name.indexOf('reservation-row--') === 0;
						});
						if (!refreshedStatusClass || refreshedStatusClass === currentStatusClass) return;
					Array.prototype.slice.call(currentRow.classList).forEach(function (name) {
						if (name.indexOf('reservation-row--') === 0) currentRow.classList.remove(name);
					});
					currentRow.classList.add(refreshedStatusClass);

					var currentMarker = currentRow.querySelector('.reservation-row__marker');
					var refreshedMarker = refreshedRow.querySelector('.reservation-row__marker');
					if (currentMarker && refreshedMarker) currentMarker.replaceWith(refreshedMarker);

					var currentStatusCell = currentRow.querySelector('.reservation-status-cell');
					var refreshedStatusCell = refreshedRow.querySelector('.reservation-status-cell');
					if (currentStatusCell && refreshedStatusCell && currentStatusCell.innerHTML !== refreshedStatusCell.innerHTML) currentStatusCell.replaceWith(refreshedStatusCell);
					updateCalendarStatus(refreshedDocument, id);
				});
				})
				.catch(function () {})
				.then(function () { refreshingStatuses = false; });
		}

		var refreshingStatuses = false;
		function updateCalendarStatus(refreshedDocument, id) {
			var currentCard = document.querySelector('.reservation-calendar [data-reservation-id="' + id + '"]');
			var refreshedCard = refreshedDocument.querySelector('.reservation-calendar [data-reservation-id="' + id + '"]');
			if (!currentCard || !refreshedCard) return;

			Array.prototype.slice.call(currentCard.classList).forEach(function (name) {
				if (name.indexOf('reservation-calendar__booking--') === 0) currentCard.classList.remove(name);
			});
			Array.prototype.slice.call(refreshedCard.classList).forEach(function (name) {
				if (name.indexOf('reservation-calendar__booking--') === 0) currentCard.classList.add(name);
			});
			var currentLabel = currentCard.querySelector('em');
			var refreshedLabel = refreshedCard.querySelector('em');
			if (currentLabel && refreshedLabel) currentLabel.textContent = refreshedLabel.textContent;
		}

		if (!window.__reservasStatusTimer) window.__reservasStatusTimer = window.setInterval(refreshReservationStatuses, 10000);
	}

	function initExportDateRangeValidation() {
		var form = document.getElementById('reservation-export-range-form');
		var dateFrom = document.getElementById('reservation-export-date-from');
		var dateTo = document.getElementById('reservation-export-date-to');
		if (!form || !dateFrom || !dateTo) return;

		function updateDateLimits() {
			dateTo.min = dateFrom.value || '';
			dateFrom.max = dateTo.value || '';
			var invalidRange = dateFrom.value && dateTo.value && dateFrom.value > dateTo.value;
			var message = invalidRange ? 'La fecha “Hasta” debe ser igual o posterior a “Desde”.' : '';
			dateFrom.setCustomValidity(message);
			dateTo.setCustomValidity(message);
		}

		dateFrom.addEventListener('input', updateDateLimits);
		dateFrom.addEventListener('change', updateDateLimits);
		dateTo.addEventListener('input', updateDateLimits);
		dateTo.addEventListener('change', updateDateLimits);
		form.addEventListener('submit', function (event) {
			updateDateLimits();
			if (!form.checkValidity()) {
				event.preventDefault();
				form.reportValidity();
			}
		});
		updateDateLimits();
	}

	function initCalendarSelectionDeselect() {
		var calendar = document.querySelector('.reservation-calendar');
		var app = document.querySelector('.reservas-app');
		if (!calendar || !app) return;

		app.addEventListener('click', function (event) {
			if (!event.target.closest || event.target.closest('.reservation-calendar__day, .reservation-calendar__create, a, button, input, select, textarea, form')) return;

			var selectedDay = calendar.querySelector('.reservation-calendar__day.is-selected');
			if (!selectedDay) return;
			selectedDay.classList.remove('is-selected');

			var currentUrl = new URL(window.location.href);
			currentUrl.searchParams.delete('calendar_date');
			window.history.replaceState(null, '', currentUrl.pathname + currentUrl.search + currentUrl.hash);

			var details = calendar.querySelector('.reservation-calendar__details');
			if (!details) return;
			var heading = details.querySelector('h3');
			if (heading) heading.textContent = 'Selecciona un día del calendario';
			var bookings = details.querySelector('.reservation-calendar__bookings');
			if (bookings) bookings.remove();
			var empty = details.querySelector('.reservation-calendar__empty');
			if (!empty) {
				empty = document.createElement('p');
				empty.className = 'reservation-calendar__empty';
				details.appendChild(empty);
			}
			empty.textContent = 'Selecciona un día para consultar las reservas.';
			var createLink = details.querySelector('.reservation-calendar__create');
			if (createLink) createLink.remove();
		});
	}

	window.ReservasReservationPageInit = function () {
		initAvailabilityDateSubmit();
		initResourceSelection();
		initExportDateRangeValidation();
		initCalendarSelectionDeselect();
		initReservationList();
	};
	window.ReservasReservationPageInit();
}());
