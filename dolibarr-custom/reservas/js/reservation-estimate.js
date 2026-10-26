(function () {
	'use strict';

	function initReservationEstimate() {
		var resource = document.querySelector('select[name="resource_choice"]');
		var checkIn = document.querySelector('input[name="check_in"]');
		var checkOut = document.querySelector('input[name="check_out"]');
		var stayDays = document.querySelector('input[name="stay_days"]');
		var breakfast = document.querySelector('input[name="include_breakfast"]');
		var card = document.getElementById('reservation-estimate');
		if (!resource || !checkIn || !checkOut || !stayDays || !breakfast || !card) return;

		var rateOutput = document.getElementById('estimate-rate');
		var nightsOutput = document.getElementById('estimate-nights');
		var cabinOutput = document.getElementById('estimate-cabin-amount');
		var breakfastOutput = document.getElementById('estimate-breakfast-amount');
		var totalOutput = document.getElementById('estimate-total');
		var breakfastOptionRow = document.getElementById('reservation-breakfast-option');
		var breakfastIncludedRow = document.getElementById('reservation-breakfast-included');
		var breakfastEstimateRow = document.getElementById('reservation-estimate-breakfast-row');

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
		}

		function updateEstimate() {
			var option = resource.options[resource.selectedIndex];
			var nights = countNights(checkIn.value, checkOut.value);
			var rate = option ? Number(option.getAttribute('data-price')) || 0 : 0;
			var period = option ? option.getAttribute('data-rate-period') : '';
			var isCabin = period === 'night';
			var breakfastIncluded = isCabin && option.getAttribute('data-breakfast-included') === '1';
			var breakfastAvailable = isCabin && option.getAttribute('data-breakfast-available') === '1';
			var breakfastRate = isCabin ? Number(option.getAttribute('data-breakfast-nightly')) || 0 : 0;

			if (breakfastIncluded) {
				breakfast.checked = false;
				breakfast.disabled = true;
				breakfastOptionRow.style.display = 'none';
				breakfastIncludedRow.style.display = '';
				breakfastEstimateRow.style.display = '';
				breakfastOutput.textContent = card.getAttribute('data-included-label') || 'Incluido';
			} else {
				breakfast.disabled = !breakfastAvailable;
				if (!breakfastAvailable) breakfast.checked = false;
				breakfastOptionRow.style.display = breakfastAvailable ? '' : 'none';
				breakfastIncludedRow.style.display = 'none';
				breakfastEstimateRow.style.display = breakfastAvailable ? '' : 'none';
				breakfastOutput.textContent = formatAmount(breakfast.checked ? breakfastRate * nights : 0);
			}

			var accommodationAmount = isCabin ? rate * nights : (option && option.value ? rate : 0);
			var breakfastAmount = breakfastAvailable && breakfast.checked ? breakfastRate * nights : 0;
			rateOutput.textContent = option && option.value
				? formatAmount(rate) + (isCabin ? ' / ' + (card.getAttribute('data-nightly-label') || 'noche') : '')
				: '—';
			nightsOutput.textContent = String(nights || (parseInt(stayDays.value, 10) || 0));
			cabinOutput.textContent = formatAmount(accommodationAmount);
			if (!breakfastIncluded) breakfastOutput.textContent = formatAmount(breakfastAmount);
			totalOutput.textContent = formatAmount(accommodationAmount + breakfastAmount);
		}

		[resource, breakfast].forEach(function (element) {
			element.addEventListener('change', updateEstimate);
			element.addEventListener('input', updateEstimate);
		});
		stayDays.addEventListener('input', function () {
			updateCheckoutFromDuration();
			updateEstimate();
		});
		stayDays.addEventListener('change', function () {
			updateCheckoutFromDuration();
			updateEstimate();
		});
		checkIn.addEventListener('input', function () {
			updateCheckoutFromDuration();
			updateEstimate();
		});
		checkIn.addEventListener('change', function () {
			updateCheckoutFromDuration();
			updateEstimate();
		});
		checkOut.addEventListener('input', function () {
			updateDurationFromCheckout();
			updateEstimate();
		});
		checkOut.addEventListener('change', function () {
			updateDurationFromCheckout();
			updateEstimate();
		});

		var initialNights = countNights(checkIn.value, checkOut.value);
		if (initialNights > 0) stayDays.value = String(initialNights);
		updateEstimate();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initReservationEstimate);
	} else {
		initReservationEstimate();
	}
})();
