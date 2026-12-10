<?php
require_once __DIR__.'/../../main.inc.php';
require_once __DIR__.'/lib/reservas.lib.php';
require_once __DIR__.'/class/BookingRepository.php';
$langs->loadLangs(array('reservas@reservas', 'companies'));
if (!isModEnabled('reservas')) accessforbidden();
if (!$user->hasRight('reservas', 'booking', 'read')) accessforbidden();
$action = GETPOST('action', 'aZ09');
$id = GETPOSTINT('id');
if (in_array($action, array('edit', 'update'), true)) accessforbidden();
$token = newToken();
$statuses = array('pending', 'confirmed', 'in_progress', 'completed');
$bookingRepository = new ReservasBookingRepository($db, $conf->entity);
$labels = array('pending'=>'ReservationStatusPending', 'confirmed'=>'ReservationStatusConfirmed', 'in_progress'=>'ReservationStatusInProgress', 'completed'=>'ReservationStatusCompleted', 'cancelled'=>'ReservationStatusCompleted', 'no_show'=>'ReservationStatusCompleted');
$f = array('fk_soc'=>GETPOSTINT('fk_soc'), 'resource_type'=>GETPOST('resource_type', 'aZ09'), 'fk_space'=>GETPOSTINT('fk_space'), 'check_in'=>GETPOST('check_in', 'alphanohtml'), 'check_out'=>GETPOST('check_out', 'alphanohtml'), 'include_breakfast'=>GETPOSTINT('include_breakfast'), 'breakfast_price'=>GETPOST('breakfast_price', 'alphanohtml'), 'disable_reservation_discount'=>GETPOSTINT('disable_reservation_discount'), 'status'=>GETPOST('status', 'aZ09') ?: 'pending');
$resourceCategory = GETPOST('resource_category', 'aZ09');
if (!in_array($resourceCategory, array('cabina', 'rancho', 'salon'), true)) $resourceCategory = in_array($f['resource_type'], array('cabina', 'rancho', 'salon'), true) ? $f['resource_type'] : 'cabina';
$passType = GETPOST('pass_type', 'aZ09');
if (!in_array($passType, array('day', 'overnight'), true)) $passType = 'overnight';
if ($resourceCategory === 'rancho' || $f['resource_type'] === 'rancho') $passType = 'day';
$dayPass = $passType === 'day';
$checkInTime = getDolGlobalString($dayPass ? 'RESERVAS_DAY_CHECKIN_TIME' : 'RESERVAS_CHECKIN_TIME', $dayPass ? '09:00' : '14:00');
$checkOutTime = getDolGlobalString($dayPass ? 'RESERVAS_DAY_CHECKOUT_TIME' : 'RESERVAS_CHECKOUT_TIME', $dayPass ? '18:00' : '11:00');
$discountMinNights = max(1, getDolGlobalInt('RESERVAS_DISCOUNT_MIN_NIGHTS', 3));
$discountPercent = max(0, min(100, (float) getDolGlobalString('RESERVAS_DISCOUNT_PERCENT', '0')));
$ranchDiscountDayValues = explode(',', getDolGlobalString('RESERVAS_RANCH_DISCOUNT_DAYS', getDolGlobalString('RESERVAS_WEEKDAY_DISCOUNT_DAYS', '')));
$ranchDiscountDays = array_values(array_filter(array_map('intval', $ranchDiscountDayValues), function ($day) { return $day >= 1 && $day <= 5; }));
$ranchDiscountPercent = max(0, min(100, (float) getDolGlobalString('RESERVAS_RANCH_DISCOUNT_PERCENT', getDolGlobalString('RESERVAS_WEEKDAY_DISCOUNT_PERCENT', '0'))));
$cabinDiscountDays = array_values(array_filter(array_map('intval', explode(',', getDolGlobalString('RESERVAS_CABIN_DISCOUNT_DAYS', ''))), function ($day) { return $day >= 1 && $day <= 7; }));
$cabinDiscountPercent = max(0, min(100, (float) getDolGlobalString('RESERVAS_CABIN_DISCOUNT_PERCENT', '0')));
$checkInDate = GETPOST('check_in_date', 'alphanohtml');
$checkOutDate = GETPOST('check_out_date', 'alphanohtml');
if ($resourceCategory === 'rancho' || $f['resource_type'] === 'rancho') $checkOutDate = $checkInDate;
if ($checkInDate) $f['check_in'] = $checkInDate.'T'.$checkInTime;
if ($checkOutDate) $f['check_out'] = $checkOutDate.'T'.$checkOutTime;
$availabilitySearch = GETPOST('availability_search', 'int');
$availabilityStart = DateTime::createFromFormat('!Y-m-d', $checkInDate);
$availabilityEndDay = DateTime::createFromFormat('!Y-m-d', $checkOutDate);
$availabilityValid = $availabilityStart && $availabilityEndDay && $availabilityStart->format('Y-m-d') === $checkInDate && $availabilityEndDay->format('Y-m-d') === $checkOutDate && $availabilityStart <= $availabilityEndDay;
$availabilityEnd = $availabilityEndDay ? clone $availabilityEndDay : false;
if ($availabilityEnd) $availabilityEnd->modify('+1 day');
$sortBy = GETPOST('sort_by', 'aZ09');
$sortDirection = strtoupper(GETPOST('sort_direction', 'aZ09'));
$reservationSearch = trim(GETPOST('reservation_search', 'alphanohtml'));
$todayDate = dol_print_date(dol_now(), '%Y-%m-%d');
$calendarDateInput = GETPOST('calendar_date', 'alphanohtml');
$calendarDate = DateTime::createFromFormat('!Y-m-d', $calendarDateInput);
if (!$calendarDate || $calendarDate->format('Y-m-d') !== $calendarDateInput) $calendarDate = DateTime::createFromFormat('!Y-m-d', $todayDate);
$calendarMonth = clone $calendarDate;
$calendarMonth->modify('first day of this month');
$calendarMonthEnd = clone $calendarMonth;
$calendarMonthEnd->modify('last day of this month');

/* Actions */
if (in_array($action, array('add', 'delete', 'update_status'), true)) {
	if (empty($_SESSION['newtoken']) || GETPOST('token', 'alphanohtml') !== $_SESSION['newtoken']) accessforbidden();
	if ($action === 'delete') {
		if (!$user->hasRight('reservas', 'booking', 'delete')) accessforbidden();
		if ($bookingRepository->delete($id)) { header('Location: '.$_SERVER['PHP_SELF']); exit; }
		setEventMessages($db->lasterror(), null, 'errors');
	} elseif ($action === 'update_status') {
		if (!$user->hasRight('reservas', 'booking', 'write')) accessforbidden();
		$newStatus = GETPOST('new_status', 'aZ09');
		if ($id <= 0 || !in_array($newStatus, $statuses, true)) {
			setEventMessages($langs->trans('ReservationInvalidStatus'), null, 'errors');
		} else {
			$statusUpdate = $bookingRepository->updateStatus($id, $newStatus);
			if (!$statusUpdate['found']) {
				setEventMessages($langs->trans('ReservationNotFound'), null, 'errors');
			} elseif ($statusUpdate['success']) {
				header('Location: '.$_SERVER['PHP_SELF']); exit;
			} else {
				setEventMessages($db->lasterror(), null, 'errors');
			}
		}
	} else {
		if (!$user->hasRight('reservas', 'booking', 'write')) accessforbidden();
		$start = DateTime::createFromFormat('!Y-m-d\TH:i', $f['check_in']);
		$end = DateTime::createFromFormat('!Y-m-d\TH:i', $f['check_out']);
		if ($f['resource_type'] === 'rancho') {
			if ($start) $start->setTime(0, 0, 0);
			if ($end) $end->setTime(23, 59, 59);
		} else {
			if ($start) $start->setTime((int) substr($checkInTime, 0, 2), (int) substr($checkInTime, 3, 2));
			if ($end) $end->setTime((int) substr($checkOutTime, 0, 2), (int) substr($checkOutTime, 3, 2));
		}
		$errors = array();
		if (!$f['fk_soc'] || !$f['fk_space'] || !$start || !$end || $start >= $end) $errors[] = $langs->trans('ReservationRequiredFields');
		if ($dayPass && $start && $end && $start->format('Y-m-d') !== $end->format('Y-m-d')) $errors[] = 'El pase del día debe usar la misma fecha de entrada y salida.';
		// A paid night is based on calendar dates. Fixed check-in/out hours may make
		// the elapsed time shorter than 24 hours (for example 14:00 to 11:00).
		if (!$dayPass && $start && $end && $start->format('Y-m-d') >= $end->format('Y-m-d')) $errors[] = 'El pase normal requiere al menos una noche.';
		if (!in_array($f['resource_type'], array('rancho','salon','cabina'), true)) $errors[] = $langs->trans('ReservationSelectSpace');
		if ($resourceCategory !== $f['resource_type']) $errors[] = $langs->trans('ReservationSelectSpace');
		if (!in_array($f['status'], $statuses, true)) $errors[] = $langs->trans('ReservationInvalidStatus');
		$customerIsValid = !$errors && $bookingRepository->isValidCustomer($f['fk_soc']);
		if (!$errors && !$customerIsValid) $errors[] = $langs->trans('ReservationInvalidCustomerOrCabin');
		$resource = !$errors ? $bookingRepository->findResource($f['resource_type'], $f['fk_space']) : false;
		if (!$errors && !$resource) $errors[] = $langs->trans('ReservationSelectSpace');
		if (!$errors) {
			$availabilityIssues = $bookingRepository->checkAvailability($f['resource_type'], $f['fk_space'], $start, $end, $f['status']);
			foreach ($availabilityIssues as $issue) $errors[] = $issue['type'] === 'unavailable' ? $langs->trans('ReservationSpaceUnavailable') : $issue['message'];
		}
		if (!$errors) {
			$activeDiscountDays = $f['resource_type'] === 'rancho' ? $ranchDiscountDays : $cabinDiscountDays;
			$activeDiscountPercent = $f['resource_type'] === 'rancho' ? $ranchDiscountPercent : $cabinDiscountPercent;
			$pricing = reservasCalculatePricing($f['resource_type'], $start, $end, (float) $resource->price, (bool) $f['include_breakfast'], (float) ($resource->breakfast_price ?? 0), $f['breakfast_price'], (bool) ($resource->includes_breakfast ?? 0), $dayPass, (bool) $f['disable_reservation_discount'], $discountMinNights, $discountPercent, $activeDiscountDays, $activeDiscountPercent);
			if ($pricing['error']) $errors[] = $langs->trans($pricing['error']);
			$breakfast = $pricing['breakfast'];
			$breakfastAmount = $pricing['breakfastAmount'];
			$discountAmount = $pricing['discountAmount'];
			$total = $pricing['total'];
			if ($errors) { setEventMessages('', $errors, 'errors'); }
			elseif ($bookingRepository->create(array(
				'customer_id' => $f['fk_soc'],
				'resource_type' => $f['resource_type'],
				'resource_id' => $f['fk_space'],
				'check_in' => $start,
				'check_out' => $end,
				'amount' => $total,
				'day_pass' => $dayPass,
				'discount_amount' => $discountAmount,
				'includes_breakfast' => $breakfast,
				'breakfast_amount' => $breakfastAmount,
				'status' => $f['status'],
			))) {
				header('Location: '.$_SERVER['PHP_SELF']); exit;
			} else {
				$errors[] = $db->lasterror();
		}
		if ($errors) setEventMessages('', $errors, 'errors');
	}
}
}

/* Views */
$isForm = in_array($action, array('create', 'add'), true) && $user->hasRight('reservas', 'booking', 'write');

if ($isForm) {
	$customers = $bookingRepository->findCustomers();
	$resourcesByType = array();
	foreach (array('rancho', 'cabina') as $resourceType) $resourcesByType[$resourceType] = $bookingRepository->findResources($resourceType);
	$cabinPeriodsById = $bookingRepository->findBookingPeriods('cabina');
	$ranchPeriodsById = $bookingRepository->findBookingPeriods('rancho');
} else {
	if (!in_array($sortBy, array('type', 'price', 'number', 'id'), true)) $sortBy = 'type';
	if (!in_array($sortDirection, array('ASC', 'DESC'), true)) $sortDirection = 'ASC';
	$calendarBookings = $bookingRepository->findCalendarBookings($calendarMonth, $calendarMonthEnd);
	$reservations = $bookingRepository->findReservations($reservationSearch, $sortBy, $sortDirection);
}
llxHeader('', $langs->trans('Reservations'));

print '<div class="reservas-app '.($isForm ? 'reservas-app--form' : 'reservas-app--list').'">';
if ($isForm) {
	include __DIR__.'/tpl/reservation_form.tpl.php';
} else {
	include __DIR__.'/tpl/reservation_list.tpl.php';
}
print '</div>';
print '<script defer src="'.dol_buildpath('/reservas/js/reservation-page.js', 1).'?v=20261210-export-date-validation"></script>';
reservasPrintAjaxNavigation();
llxFooter();
$db->close();
