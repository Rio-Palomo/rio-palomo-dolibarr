(function () {
	'use strict';

	function initReservationEstimate() {
		var cabin = document.querySelector('select[name="fk_cabin"]');
		var checkIn = document.querySelector('input[name="check_in"]');
		var checkOut = document.querySelector('input[name="check_out"]');
		var breakfast = document.querySelector('input[name="include_breakfast"]');
		var breakfastPrice = document.querySelector('input[name="breakfast_price"]');
		var card = document.getElementById('reservation-estimate');
		if (!cabin || !checkIn || !checkOut || !breakfast || !card) return;

		var nightsOutput = document.getElementById('estimate-nights');
		var cabinOutput = document.getElementById('estimate-cabin-amount');
		var breakfastOutput = document.getElementById('estimate-breakfast-amount');
		var totalOutput = document.getElementById('estimate-total');

		function parseDate(value) {
			var parts = value.match(/^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/);
			if (!parts) return null;
			return new Date(Date.UTC(Number(parts[1]), Number(parts[2]) - 1, Number(parts[3])));
		}

		function formatAmount(value) {
			var currency = card.getAttribute('data-currency') || 'MXN';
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

		function updateEstimate() {
			var start = parseDate(checkIn.value);
			var end = parseDate(checkOut.value);
			var option = cabin.options[cabin.selectedIndex];
			var nights = 0;
			if (start && end && end > start) {
				nights = Math.round((end.getTime() - start.getTime()) / 86400000);
			}

			var cabinRate = option ? Number(option.getAttribute('data-nightly')) || 0 : 0;
			var breakfastIncluded = option && option.getAttribute('data-breakfast-available') === '1';
			var breakfastRate = breakfastIncluded ? (Number(option.getAttribute('data-breakfast-nightly')) || 0) : (Number(breakfastPrice && breakfastPrice.value) || 0);
			var offersBreakfast = option && option.getAttribute('data-breakfast-available') === '1';

			var cabinAmount = cabinRate * nights;
			var breakfastAmount = breakfast.checked && (offersBreakfast || (breakfastPrice && breakfastPrice.value !== '')) ? breakfastRate * nights : 0;
			nightsOutput.textContent = String(nights);
			cabinOutput.textContent = formatAmount(cabinAmount);
			breakfastOutput.textContent = formatAmount(breakfastAmount);
			totalOutput.textContent = formatAmount(cabinAmount + breakfastAmount);
		}

		[cabin, checkIn, checkOut, breakfast, breakfastPrice].filter(Boolean).forEach(function (element) {
			element.addEventListener('change', updateEstimate);
			element.addEventListener('input', updateEstimate);
		});
		updateEstimate();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initReservationEstimate);
	} else {
		initReservationEstimate();
	}
})();
