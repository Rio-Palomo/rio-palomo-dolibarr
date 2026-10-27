(function () {
	'use strict';

	function initReservationEstimate() {
		var bookingForm = document.getElementById('reservation-booking-form');
		if (!bookingForm) return;
		var resource = bookingForm.querySelector('select[name="resource_choice"]');
		var checkIn = bookingForm.querySelector('input[name="check_in"]');
		var checkOut = bookingForm.querySelector('input[name="check_out"]');
		var availabilityForm = document.querySelector('.reservation-availability__search');
		var availabilityCheckIn = availabilityForm && availabilityForm.querySelector('input[name="check_in"]');
		var availabilityCheckOut = availabilityForm && availabilityForm.querySelector('input[name="check_out"]');
		var availabilityCategory = availabilityForm && availabilityForm.querySelector('select[name="resource_category"]');
		var stayDays = bookingForm.querySelector('input[name="stay_days"]');
		var breakfast = bookingForm.querySelector('input[name="include_breakfast"]');
		var card = document.getElementById('reservation-estimate');
		if (!resource || !checkIn || !checkOut || !stayDays || !breakfast || !card) return;

		var rateOutput = document.getElementById('estimate-rate');
		var nightsOutput = document.getElementById('estimate-nights');
		var cabinOutput = document.getElementById('estimate-cabin-amount');
		var breakfastOutput = document.getElementById('estimate-breakfast-amount');
		var totalOutput = document.getElementById('estimate-total');
		var breakfastOptionRow = document.getElementById('reservation-breakfast-option');
		var breakfastEstimateRow = document.getElementById('reservation-estimate-breakfast-row');
		var availabilityTimer;

		function dateParts(value) {
			var match = value.match(/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/);
			return match ? match.slice(1).map(Number) : null;
		}

		function countNights(startValue, endValue) {
			var start = dateParts(startValue);
			var end = dateParts(endValue);
			if (!start || !end) return 0;
			var startDay = Date.UTC(start[0], start[1] - 1, start[2]);
			var endDay = Date.UTC(end[0], end[1] - 1, end[2]);
			return Math.max(0, Math.round((endDay - startDay) / 86400000));
		}

		function formatAmount(value) {
			var currency = card.getAttribute('data-currency') || 'CRC';
			try {
				return new Intl.NumberFormat(document.documentElement.lang || 'es-MX', {
					style: 'currency',
					currency: currency,
					minimumFractionDigits: 2,
					maximumFractionDigits: 2
				}).format(value);
			} catch (error) {
				return value.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
			}
		}

		function updateCheckoutFromDuration() {
			var start = dateParts(checkIn.value);
			var nights = parseInt(stayDays.value, 10);
			if (!start || !Number.isFinite(nights) || nights < 1) return;
			var checkoutDate = new Date(Date.UTC(start[0], start[1] - 1, start[2] + nights));
			var year = checkoutDate.getUTCFullYear();
			var month = String(checkoutDate.getUTCMonth() + 1).padStart(2, '0');
			var day = String(checkoutDate.getUTCDate()).padStart(2, '0');
			stayDays.value = String(nights);
			checkOut.value = year + '-' + month + '-' + day + 'T' + String(start[3]).padStart(2, '0') + ':' + String(start[4]).padStart(2, '0');
			if (availabilityCheckIn && availabilityCheckOut) {
				availabilityCheckIn.value = checkIn.value;
				availabilityCheckOut.value = checkOut.value;
			}
		}

		function updateDurationFromCheckout() {
			var nights = countNights(checkIn.value, checkOut.value);
			if (nights > 0) stayDays.value = String(nights);
			else {
				var option = resource.options[resource.selectedIndex];
				if (option && option.getAttribute('data-rate-period') === 'night') {
					stayDays.value = '1';
					updateCheckoutFromDuration();
				}
			}
			if (availabilityCheckIn && availabilityCheckOut) {
				availabilityCheckIn.value = checkIn.value;
				availabilityCheckOut.value = checkOut.value;
			}
		}

		function updateEstimate() {
			var option = resource.options[resource.selectedIndex];
			var nights = countNights(checkIn.value, checkOut.value);
			var rate = option ? Number(option.getAttribute('data-price')) || 0 : 0;
			var period = option ? option.getAttribute('data-rate-period') : '';
			var isCabin = period === 'night' || !!(option && option.value.indexOf('cabina:') === 0);
			var breakfastRate = isCabin ? Number(option.getAttribute('data-breakfast-nightly')) || 0 : 0;

			breakfast.disabled = !isCabin;
			if (!isCabin) breakfast.checked = false;
			breakfastOptionRow.style.display = isCabin ? '' : 'none';
			breakfastEstimateRow.style.display = isCabin ? '' : 'none';
			breakfastOutput.textContent = formatAmount(breakfast.checked ? breakfastRate * nights : 0);

			var accommodationAmount = isCabin ? rate * nights : (option && option.value ? rate : 0);
			var breakfastAmount = isCabin && breakfast.checked ? breakfastRate * nights : 0;
			rateOutput.textContent = option && option.value
				? formatAmount(rate) + (isCabin ? ' / ' + (card.getAttribute('data-nightly-label') || 'noche') : '')
				: '—';
			nightsOutput.textContent = String(nights || (parseInt(stayDays.value, 10) || 0));
			cabinOutput.textContent = formatAmount(accommodationAmount);
			breakfastOutput.textContent = formatAmount(breakfastAmount);
			totalOutput.textContent = formatAmount(accommodationAmount + breakfastAmount);
		}

		function refreshCabinAvailability() {
			if (!availabilityForm || !availabilityCheckIn || !availabilityCheckOut || !availabilityCategory || availabilityCategory.value !== 'cabina') return;
			var nights = countNights(availabilityCheckIn.value, availabilityCheckOut.value);
			if (nights < 1) return;
			var start = availabilityCheckIn.value.replace('T', ' ') + ':00';
			var end = availabilityCheckOut.value.replace('T', ' ') + ':00';
			var periodsByCabin = window.reservationCabinPeriods || {};
			var unavailableByValue = {};
			Array.prototype.forEach.call(resource.querySelectorAll('optgroup[data-resource-category="cabina"] option'), function (option) {
				if (!option.value) return;
				var cabinId = option.value.split(':')[1];
				var periods = periodsByCabin[cabinId] || [];
				var unavailable = periods.some(function (period) {
					var currentBookingId = bookingForm.querySelector('input[name="id"]');
					if (currentBookingId && period.booking_id && Number(period.booking_id) === Number(currentBookingId.value)) return false;
					return period.start < end && period.end > start;
				});
				unavailableByValue[option.value] = unavailable;
				option.disabled = unavailable;
				var baseText = option.textContent.replace(/ — Ocupada$/, '');
				option.textContent = baseText + (unavailable ? ' — Ocupada' : '');
				if (unavailable && option.selected) {
					resource.value = '';
					resource.dispatchEvent(new Event('change', { bubbles: true }));
				}
			});

			var results = document.getElementById('reservation-cabin-results');
			if (!results) return;
			var availableCount = 0;
			var cabinCards = results.querySelectorAll('[data-cabin-card-value]');
			cabinCards.forEach(function (cabinCard) {
				var unavailable = !!unavailableByValue[cabinCard.getAttribute('data-cabin-card-value')];
				var status = cabinCard.querySelector('.reservation-cabin-card__status');
				var selectButton = cabinCard.querySelector('[data-cabin-value]');
				var unavailableMessage = cabinCard.querySelector('.reservation-cabin-card__unavailable');
				cabinCard.classList.toggle('is-busy', unavailable);
				cabinCard.classList.toggle('is-available', !unavailable);
				status.textContent = unavailable ? 'Ocupada' : 'Disponible';
				if (unavailable) {
					if (selectButton) selectButton.remove();
					if (!unavailableMessage) {
						unavailableMessage = document.createElement('span');
						unavailableMessage.className = 'reservation-cabin-card__unavailable';
						unavailableMessage.textContent = 'No disponible en este periodo';
						cabinCard.appendChild(unavailableMessage);
					}
				} else {
					availableCount++;
					if (unavailableMessage) unavailableMessage.remove();
					if (!selectButton) {
						selectButton = document.createElement('button');
						selectButton.type = 'button';
						selectButton.className = 'button reservation-cabin-card__select';
						selectButton.setAttribute('data-cabin-value', cabinCard.getAttribute('data-cabin-card-value'));
						selectButton.textContent = 'Seleccionar cabina';
						cabinCard.appendChild(selectButton);
					}
				}
			});
			var summary = results.querySelector('.reservation-cabin-results__heading p');
			if (summary) summary.textContent = availableCount + ' de ' + cabinCards.length + ' libres para estas fechas';
			var dateMessage = document.querySelector('.reservation-availability__message');
			if (dateMessage) dateMessage.textContent = 'Disponibilidad actualizada para ' + availabilityCheckIn.value.slice(0, 10) + ' al ' + availabilityCheckOut.value.slice(0, 10) + '.';
		}

		function scheduleAvailabilityRefresh() {
			if (!availabilityForm || !availabilityCategory || availabilityCategory.value !== 'cabina') return;
			window.clearTimeout(availabilityTimer);
			availabilityTimer = window.setTimeout(refreshCabinAvailability, 0);
		}

		[resource, breakfast].forEach(function (element) {
			element.addEventListener('change', updateEstimate);
			element.addEventListener('input', updateEstimate);
		});
		stayDays.addEventListener('input', function () {
			updateCheckoutFromDuration();
			updateEstimate();
			scheduleAvailabilityRefresh();
		});
		stayDays.addEventListener('change', function () {
			updateCheckoutFromDuration();
			updateEstimate();
			scheduleAvailabilityRefresh();
		});
		checkIn.addEventListener('input', function () {
			updateCheckoutFromDuration();
			updateEstimate();
			scheduleAvailabilityRefresh();
		});
		checkIn.addEventListener('change', function () {
			updateCheckoutFromDuration();
			updateEstimate();
			scheduleAvailabilityRefresh();
		});
		checkOut.addEventListener('input', function () {
			updateDurationFromCheckout();
			updateEstimate();
			scheduleAvailabilityRefresh();
		});
		checkOut.addEventListener('change', function () {
			updateDurationFromCheckout();
			updateEstimate();
			scheduleAvailabilityRefresh();
		});
		if (availabilityCheckIn && availabilityCheckOut) {
			availabilityCheckIn.addEventListener('input', function () {
				checkIn.value = availabilityCheckIn.value;
				updateCheckoutFromDuration();
				updateEstimate();
				scheduleAvailabilityRefresh();
			});
			availabilityCheckIn.addEventListener('change', function () {
				checkIn.value = availabilityCheckIn.value;
				updateCheckoutFromDuration();
				updateEstimate();
				scheduleAvailabilityRefresh();
			});
			availabilityCheckOut.addEventListener('input', function () {
				checkOut.value = availabilityCheckOut.value;
				updateDurationFromCheckout();
				updateEstimate();
				scheduleAvailabilityRefresh();
			});
			availabilityCheckOut.addEventListener('change', function () {
				checkOut.value = availabilityCheckOut.value;
				updateDurationFromCheckout();
				updateEstimate();
				scheduleAvailabilityRefresh();
			});
			availabilityCategory.addEventListener('change', scheduleAvailabilityRefresh);
		}

		var initialNights = countNights(checkIn.value, checkOut.value);
		if (initialNights > 0) stayDays.value = String(initialNights);
		if (availabilityCheckIn && availabilityCheckOut) {
			availabilityCheckIn.value = checkIn.value;
			availabilityCheckOut.value = checkOut.value;
		}
		updateEstimate();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initReservationEstimate);
	} else {
		initReservationEstimate();
	}
})();
