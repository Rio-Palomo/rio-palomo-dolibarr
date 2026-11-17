(function () {
	'use strict';

	function initReservationEstimate() {
		var bookingForm = document.getElementById('reservation-booking-form');
		if (!bookingForm) return;
		var resource = bookingForm.querySelector('select[name="resource_choice"]');
		var checkIn = bookingForm.querySelector('input[name="check_in_date"]');
		var checkOut = bookingForm.querySelector('input[name="check_out_date"]');
		var availabilityForm = document.querySelector('.reservation-availability__search');
		var availabilityCheckIn = availabilityForm && availabilityForm.querySelector('input[name="check_in_date"]');
		var availabilityCheckOut = availabilityForm && availabilityForm.querySelector('input[name="check_out_date"]');
		var availabilityCategory = availabilityForm && availabilityForm.querySelector('select[name="resource_category"]');
		var passTypeSelect = bookingForm.querySelector('select[name="pass_type"]');
		var passTypeHidden = passTypeSelect || bookingForm.querySelector('input[name="pass_type"]');
		var stayDays = bookingForm.querySelector('input[name="stay_days"]');
		var stayDaysRow = document.getElementById('reservation-nights-row');
		var breakfast = bookingForm.querySelector('input[name="include_breakfast"]');
		var breakfastPrice = bookingForm.querySelector('input[name="breakfast_price"]');
		var disableReservationDiscount = bookingForm.querySelector('input[name="disable_reservation_discount"]');
		var card = document.getElementById('reservation-estimate');
		if (!resource || !checkIn || !checkOut || !stayDays || !breakfast || !card) return;

		var rateOutput = document.getElementById('estimate-rate');
		var nightsOutput = document.getElementById('estimate-nights');
		var cabinOutput = document.getElementById('estimate-cabin-amount');
		var breakfastOutput = document.getElementById('estimate-breakfast-amount');
		var breakfastIncludedOutput = document.getElementById('estimate-breakfast-included');
		var totalOutput = document.getElementById('estimate-total');
		var tariffTotalOutput = document.getElementById('estimate-tariff-total');
		var breakfastOptionRow = document.getElementById('reservation-breakfast-option');
		var breakfastPriceRow = document.getElementById('reservation-breakfast-price-row');
		var breakfastEstimateRow = document.getElementById('reservation-estimate-breakfast-row');
		var discountEstimateRow = document.getElementById('reservation-estimate-discount-row');
		var weekdayOverrideRow = document.getElementById('reservation-weekday-discount-override-row');
		var discountOverrideLabel = document.getElementById('reservation-discount-override-label');
		var availabilityTimer;
		var isRancho = card.getAttribute('data-is-ranch') === '1';

		function dateParts(value) {
			var match = value.match(/^(\d{4})-(\d{2})-(\d{2})(?:T(\d{2}):(\d{2}))?$/);
			return match ? [Number(match[1]), Number(match[2]), Number(match[3]), Number(match[4] || 0), Number(match[5] || 0)] : null;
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
			if (!start || !Number.isFinite(nights)) return;
			var isDayPass = passTypeHidden && passTypeHidden.value === 'day';
			if (isDayPass) nights = 0;
			else if (nights < 1) nights = 1;
			var checkoutDate = new Date(Date.UTC(start[0], start[1] - 1, start[2] + nights));
			var year = checkoutDate.getUTCFullYear();
			var month = String(checkoutDate.getUTCMonth() + 1).padStart(2, '0');
			var day = String(checkoutDate.getUTCDate()).padStart(2, '0');
			stayDays.value = String(isDayPass ? 1 : nights);
			checkOut.value = year + '-' + month + '-' + day;
			if (availabilityCheckIn && availabilityCheckOut) {
				availabilityCheckIn.value = checkIn.value;
				availabilityCheckOut.value = checkOut.value;
			}
		}

		function updateDurationFromCheckout() {
			if (!passTypeHidden.value) {
				var selectedRangeNights = countNights(checkIn.value, checkOut.value);
				stayDays.value = String(Math.max(1, selectedRangeNights));
				if (availabilityCheckIn && availabilityCheckOut) { availabilityCheckIn.value = checkIn.value; availabilityCheckOut.value = checkOut.value; }
				return;
			}
			if (passTypeHidden && passTypeHidden.value === 'day') {
				checkOut.value = checkIn.value;
				stayDays.value = '1';
				if (availabilityCheckIn && availabilityCheckOut) { availabilityCheckIn.value = checkIn.value; availabilityCheckOut.value = checkOut.value; }
				return;
			}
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
			var breakfastIncluded = isCabin && option.getAttribute('data-breakfast-included') === '1';
			var breakfastRate = isCabin ? (breakfastIncluded ? (Number(option.getAttribute('data-breakfast-nightly')) || 0) : (Number(breakfastPrice && breakfastPrice.value) || 0)) : 0;
			var discount = window.reservationDiscount || { minNights: 3, percent: 0, passType: 'overnight' };
			discount.passType = passTypeHidden.value;
			var billableNights = discount.passType === 'day' ? 1 : nights;
			if (isCabin && card.getAttribute('data-default-breakfast') === '1' && option.getAttribute('data-breakfast-default-applied') !== '1') {
				if (!breakfast.dataset.userChanged) breakfast.checked = breakfastIncluded;
				option.setAttribute('data-breakfast-default-applied', '1');
			}
			breakfast.disabled = !isCabin;
			if (!isCabin) breakfast.checked = false;
			breakfastOptionRow.style.display = isCabin ? '' : 'none';
			if (breakfastPriceRow) breakfastPriceRow.style.display = isCabin && breakfast.checked && !breakfastIncluded ? '' : 'none';
			if (breakfastPrice) breakfastPrice.required = isCabin && breakfast.checked && !breakfastIncluded;
			var accommodationAmount = isCabin ? rate * billableNights : (option && option.value ? rate : 0);
			var breakfastAmount = isCabin && breakfast.checked ? breakfastRate * billableNights : 0;
			var grossTotal = accommodationAmount + breakfastAmount;
			var resourceType = option && option.value ? option.value.split(':')[0] : '';
			var isCabinMultiNight = resourceType === 'cabina' && discount.passType === 'overnight' && nights > 1;
			var durationDiscountApplies = discount.passType === 'overnight' && nights >= Number(discount.minNights) && Number(discount.percent) > 0;
			var discountAmount = durationDiscountApplies && !(isCabinMultiNight && disableReservationDiscount && disableReservationDiscount.checked) ? grossTotal * Number(discount.percent) / 100 : 0;
			var selectedDiscountDays = resourceType === 'rancho' ? (discount.ranchDays || []) : (discount.cabinDays || []);
			var selectedDiscountPercent = resourceType === 'rancho' ? Number(discount.ranchPercent) : Number(discount.cabinPercent);
			var startParts = dateParts(checkIn.value);
			var weekdayDiscountDaySelected = false;
			if (option && startParts && (resourceType === 'rancho' || resourceType === 'cabina') && selectedDiscountPercent > 0) {
				var discountWeekday = new Date(Date.UTC(startParts[0], startParts[1] - 1, startParts[2])).getUTCDay();
				discountWeekday = discountWeekday === 0 ? 7 : discountWeekday;
				weekdayDiscountDaySelected = selectedDiscountDays.map(Number).indexOf(discountWeekday) !== -1;
			}
			var weekdayDiscountApplies = weekdayDiscountDaySelected && (resourceType !== 'cabina' || discount.passType === 'day' || nights === 1);
			var showDiscountOverride = isCabinMultiNight ? durationDiscountApplies : weekdayDiscountDaySelected;
			if (weekdayOverrideRow) weekdayOverrideRow.style.display = showDiscountOverride ? '' : 'none';
			if (discountOverrideLabel) discountOverrideLabel.textContent = isCabinMultiNight ? 'Anular descuento para esta reserva (Noches)' : 'Anular descuento para esta reserva (Día marcado)';
			if (!showDiscountOverride && disableReservationDiscount) disableReservationDiscount.checked = false;
			// Use the booked check-in date for weekday discounts, also for day passes.
			if (weekdayDiscountApplies && !(disableReservationDiscount && disableReservationDiscount.checked)) {
				var checkInWeekday = new Date(Date.UTC(startParts[0], startParts[1] - 1, startParts[2])).getUTCDay();
				checkInWeekday = checkInWeekday === 0 ? 7 : checkInWeekday;
				if (selectedDiscountDays.indexOf(checkInWeekday) !== -1) discountAmount += grossTotal * selectedDiscountPercent / 100;
			}
			discountAmount = Math.min(discountAmount, grossTotal);

			// Keep the breakfast status visible in the estimate for every reservation.
			if (breakfastEstimateRow) breakfastEstimateRow.style.display = isRancho ? 'none' : '';
			breakfastOutput.textContent = formatAmount(breakfast.checked ? breakfastRate * billableNights : 0);

			rateOutput.textContent = option && option.value
				? formatAmount(rate) + (isCabin ? ' / ' + (card.getAttribute('data-nightly-label') || 'noche') : '')
				: '—';
			nightsOutput.textContent = isRancho ? '1' : (discount.passType === 'day' ? '0' : String(nights || (parseInt(stayDays.value, 10) || 0)));
			cabinOutput.textContent = formatAmount(accommodationAmount);
			breakfastOutput.textContent = formatAmount(breakfastAmount);
			breakfastIncludedOutput.textContent = breakfast.checked ? 'Sí' : 'No';
			discountEstimateRow.style.display = discountAmount > 0 ? '' : 'none';
			document.getElementById('estimate-discount-amount').textContent = '−' + formatAmount(discountAmount);
			if (tariffTotalOutput) tariffTotalOutput.textContent = formatAmount(grossTotal);
			totalOutput.textContent = formatAmount(grossTotal - discountAmount);
		}

		function updatePassFields() {
			var isDayPass = passTypeHidden.value === 'day';
			if (stayDaysRow) stayDaysRow.style.display = isDayPass ? 'none' : '';
		}

		function refreshCabinAvailability() {
			if (!availabilityForm || !availabilityCheckIn || !availabilityCheckOut || !availabilityCategory || availabilityCategory.value !== 'cabina') return;
			var nights = countNights(availabilityCheckIn.value, availabilityCheckOut.value);
			var isDayPass = passTypeHidden && passTypeHidden.value === 'day';
			if (nights < 1 && !isDayPass) return;
			var schedule = window.reservationSchedule || { checkIn: '14:00', checkOut: '11:00' };
			var start = availabilityCheckIn.value + ' ' + (isDayPass ? schedule.dayCheckIn : schedule.overnightCheckIn) + ':00';
			var end = availabilityCheckOut.value + ' ' + (isDayPass ? schedule.dayCheckOut : schedule.overnightCheckOut) + ':00';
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

		[resource, breakfast, breakfastPrice, disableReservationDiscount].filter(Boolean).forEach(function (element) {
			element.addEventListener('change', updateEstimate);
			element.addEventListener('input', updateEstimate);
		});
		resource.addEventListener('change', function () {
			var option = resource.options[resource.selectedIndex];
			if (option && option.value.indexOf('cabina:') === 0 && option.getAttribute('data-breakfast-included') !== '1' && breakfastPrice) {
				breakfastPrice.value = option.getAttribute('data-breakfast-nightly') || '';
				updateEstimate();
			}
		});
		breakfast.addEventListener('change', function () {
			var option = resource.options[resource.selectedIndex];
			if (breakfast.checked && option && option.getAttribute('data-breakfast-included') !== '1' && breakfastPrice && breakfastPrice.value === '') {
				breakfastPrice.value = option.getAttribute('data-breakfast-nightly') || '';
				updateEstimate();
			}
		});
		breakfast.addEventListener('change', function () { breakfast.dataset.userChanged = '1'; });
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
			if (passTypeSelect) passTypeSelect.addEventListener('change', function () {
				var isDay = passTypeSelect.value === 'day';
				passTypeHidden.value = passTypeSelect.value;
				if (window.reservationDiscount) window.reservationDiscount.passType = passTypeSelect.value;
				if (window.reservationSchedule) window.reservationSchedule.passType = passTypeSelect.value;
				if (!passTypeHidden.value) { updateEstimate(); return; }
				var checkinLabel = document.getElementById('reservation-checkin-time');
				var checkoutLabel = document.getElementById('reservation-checkout-time');
				if (checkinLabel) checkinLabel.textContent = checkinLabel.getAttribute(isDay ? 'data-day' : 'data-overnight');
				if (checkoutLabel) checkoutLabel.textContent = checkoutLabel.getAttribute(isDay ? 'data-day' : 'data-overnight');
				updatePassFields();
				if (isDay) { checkOut.value = checkIn.value; updateDurationFromCheckout(); }
				else if (countNights(checkIn.value, checkOut.value) < 1) { stayDays.value = '1'; updateCheckoutFromDuration(); }
				updateEstimate();
				scheduleAvailabilityRefresh();
			});
		}

		var initialNights = countNights(checkIn.value, checkOut.value);
		if (!passTypeHidden.value) {
			stayDays.value = String(Math.max(1, initialNights));
		} else if (passTypeHidden.value === 'day') {
			checkOut.value = checkIn.value;
			stayDays.value = '1';
		} else if (initialNights > 0) stayDays.value = String(initialNights);
		else { stayDays.value = '1'; updateCheckoutFromDuration(); }
		if (availabilityCheckIn && availabilityCheckOut) {
			availabilityCheckIn.value = checkIn.value;
			availabilityCheckOut.value = checkOut.value;
		}
		updatePassFields();
		updateEstimate();
		scheduleAvailabilityRefresh();
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initReservationEstimate);
	} else {
		initReservationEstimate();
	}
})();
