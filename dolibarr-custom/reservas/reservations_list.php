<?php
require_once __DIR__.'/../../main.inc.php';
require_once __DIR__.'/lib/reservas.lib.php';
$langs->loadLangs(array('reservas@reservas', 'companies'));
if (!isModEnabled('reservas')) accessforbidden();
if (!$user->hasRight('reservas', 'booking', 'read')) accessforbidden();
$action = GETPOST('action', 'aZ09');
$id = GETPOSTINT('id');
if (in_array($action, array('edit', 'update'), true)) accessforbidden();
$token = newToken();
$statuses = array('pending', 'confirmed', 'in_progress', 'completed', 'cancelled', 'no_show');
$labels = array('pending'=>'ReservationStatusPending', 'confirmed'=>'ReservationStatusConfirmed', 'in_progress'=>'ReservationStatusInProgress', 'completed'=>'ReservationStatusCompleted', 'cancelled'=>'ReservationStatusCancelled', 'no_show'=>'ReservationStatusNoShow');
$f = array('fk_soc'=>GETPOSTINT('fk_soc'), 'resource_type'=>GETPOST('resource_type', 'aZ09'), 'fk_space'=>GETPOSTINT('fk_space'), 'check_in'=>GETPOST('check_in', 'alphanohtml'), 'check_out'=>GETPOST('check_out', 'alphanohtml'), 'include_breakfast'=>GETPOSTINT('include_breakfast'), 'breakfast_price'=>GETPOST('breakfast_price', 'alphanohtml'), 'disable_reservation_discount'=>GETPOSTINT('disable_reservation_discount'), 'status'=>GETPOST('status', 'aZ09') ?: 'pending');
$resourceCategory = GETPOST('resource_category', 'aZ09');
if (!in_array($resourceCategory, array('cabina', 'rancho', 'salon'), true)) $resourceCategory = in_array($f['resource_type'], array('cabina', 'rancho', 'salon'), true) ? $f['resource_type'] : 'cabina';
$passType = GETPOST('pass_type', 'aZ09');
if (!$passType && $action === 'edit' && $id > 0) {
	$existingPass = $db->query("SELECT day_pass FROM ".$db->prefix()."reservas_booking WHERE rowid=".(int)$id." AND entity=".(int)$conf->entity);
	if ($existingPass && ($existingBooking = $db->fetch_object($existingPass))) $passType = ((int) $existingBooking->day_pass === 1) ? 'day' : 'overnight';
}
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
$calendarDateInput = GETPOST('calendar_date', 'alphanohtml');
$calendarDate = DateTime::createFromFormat('!Y-m-d', $calendarDateInput);
if (!$calendarDate || $calendarDate->format('Y-m-d') !== $calendarDateInput) $calendarDate = new DateTime('today');
$calendarMonth = clone $calendarDate;
$calendarMonth->modify('first day of this month');
$calendarMonthEnd = clone $calendarMonth;
$calendarMonthEnd->modify('last day of this month');

/* Actions */
if (in_array($action, array('add', 'update', 'delete', 'update_status'), true)) {
	if (empty($_SESSION['newtoken']) || GETPOST('token', 'alphanohtml') !== $_SESSION['newtoken']) accessforbidden();
	if ($action === 'delete') {
		if (!$user->hasRight('reservas', 'booking', 'delete')) accessforbidden();
		$q = $db->query("SELECT legacy_id FROM ".$db->prefix()."reservas_booking WHERE rowid=".(int) $id." AND entity=".(int) $conf->entity);
		$old = $q ? $db->fetch_object($q) : false;
		if ($db->query("DELETE FROM ".$db->prefix()."reservas_booking WHERE rowid=".(int) $id." AND entity=".(int) $conf->entity) && (!$old || !$old->legacy_id || $db->query("DELETE FROM ".$db->prefix()."cabinas_rental WHERE rowid=".(int)$old->legacy_id." AND entity=".(int)$conf->entity))) { header('Location: '.$_SERVER['PHP_SELF']); exit; }
		setEventMessages($db->lasterror(), null, 'errors');
	} elseif ($action === 'update_status') {
		if (!$user->hasRight('reservas', 'booking', 'write')) accessforbidden();
		$newStatus = GETPOST('new_status', 'aZ09');
		if ($id <= 0 || !in_array($newStatus, $statuses, true)) {
			setEventMessages($langs->trans('ReservationInvalidStatus'), null, 'errors');
		} else {
			$bookingQuery = $db->query("SELECT legacy_id FROM ".$db->prefix()."reservas_booking WHERE rowid=".(int)$id." AND entity=".(int)$conf->entity);
			$booking = $bookingQuery ? $db->fetch_object($bookingQuery) : false;
			if (!$booking) {
				setEventMessages($langs->trans('ReservationNotFound'), null, 'errors');
			} else {
				$statusSql = $db->escape($newStatus);
				$updated = $db->query("UPDATE ".$db->prefix()."reservas_booking SET status='".$statusSql."' WHERE rowid=".(int)$id." AND entity=".(int)$conf->entity);
				if ($updated && $booking->legacy_id) $updated = $db->query("UPDATE ".$db->prefix()."cabinas_rental SET status='".$statusSql."' WHERE rowid=".(int)$booking->legacy_id." AND entity=".(int)$conf->entity);
				if ($updated) { header('Location: '.$_SERVER['PHP_SELF']); exit; }
				setEventMessages($db->lasterror(), null, 'errors');
			}
		}
	} else {
		if (!$user->hasRight('reservas', 'booking', 'write')) accessforbidden();
	if ($action === 'update' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
			$res = $db->query("SELECT * FROM ".$db->prefix()."reservas_booking WHERE rowid=".(int) $id." AND entity=".(int) $conf->entity);
			if ($res && ($row = $db->fetch_object($res))) {
				$f['fk_soc'] = (int) $row->fk_soc; $f['resource_type'] = $row->resource_type; $f['fk_space'] = (int) $row->fk_space;
				$f['check_in'] = str_replace(' ', 'T', substr($row->check_in, 0, 10)); $f['check_out'] = str_replace(' ', 'T', substr($row->check_out, 0, 10));
				$f['include_breakfast'] = (int) $row->includes_breakfast; $f['status'] = $row->status;
			}
		}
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
		$cres = !$errors ? $db->query("SELECT rowid FROM ".$db->prefix()."societe WHERE rowid=".(int) $f['fk_soc']." AND client IN (1,3) AND entity IN (".getEntity('societe').")") : false;
		if (!$errors && (!$cres || !$db->fetch_object($cres))) $errors[] = $langs->trans('ReservationInvalidCustomerOrCabin');
		$resource = false;
		if (!$errors && $f['resource_type'] === 'cabina') {
			$q = $db->query("SELECT c.rowid,c.number,t.type AS label,t.price_per_night AS price,t.includes_breakfast,t.breakfast_price FROM ".$db->prefix()."cabinas_cabin c INNER JOIN ".$db->prefix()."cabinas_type t ON t.rowid=c.fk_type AND t.entity=c.entity WHERE c.rowid=".(int) $f['fk_space']." AND c.entity=".(int) $conf->entity);
			$resource = $q ? $db->fetch_object($q) : false;
		} elseif (!$errors && $f['resource_type'] === 'rancho') {
			$q = $db->query("SELECT r.rowid,r.number,t.type AS label,t.price FROM ".$db->prefix()."reservas_ranch r INNER JOIN ".$db->prefix()."reservas_ranch_type t ON t.rowid=r.fk_ranch_type AND t.entity=r.entity WHERE r.rowid=".(int)$f['fk_space']." AND r.active=1 AND r.entity=".(int)$conf->entity);
			$resource = $q ? $db->fetch_object($q) : false;
		} elseif (!$errors) {
			$q = $db->query("SELECT rowid,capacity,0 AS price FROM ".$db->prefix()."reservas_lounge WHERE rowid=".(int)$f['fk_space']." AND active=1 AND entity=".(int)$conf->entity);
			$resource = $q ? $db->fetch_object($q) : false;
		}
		if (!$errors && !$resource) $errors[] = $langs->trans('ReservationSelectSpace');
		if (!$errors) {
			$in = $db->escape($start->format('Y-m-d H:i:s')); $out = $db->escape($end->format('Y-m-d H:i:s'));
			$overlap = $db->query("SELECT rowid FROM ".$db->prefix()."reservas_booking WHERE resource_type='".$db->escape($f['resource_type'])."' AND fk_space=".(int) $f['fk_space']." AND entity=".(int) $conf->entity." AND status NOT IN ('cancelled','completed') AND check_in<'".$out."' AND check_out>'".$in."'".($action === 'update' ? " AND rowid<>".(int) $id : ''));
			if (!$overlap) $errors[] = $db->lasterror();
			elseif ($db->num_rows($overlap)) $errors[] = $langs->trans('ReservationSpaceUnavailable');
			if ($f['resource_type'] === 'cabina' && !in_array($f['status'], array('cancelled','completed'), true)) {
				$old = $db->query("SELECT r.rowid FROM ".$db->prefix()."cabinas_rental r LEFT JOIN ".$db->prefix()."reservas_booking b ON b.legacy_id=r.rowid AND b.entity=r.entity WHERE b.rowid IS NULL AND r.fk_cabin=".(int) $f['fk_space']." AND r.entity=".(int) $conf->entity." AND r.status NOT IN ('cancelled','completed','no_show') AND r.check_in<'".$out."' AND r.check_out>'".$in."'");
				if (!$old) $errors[] = $db->lasterror();
				elseif ($db->num_rows($old)) $errors[] = $langs->trans('ReservationSpaceUnavailable');
			}
		}
		if (!$errors) {
			$startDay = clone $start;
			$endDay = clone $end;
			$startDay->setTime(0, 0);
			$endDay->setTime(0, 0);
			$days = (int) $startDay->diff($endDay)->days;
			$chargeNights = $dayPass ? 1 : $days;
			$breakfastOption = $f['resource_type'] === 'cabina' && $f['include_breakfast'];
			$breakfast = $breakfastOption ? 1 : 0;
			$breakfastRate = 0;
			if ($breakfastOption) {
				if ((int) $resource->includes_breakfast) $breakfastRate = (float) $resource->breakfast_price;
				else {
					$breakfastRate = price2num($f['breakfast_price']);
					if ($f['breakfast_price'] === '' || $breakfastRate < 0) $errors[] = $langs->trans('BreakfastPriceRequired');
				}
			}
			$breakfastAmount = $breakfastOption ? (float) $breakfastRate * $chargeNights : 0;
			$accommodationAmount = (float) $resource->price * ($f['resource_type'] === 'cabina' ? $chargeNights : 1);
			$grossTotal = $accommodationAmount + $breakfastAmount;
			$disableNightDiscount = $f['resource_type'] === 'cabina' && !$dayPass && $days > 1 && $f['disable_reservation_discount'];
			$discountAmount = (!$dayPass && $days >= $discountMinNights && !$disableNightDiscount) ? $grossTotal * $discountPercent / 100 : 0;
			$activeDiscountDays = $f['resource_type'] === 'rancho' ? $ranchDiscountDays : $cabinDiscountDays;
			$activeDiscountPercent = $f['resource_type'] === 'rancho' ? $ranchDiscountPercent : $cabinDiscountPercent;
			// The selected-weekday discount applies to the booked check-in date, including day passes.
			if (!$f['disable_reservation_discount'] && in_array($f['resource_type'], array('rancho', 'cabina'), true) && $activeDiscountPercent > 0 && in_array((int) $startDay->format('N'), $activeDiscountDays, true) && ($f['resource_type'] !== 'cabina' || $dayPass || $days === 1)) {
				$discountAmount += $grossTotal * $activeDiscountPercent / 100;
			}
			$discountAmount = min($grossTotal, $discountAmount);
			$total = $grossTotal - $discountAmount;
			$status = $db->escape($f['status']);
			if (!$errors && $action === 'add') $sql = "INSERT INTO ".$db->prefix()."reservas_booking (fk_soc,resource_type,fk_space,check_in,check_out,amount,day_pass,discount_amount,includes_breakfast,breakfast_amount,status,entity,datec) VALUES (".(int) $f['fk_soc'].",'".$db->escape($f['resource_type'])."',".(int) $f['fk_space'].",'".$in."','".$out."',".(float) $total.",".(int) $dayPass.",".(float) $discountAmount.",".(int) $breakfast.",".(float) $breakfastAmount.",'".$status."',".(int) $conf->entity.",'".$db->idate(dol_now())."')";
			elseif (!$errors) $sql = "UPDATE ".$db->prefix()."reservas_booking SET fk_soc=".(int) $f['fk_soc'].",resource_type='".$db->escape($f['resource_type'])."',fk_space=".(int) $f['fk_space'].",check_in='".$in."',check_out='".$out."',amount=".(float) $total.",day_pass=".(int) $dayPass.",discount_amount=".(float) $discountAmount.",includes_breakfast=".(int) $breakfast.",breakfast_amount=".(float) $breakfastAmount.",status='".$status."' WHERE rowid=".(int) $id." AND entity=".(int) $conf->entity;
			if ($errors) { setEventMessages('', $errors, 'errors'); }
			elseif ($db->query($sql)) {
				if ($action === 'update') {
					$link = $db->query("SELECT legacy_id FROM ".$db->prefix()."reservas_booking WHERE rowid=".(int)$id." AND entity=".(int)$conf->entity);
					$linked = $link ? $db->fetch_object($link) : false;
					if ($linked && $linked->legacy_id) {
						if ($f['resource_type'] !== 'cabina') {
							$sync = "DELETE FROM ".$db->prefix()."cabinas_rental WHERE rowid=".(int)$linked->legacy_id." AND entity=".(int)$conf->entity;
							$syncBooking = "UPDATE ".$db->prefix()."reservas_booking SET legacy_id=NULL WHERE rowid=".(int)$id." AND entity=".(int)$conf->entity;
						} else {
							$cabinAmount = max(0, (float)$total - (float)$breakfastAmount);
							$sync = "UPDATE ".$db->prefix()."cabinas_rental SET fk_soc=".(int)$f['fk_soc'].",fk_cabin=".(int)$f['fk_space'].",check_in='".$in."',check_out='".$out."',cabin_amount=".$cabinAmount.",includes_breakfast=".(int)$breakfast.",breakfast_amount=".(float)$breakfastAmount.",total_amount=".(float)$total.",status='".$status."' WHERE rowid=".(int)$linked->legacy_id." AND entity=".(int)$conf->entity;
							$syncBooking = false;
						}
						if (!$db->query($sync)) { $errors[] = $db->lasterror(); }
						elseif ($syncBooking && !$db->query($syncBooking)) { $errors[] = $db->lasterror(); }
					}
				}
				if (!$errors) { header('Location: '.$_SERVER['PHP_SELF']); exit; }
			$errors[] = $db->lasterror();
		}
		if ($errors) setEventMessages('', $errors, 'errors');
	}
}
}

/* Views */
llxHeader('', $langs->trans('Reservations'));
print load_fiche_titre($langs->trans('Reservations'));
$isForm = in_array($action, array('create','add'), true);
if ($isForm && $user->hasRight('reservas','booking','write')) {
	if (in_array($action, array('edit','update'), true) && $id && !$f['check_in']) {
		$q = $db->query("SELECT * FROM ".$db->prefix()."reservas_booking WHERE rowid=".(int) $id." AND entity=".(int) $conf->entity);
	if ($q && ($r = $db->fetch_object($q))) { $f['fk_soc']=(int)$r->fk_soc; $f['resource_type']=$r->resource_type; $resourceCategory=$r->resource_type; $f['fk_space']=(int)$r->fk_space; $f['check_in']=str_replace(' ','T',substr($r->check_in,0,10)); $f['check_out']=str_replace(' ','T',substr($r->check_out,0,10)); $f['include_breakfast']=(int)$r->includes_breakfast; $f['status']=$r->status; }
	}
	print '<link rel="stylesheet" href="'.dol_buildpath('/reservas/css/reservation-availability.css', 1).'?v=20261117-selected-blue-2">';
	print '<section class="reservation-availability"><div class="reservation-availability__intro"><span class="reservation-availability__eyebrow">RESERVAS</span><h2>Encuentra un espacio libre</h2><p>Consulta disponibilidad por fecha y selecciona el espacio que quieres reservar.</p></div><form method="GET" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'" class="reservation-availability__search"><input type="hidden" name="action" value="create"><label>Tipo de espacio<select id="reservation-resource-category" name="resource_category" onchange="this.form.noValidate=true;this.form.submit()" required><option value="cabina"'.($resourceCategory==='cabina'?' selected':'').'>Cabina</option><option value="rancho"'.($resourceCategory==='rancho'?' selected':'').'>Rancho</option><option value="salon"'.($resourceCategory==='salon'?' selected':'').'>Salón</option></select></label>';
	if ($resourceCategory === 'rancho') print '<label>Día de reserva<input type="date" name="check_in_date" required value="'.dol_escape_htmltag($checkInDate ?: substr($f['check_in'], 0, 10)).'"></label>';
	else print '<label>Entrada<input type="date" name="check_in_date" required value="'.dol_escape_htmltag(substr($f['check_in'], 0, 10)).'"></label><label>Salida<input type="date" name="check_out_date" required value="'.dol_escape_htmltag(substr($f['check_out'], 0, 10)).'"></label>';
	print '<button class="button" type="submit" name="availability_search" value="1">Consultar fechas</button></form>';
	if ($resourceCategory === 'rancho') print '<script>(function(){var form=document.querySelector(".reservation-availability__search"),date=form&&form.querySelector("input[name=check_in_date]"),button=form&&form.querySelector("button[name=availability_search]");if(!form||!date||!button)return;var submitted=false;date.addEventListener("change",function(){if(!date.value||submitted)return;submitted=true;if(form.requestSubmit)form.requestSubmit(button);else{var search=document.createElement("input");search.type="hidden";search.name="availability_search";search.value="1";form.appendChild(search);form.submit();}});})();</script>';
	if ($availabilitySearch && !$availabilityValid) print '<div class="reservation-availability__message reservation-availability__message--error">Selecciona una fecha válida para consultar disponibilidad.</div>';
	elseif ($availabilitySearch && $availabilityValid) print '<div class="reservation-availability__message">Disponibilidad revisada '.($resourceCategory === 'rancho' ? 'para el ' : 'del ').'<strong>'.dol_print_date($availabilityStart->getTimestamp(), 'day').'</strong>'.($resourceCategory === 'rancho' ? '' : ' al <strong>'.dol_print_date($availabilityEndDay->getTimestamp(), 'day').'</strong>').'. Selecciona un espacio disponible.</div>';
	print '</section>';
	if ($action !== 'create' || ($availabilitySearch && $availabilityValid)) {
	print '<form id="reservation-booking-form" method="POST" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="'.(in_array($action,array('edit','update'),true)?'update':'add').'">';
	if ($id) print '<input type="hidden" name="id" value="'.(int)$id.'">';
	print '<input id="reservation-resource-category-value" type="hidden" name="resource_category" value="'.dol_escape_htmltag($resourceCategory).'"><table class="border centpercent"><tr><td>'.$langs->trans('Customer').'</td><td><select class="minwidth300" name="fk_soc" required><option value="">'.$langs->trans('SelectThirdParty').'</option>';
	$clients=$db->query("SELECT rowid,nom FROM ".$db->prefix()."societe WHERE client IN (1,3) AND entity IN (".getEntity('societe').") ORDER BY nom");
	if ($clients) while($c=$db->fetch_object($clients)) print '<option value="'.(int)$c->rowid.'"'.((int)$f['fk_soc']===(int)$c->rowid?' selected':'').'>'.dol_escape_htmltag($c->nom).'</option>';
	print '</select></td></tr><tr><td>'.$langs->trans('Resource').'</td><td><select class="minwidth300" name="resource_choice" required><option value="">'.$langs->trans('ReservationSelectSpace').'</option>';
	$cabinAvailabilityCards = array();
	$ranchAvailabilityCards = array();
	$cabinPeriodsById = array();
	$periodsQuery = $db->query("SELECT rowid,fk_space,check_in,check_out FROM ".$db->prefix()."reservas_booking WHERE resource_type='cabina' AND entity=".(int)$conf->entity." AND status NOT IN ('cancelled','completed')");
	if ($periodsQuery) while ($periodRow = $db->fetch_object($periodsQuery)) $cabinPeriodsById[(int)$periodRow->fk_space][] = array('start'=>$periodRow->check_in,'end'=>$periodRow->check_out,'booking_id'=>(int)$periodRow->rowid);
	$legacyPeriodsQuery = $db->query("SELECT r.fk_cabin,r.check_in,r.check_out FROM ".$db->prefix()."cabinas_rental r LEFT JOIN ".$db->prefix()."reservas_booking b ON b.legacy_id=r.rowid AND b.entity=r.entity WHERE b.rowid IS NULL AND r.entity=".(int)$conf->entity." AND r.status NOT IN ('cancelled','completed','no_show')");
	if ($legacyPeriodsQuery) while ($periodRow = $db->fetch_object($legacyPeriodsQuery)) $cabinPeriodsById[(int)$periodRow->fk_cabin][] = array('start'=>$periodRow->check_in,'end'=>$periodRow->check_out);
	$ranchPeriodsById = array();
	$ranchPeriodsQuery = $db->query("SELECT rowid,fk_space,check_in,check_out FROM ".$db->prefix()."reservas_booking WHERE resource_type='rancho' AND entity=".(int)$conf->entity." AND status NOT IN ('cancelled','completed')");
	if ($ranchPeriodsQuery) while ($periodRow = $db->fetch_object($ranchPeriodsQuery)) $ranchPeriodsById[(int)$periodRow->fk_space][] = array('start'=>$periodRow->check_in,'end'=>$periodRow->check_out,'booking_id'=>(int)$periodRow->rowid);
	foreach(array('rancho'=>'Ranchos','cabina'=>'Cabins','salon'=>'Lounges') as $type=>$group) {
		print '<optgroup label="'.$langs->trans($group).'" data-resource-category="'.$type.'">';
		if($type==='cabina') $rs=$db->query("SELECT c.rowid,c.number,t.type AS label,t.price_per_night AS price,t.includes_breakfast,t.breakfast_price FROM ".$db->prefix()."cabinas_cabin c INNER JOIN ".$db->prefix()."cabinas_type t ON t.rowid=c.fk_type AND t.entity=c.entity WHERE c.entity=".(int)$conf->entity." ORDER BY c.number");
		elseif($type==='rancho') $rs=$db->query("SELECT r.rowid,r.number,t.type AS label,t.price FROM ".$db->prefix()."reservas_ranch r INNER JOIN ".$db->prefix()."reservas_ranch_type t ON t.rowid=r.fk_ranch_type AND t.entity=r.entity WHERE r.active=1 AND r.entity=".(int)$conf->entity." ORDER BY r.number");
		else $rs=$db->query("SELECT rowid,capacity,0 AS price FROM ".$db->prefix()."reservas_lounge WHERE active=1 AND entity=".(int)$conf->entity." ORDER BY rowid");
		if ($rs) while ($r = $db->fetch_object($rs)) {
			$value = $type.':'.(int)$r->rowid;
			$name = $type === 'cabina' ? $langs->trans('CabinNumber').' '.$r->number.' - '.$r->label : ($type === 'rancho' ? $langs->trans('Rancho').' '.$r->number.' ('.$langs->trans($r->label).')' : $langs->trans('Lounge').' ('.$langs->trans('Capacity').': '.$r->capacity.')');
			$breakfastAvailable = $type === 'cabina';
			$cabinUnavailable = false;
			$ranchUnavailable = false;
			$cabinPeriods = $type === 'cabina' ? ($cabinPeriodsById[(int)$r->rowid] ?? array()) : array();
			if ($type === 'cabina' && $availabilitySearch && $availabilityValid) {
				$rangeStart = $availabilityStart->format('Y-m-d H:i:s');
				$rangeEnd = $availabilityEnd->format('Y-m-d H:i:s');
				foreach ($cabinPeriods as $period) {
					if (in_array($action, array('edit', 'update'), true) && $id && !empty($period['booking_id']) && (int)$period['booking_id'] === (int)$id) continue;
					if ($period['start'] < $rangeEnd && $period['end'] > $rangeStart) { $cabinUnavailable = true; break; }
				}
			}
			if ($type === 'rancho' && $availabilitySearch && $availabilityValid) {
				foreach (($ranchPeriodsById[(int)$r->rowid] ?? array()) as $period) {
					if (in_array($action, array('edit', 'update'), true) && $id && (int)$period['booking_id'] === (int)$id) continue;
					if ($period['start'] < $availabilityEnd->format('Y-m-d H:i:s') && $period['end'] > $availabilityStart->format('Y-m-d H:i:s')) { $ranchUnavailable = true; break; }
				}
			}
			if ($type === 'cabina') $cabinAvailabilityCards[] = array('value'=>$value,'number'=>$r->number,'label'=>$r->label,'price'=>$r->price,'unavailable'=>$cabinUnavailable);
			if ($type === 'rancho') $ranchAvailabilityCards[] = array('value'=>$value,'number'=>$r->number,'label'=>$r->label,'price'=>$r->price,'unavailable'=>$ranchUnavailable);
			$isUnavailable = $type === 'cabina' ? $cabinUnavailable : ($type === 'rancho' ? $ranchUnavailable : false);
			print '<option value="'.$value.'" data-base-label="'.dol_escape_htmltag($name).'" data-price="'.(float)$r->price.'" data-breakfast-available="'.($breakfastAvailable?1:0).'" data-breakfast-included="'.($type==='cabina'?(int)$r->includes_breakfast:0).'" data-breakfast-nightly="'.($type==='cabina'?(float)$r->breakfast_price:0).'" data-rate-period="'.($type==='cabina'?'night':'stay').'"'.($isUnavailable?' disabled':'').($f['resource_type'].':'.$f['fk_space']===$value?' selected':'').'>'.dol_escape_htmltag($name).' — '.reservasPrice($r->price).($type==='cabina'?' / '.$langs->trans('ReservationNightly'):'').($isUnavailable?' — Ocupado':'').'</option>';
		}
		print '</optgroup>';
	}
$stayDays = 1;
$estimateStart = DateTime::createFromFormat('!Y-m-d\TH:i', $f['check_in']);
$estimateEnd = DateTime::createFromFormat('!Y-m-d\TH:i', $f['check_out']);
if ($estimateStart && $estimateEnd && $estimateEnd > $estimateStart) {
    $estimateStart->setTime(0, 0);
    $estimateEnd->setTime(0, 0);
    $stayDays = max(1, (int)$estimateStart->diff($estimateEnd)->days);
}
print '</select><input type="hidden" name="resource_type" value="'.dol_escape_htmltag($f['resource_type']).'"><input type="hidden" name="fk_space" value="'.(int)$f['fk_space'].'"></td></tr>';
print '<script>window.reservationCabinPeriods='.json_encode($cabinPeriodsById, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP).';window.reservationSchedule='.json_encode(array('dayCheckIn'=>getDolGlobalString('RESERVAS_DAY_CHECKIN_TIME','09:00'),'dayCheckOut'=>getDolGlobalString('RESERVAS_DAY_CHECKOUT_TIME','18:00'),'overnightCheckIn'=>getDolGlobalString('RESERVAS_CHECKIN_TIME','14:00'),'overnightCheckOut'=>getDolGlobalString('RESERVAS_CHECKOUT_TIME','11:00'),'passType'=>$passType), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP).';window.reservationDiscount='.json_encode(array('minNights'=>$discountMinNights,'percent'=>$discountPercent,'ranchDays'=>$ranchDiscountDays,'ranchPercent'=>$ranchDiscountPercent,'cabinDays'=>$cabinDiscountDays,'cabinPercent'=>$cabinDiscountPercent,'passType'=>($action === 'create' && $availabilitySearch ? '' : $passType)), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP).';</script>';
if ($resourceCategory === 'cabina') {
	print '<tr><td colspan="2">';
	if (!$availabilitySearch || !$availabilityValid) print '<div id="reservation-cabin-results" class="reservation-cabin-results"><div class="reservation-cabin-results__heading"><div><h3>Disponibilidad de cabinas</h3><p>Consulta las fechas para ver cuáles están libres.</p></div></div></div>';
	else {
	$availableCount = 0;
	foreach ($cabinAvailabilityCards as $cabinCard) if (!$cabinCard['unavailable']) $availableCount++;
	print '<div id="reservation-cabin-results" class="reservation-cabin-results"><div class="reservation-cabin-results__heading"><div><h3>Cabinas disponibles</h3><p>'.(int)$availableCount.' de '.count($cabinAvailabilityCards).' libres para estas fechas</p></div><span class="reservation-cabin-results__legend"><i class="is-available"></i> Disponible <i class="is-busy"></i> Ocupada</span></div><div class="reservation-cabin-grid">';
	foreach ($cabinAvailabilityCards as $cabinCard) {
		print '<article class="reservation-cabin-card'.($cabinCard['unavailable']?' is-busy':' is-available').'" data-cabin-card-value="'.dol_escape_htmltag($cabinCard['value']).'"><div class="reservation-cabin-card__top"><span class="reservation-cabin-card__icon" aria-hidden="true">⌂</span><span class="reservation-cabin-card__status">'.($cabinCard['unavailable']?'Ocupada':'Disponible').'</span></div><h4>Cabina '.dol_escape_htmltag($cabinCard['number']).'</h4><p>'.dol_escape_htmltag($cabinCard['label']).'</p><strong class="reservation-cabin-card__price">'.reservasPrice($cabinCard['price']).' <small>/ noche</small></strong>'.($cabinCard['unavailable']?'<span class="reservation-cabin-card__unavailable">No disponible en este periodo</span>':'<button type="button" class="button reservation-cabin-card__select" data-cabin-value="'.dol_escape_htmltag($cabinCard['value']).'">Seleccionar cabina</button>').'</article>';
	}
	if (!count($cabinAvailabilityCards)) print '<p class="reservation-cabin-results__empty">No hay cabinas registradas.</p>';
	print '</div></div>';
	}
	print '</td></tr>';
}
	if ($resourceCategory === 'rancho') {
		print '<tr><td colspan="2"><div class="reservation-cabin-results">';
		if (!$availabilitySearch || !$availabilityValid) print '<div class="reservation-cabin-results__heading"><div><h3>Disponibilidad de ranchos</h3><p>Consulta una fecha para ver qué ranchos están libres.</p></div></div>';
		else print '<div class="reservation-cabin-results__heading"><div><h3>Ranchos disponibles</h3><p>'.(int)count(array_filter($ranchAvailabilityCards, function ($space) { return !$space['unavailable']; })).' de '.count($ranchAvailabilityCards).' libres para este día</p></div><span class="reservation-cabin-results__legend"><i class="is-available"></i> Disponible <i class="is-busy"></i> Ocupado</span></div><div class="reservation-cabin-grid">';
		if ($availabilitySearch && $availabilityValid) {
		foreach ($ranchAvailabilityCards as $ranchCard) print '<article class="reservation-cabin-card'.($ranchCard['unavailable']?' is-busy':' is-available').'" data-cabin-card-value="'.dol_escape_htmltag($ranchCard['value']).'"><div class="reservation-cabin-card__top"><span class="reservation-cabin-card__icon" aria-hidden="true">⌂</span><span class="reservation-cabin-card__status">'.($ranchCard['unavailable']?'Ocupado':'Disponible').'</span></div><h4>Rancho '.dol_escape_htmltag($ranchCard['number']).'</h4><p>'.dol_escape_htmltag($langs->trans($ranchCard['label'])).'</p><strong class="reservation-cabin-card__price">'.reservasPrice($ranchCard['price']).' <small>/ día</small></strong>'.($ranchCard['unavailable']?'<span class="reservation-cabin-card__unavailable">No disponible este día</span>':'<button type="button" class="button reservation-cabin-card__select" data-space-value="'.dol_escape_htmltag($ranchCard['value']).'">Seleccionar rancho</button>').'</article>';
		if (!$ranchAvailabilityCards) print '<p class="reservation-cabin-results__empty">No hay ranchos registrados.</p>';
		print '</div>';
		}
		print '</div></td></tr>';
	}
	if ($resourceCategory === 'rancho') {
		print '<tr><td>Día de reserva</td><td><input type="date" name="check_in_date" required value="'.dol_escape_htmltag(substr($f['check_in'], 0, 10)).'"></td></tr>';
		print '<tr style="display:none"><td colspan="2"><input type="hidden" name="pass_type" value="day"><input type="hidden" name="check_out_date" value="'.dol_escape_htmltag(substr($f['check_in'], 0, 10)).'"><input type="hidden" name="stay_days" value="1"></td></tr>';
		print '<tr id="reservation-breakfast-option" style="display:none"><td colspan="2"><input type="hidden" name="include_breakfast" value="0"></td></tr>';
		print '<tr id="reservation-weekday-discount-override-row" style="display:none"><td>Descuento a anular</td><td><label><input type="checkbox" name="disable_reservation_discount" value="1"'.($f['disable_reservation_discount'] ? ' checked' : '').'> <span id="reservation-discount-override-label">Anular descuento para esta reserva (Día marcado)</span></label></td></tr>';
	} else {
		print '<tr><td>Tipo de pase</td><td><select name="pass_type" required>'.(($action === 'create' && $availabilitySearch) ? '<option value="" selected>Selecciona después de elegir cabina</option>' : '').'<option value="day"'.($dayPass && !($action === 'create' && $availabilitySearch)?' selected':'').'>Pase del día</option><option value="overnight"'.(!$dayPass && !($action === 'create' && $availabilitySearch)?' selected':'').'>Pase normal (una noche o más)</option></select></td></tr>';
		print '<tr><td>'.$langs->trans('CheckIn').' (<span id="reservation-checkin-time" data-day="'.dol_escape_htmltag(getDolGlobalString('RESERVAS_DAY_CHECKIN_TIME','09:00')).'" data-overnight="'.dol_escape_htmltag(getDolGlobalString('RESERVAS_CHECKIN_TIME','14:00')).'">'.dol_escape_htmltag($checkInTime).'</span>)</td><td><input type="date" name="check_in_date" required value="'.dol_escape_htmltag(substr($f['check_in'], 0, 10)).'"></td></tr>';
		print '<tr><td>'.$langs->trans('CheckOut').' (<span id="reservation-checkout-time" data-day="'.dol_escape_htmltag(getDolGlobalString('RESERVAS_DAY_CHECKOUT_TIME','18:00')).'" data-overnight="'.dol_escape_htmltag(getDolGlobalString('RESERVAS_CHECKOUT_TIME','11:00')).'">'.dol_escape_htmltag($checkOutTime).'</span>)</td><td><input type="date" name="check_out_date" required value="'.dol_escape_htmltag(substr($f['check_out'], 0, 10)).'"></td></tr>';
		print '<tr id="reservation-nights-row"'.($dayPass && !($action === 'create' && $availabilitySearch) ? ' style="display:none"' : '').'><td>'.$langs->trans('ReservationNights').'</td><td><input type="number" min="1" step="1" name="stay_days" value="'.(int)$stayDays.'" required></td></tr>';
		print '<tr id="reservation-breakfast-option"><td>'.$langs->trans('IncludeBreakfast').'</td><td><input type="checkbox" name="include_breakfast" value="1"'.($f['include_breakfast']?' checked':'').'></td></tr><tr id="reservation-breakfast-price-row" style="display:none"><td>'.$langs->trans('BreakfastPrice').'</td><td><input type="number" min="0" step="0.01" name="breakfast_price" value="'.dol_escape_htmltag($f['breakfast_price']).'"></td></tr>';
		if ($resourceCategory === 'cabina') print '<tr id="reservation-weekday-discount-override-row" style="display:none"><td>Descuento a anular</td><td><label><input type="checkbox" name="disable_reservation_discount" value="1"'.($f['disable_reservation_discount'] ? ' checked' : '').'> <span id="reservation-discount-override-label">Anular descuento para esta reserva (Día marcado)</span></label></td></tr>';
	}
print '<tr><td>'.$langs->trans('Status').'</td><td><select name="status">';
foreach($statuses as $s) print '<option value="'.$s.'"'.($f['status']===$s?' selected':'').'>'.$langs->trans($labels[$s]).'</option>';
	print '</select></td></tr></table>';
	print '<section id="reservation-estimate" class="reservation-estimate" data-is-ranch="'.($resourceCategory === 'rancho' ? '1' : '0').'" data-default-breakfast="'.($action === 'create' ? '1' : '0').'" data-currency="CRC" data-included-label="'.dol_escape_htmltag($langs->trans('ReservationIncluded')).'" data-nightly-label="'.dol_escape_htmltag($langs->trans('ReservationNightly')).'" aria-live="polite"><div class="reservation-estimate__heading"><div><span class="reservation-estimate__eyebrow">CRC</span><h3>'.$langs->trans('ReservationEstimate').'</h3></div><span class="reservation-estimate__nights"><strong id="estimate-nights">'.(int)$stayDays.'</strong> '.($resourceCategory === 'rancho' ? 'día' : $langs->trans('ReservationNights')).'</span></div><div class="reservation-estimate__details"><div class="reservation-estimate__item"><span>'.$langs->trans('ReservationRate').'</span><strong id="estimate-rate">—</strong></div><div class="reservation-estimate__item"><span>'.($resourceCategory === 'rancho' ? 'Importe del rancho' : 'Importe de alojamiento').'</span><strong id="estimate-cabin-amount">—</strong></div><div id="reservation-estimate-breakfast-row" class="reservation-estimate__item"><span>Desayuno</span><strong><span id="estimate-breakfast-included">No</span> · <span id="estimate-breakfast-amount">—</span></strong></div><div class="reservation-estimate__item"><span>Tarifa total</span><strong id="estimate-tariff-total">—</strong></div><div id="reservation-estimate-discount-row" class="reservation-estimate__item"><span>Descuento por estancia</span><strong id="estimate-discount-amount">—</strong></div></div><div class="reservation-estimate__total"><span>'.$langs->trans('Total').'</span><strong id="estimate-total">—</strong></div></section>';
	print '<div class="center reservation-form-actions"><input class="button" type="submit" value="'.$langs->trans('Save').'"> <a class="button" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">'.$langs->trans('Cancel').'</a></div></form>';
	print '<link rel="stylesheet" href="'.dol_buildpath('/reservas/css/reservation-estimate.css', 1).'">';
		print '<script>(function(){var c=document.querySelector("[name=resource_choice]"),t=document.querySelector("[name=resource_type]"),i=document.querySelector("[name=fk_space]"),category=document.getElementById("reservation-resource-category"),categoryPost=document.getElementById("reservation-resource-category-value");function sync(){var p=c.value.split(":");t.value=p[0]||"";i.value=p[1]||"";document.querySelectorAll("[data-cabin-card-value]").forEach(function(card){var selected=card.getAttribute("data-cabin-card-value")===c.value;card.classList.toggle("is-selected",selected);var button=card.querySelector(".reservation-cabin-card__select");var status=card.querySelector(".reservation-cabin-card__status");if(selected&&status&&!card.classList.contains("is-busy"))status.textContent="Seleccionado";else if(status&&!card.classList.contains("is-busy"))status.textContent="Disponible";if(button)button.textContent=selected?(p[0]==="rancho"?"Rancho seleccionado":"Cabina seleccionada"):(p[0]==="rancho"?"Seleccionar rancho":"Seleccionar cabina");});}function filterResources(){var selected=category.value;c.querySelectorAll("optgroup").forEach(function(group){group.hidden=group.getAttribute("data-resource-category")!==selected;});if(c.selectedOptions.length&&c.selectedOptions[0].parentElement.getAttribute("data-resource-category")!==selected)c.value="";categoryPost.value=selected;sync();}category.addEventListener("change",filterResources);c.addEventListener("change",sync);document.addEventListener("click",function(event){var b=event.target.closest("[data-space-value], [data-cabin-value]");if(!b)return;var value=b.getAttribute("data-space-value")||b.getAttribute("data-cabin-value"),wasSelected=c.value===value;category.value=value.split(":")[0];filterResources();c.value=wasSelected?"":value;sync();c.dispatchEvent(new Event("change",{bubbles:true}));c.scrollIntoView({behavior:"smooth",block:"center"});});filterResources();sync();})();</script><script defer src="'.dol_buildpath('/reservas/js/reservation-estimate.js', 1).'?v=20261117-night-discount-override"></script>';
	}
} else {
	if ($user->hasRight('reservas','booking','write')) print '<div class="tabsAction"><a class="butAction" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=create">'.$langs->trans('NewReservation').'</a></div>';
	$sortOptions = array('type'=>'b.resource_type', 'price'=>'b.amount', 'number'=>'COALESCE(r.number,c.number,0)', 'id'=>'b.rowid');
	if (!isset($sortOptions[$sortBy])) $sortBy = 'type';
	if (!in_array($sortDirection, array('ASC', 'DESC'), true)) $sortDirection = 'ASC';
	print '<link rel="stylesheet" href="'.dol_buildpath('/reservas/css/reservation-estimate.css', 1).'">';
	$ascendingUrl = $_SERVER['PHP_SELF'].'?sort_by='.urlencode($sortBy).'&sort_direction=ASC';
	$descendingUrl = $_SERVER['PHP_SELF'].'?sort_by='.urlencode($sortBy).'&sort_direction=DESC';
	$calendarBookings = array();
	$monthStartSql = $db->escape($calendarMonth->format('Y-m-d 00:00:00'));
	$monthEndExclusive = clone $calendarMonthEnd;
	$monthEndExclusive->modify('+1 day');
	$monthEndSql = $db->escape($monthEndExclusive->format('Y-m-d 00:00:00'));
	$calendarSql = "SELECT b.rowid,b.resource_type,b.fk_space,b.check_in,b.check_out,b.day_pass,b.status,s.nom AS customer,CASE WHEN b.resource_type='cabina' THEN CONCAT('Cabina ',c.number) WHEN b.resource_type='rancho' THEN CONCAT('Rancho ',r.number) ELSE CONCAT('Salón ',l.rowid) END AS space_name FROM ".$db->prefix()."reservas_booking b INNER JOIN ".$db->prefix()."societe s ON s.rowid=b.fk_soc LEFT JOIN ".$db->prefix()."cabinas_cabin c ON b.resource_type='cabina' AND c.rowid=b.fk_space AND c.entity=b.entity LEFT JOIN ".$db->prefix()."reservas_ranch r ON b.resource_type='rancho' AND r.rowid=b.fk_space AND r.entity=b.entity LEFT JOIN ".$db->prefix()."reservas_lounge l ON b.resource_type='salon' AND l.rowid=b.fk_space AND l.entity=b.entity WHERE b.entity=".(int)$conf->entity." AND b.status NOT IN ('cancelled','no_show') AND b.check_in<'".$monthEndSql."' AND b.check_out>='".$monthStartSql."'";
	$calendarResult = $db->query($calendarSql);
	if ($calendarResult) while ($booking = $db->fetch_object($calendarResult)) $calendarBookings[] = array('id'=>(int)$booking->rowid,'resource_type'=>$booking->resource_type,'space_name'=>$booking->space_name,'customer'=>$booking->customer,'check_in'=>$booking->check_in,'check_out'=>$booking->check_out,'day_pass'=>(int)$booking->day_pass,'status'=>$booking->status);
	$legacyCalendarSql = "SELECT s.nom AS customer,c.number,r.check_in,r.check_out,r.status FROM ".$db->prefix()."cabinas_rental r INNER JOIN ".$db->prefix()."societe s ON s.rowid=r.fk_soc INNER JOIN ".$db->prefix()."cabinas_cabin c ON c.rowid=r.fk_cabin AND c.entity=r.entity LEFT JOIN ".$db->prefix()."reservas_booking b ON b.legacy_id=r.rowid AND b.entity=r.entity WHERE b.rowid IS NULL AND r.entity=".(int)$conf->entity." AND r.status NOT IN ('cancelled','completed','no_show') AND r.check_in<'".$monthEndSql."' AND r.check_out>='".$monthStartSql."'";
	$legacyCalendarResult = $db->query($legacyCalendarSql);
	if ($legacyCalendarResult) while ($booking = $db->fetch_object($legacyCalendarResult)) $calendarBookings[] = array('resource_type'=>'cabina','space_name'=>'Cabina '.$booking->number,'customer'=>$booking->customer,'check_in'=>$booking->check_in,'check_out'=>$booking->check_out,'day_pass'=>0,'status'=>$booking->status);
	$bookingsByDay = array();
	foreach ($calendarBookings as $booking) {
		$bookingStart = new DateTime(substr($booking['check_in'], 0, 10));
		$bookingEnd = new DateTime(substr($booking['check_out'], 0, 10));
		if (!$booking['day_pass'] && $bookingEnd > $bookingStart) $bookingEnd->modify('-1 day');
		$day = clone $bookingStart;
		while ($day <= $bookingEnd) {
			$key = $day->format('Y-m-d');
			if ($key >= $calendarMonth->format('Y-m-d') && $key <= $calendarMonthEnd->format('Y-m-d')) $bookingsByDay[$key][] = $booking;
			$day->modify('+1 day');
		}
	}
	$previousMonth = clone $calendarMonth; $previousMonth->modify('-1 month');
	$nextMonth = clone $calendarMonth; $nextMonth->modify('+1 month');
	$calendarMonthLabel = dol_print_date($calendarMonth->getTimestamp(), '%B %Y');
	$weekdays = array('Lun','Mar','Mié','Jue','Vie','Sáb','Dom');
	$offset = ((int)$calendarMonth->format('N')) - 1;
	$calendarDays = (int)$calendarMonthEnd->format('j');
	$selectedKey = $calendarDate->format('Y-m-d');
	print '<link rel="stylesheet" href="'.dol_buildpath('/reservas/css/reservation-calendar.css', 1).'">';
	print '<section class="reservation-calendar"><header class="reservation-calendar__header"><div><span class="reservation-calendar__eyebrow">RESERVAS</span><h2>Calendario de espacios</h2><p>Elige un día para consultar qué espacios están reservados.</p></div><nav aria-label="Navegar por mes"><a class="button" href="'.dol_escape_htmltag($_SERVER['PHP_SELF'].'?calendar_date='.$previousMonth->format('Y-m-d')).'" aria-label="Mes anterior">‹</a><strong>'.dol_escape_htmltag($calendarMonthLabel).'</strong><a class="button" href="'.dol_escape_htmltag($_SERVER['PHP_SELF'].'?calendar_date='.$nextMonth->format('Y-m-d')).'" aria-label="Mes siguiente">›</a><a class="reservation-calendar__today" href="'.dol_escape_htmltag($_SERVER['PHP_SELF'].'?calendar_date='.date('Y-m-d')).'">Hoy</a></nav></header><div class="reservation-calendar__grid">';
	foreach ($weekdays as $weekday) print '<div class="reservation-calendar__weekday">'.$weekday.'</div>';
	for ($blank=0; $blank<$offset; $blank++) print '<div class="reservation-calendar__blank" aria-hidden="true"></div>';
	for ($dayNumber=1; $dayNumber<=$calendarDays; $dayNumber++) {
		$dayKey = $calendarMonth->format('Y-m-').str_pad((string)$dayNumber, 2, '0', STR_PAD_LEFT);
		$dayBookings = isset($bookingsByDay[$dayKey]) ? $bookingsByDay[$dayKey] : array();
		$spaceNames = array();
		foreach ($dayBookings as $dayBooking) $spaceNames[$dayBooking['id']] = $dayBooking['space_name'].' · #'.$dayBooking['id'];
		print '<a class="reservation-calendar__day'.($dayKey===$selectedKey?' is-selected':'').(count($spaceNames)?' has-bookings':'').'" href="'.dol_escape_htmltag($_SERVER['PHP_SELF'].'?calendar_date='.$dayKey).'"'.($dayKey===$selectedKey?' aria-current="date"':'').'><span>'.$dayNumber.'</span>';
		if ($spaceNames) foreach ($spaceNames as $spaceName) print '<small>'.dol_escape_htmltag($spaceName).'</small>';
		else print '<small>Disponible</small>';
		print '</a>';
	}
	print '</div><div class="reservation-calendar__details"><h3>Espacios reservados el '.dol_print_date($calendarDate->getTimestamp(), 'day').'</h3>';
	if (!empty($bookingsByDay[$selectedKey])) {
		print '<div class="reservation-calendar__bookings">';
		foreach ($bookingsByDay[$selectedKey] as $booking) print '<article><strong>'.dol_escape_htmltag($booking['space_name']).' · #'.(int)$booking['id'].'</strong><span>'.dol_escape_htmltag($booking['customer']).'</span><small>'.($booking['resource_type'] === 'rancho' ? 'Todo el día' : dol_print_date($db->jdate($booking['check_in']), 'dayhour').' – '.dol_print_date($db->jdate($booking['check_out']), 'dayhour')).'</small><em>'.$langs->trans($labels[$booking['status']] ?? 'ReservationStatusPending').'</em></article>';
		print '</div>';
	} else print '<p class="reservation-calendar__empty">No hay espacios reservados para este día.</p>';
	print '</div></section>';
	print '<form method="GET" class="reservation-sortbar" id="reservation-sort" onsubmit="return false"><label class="reservation-sortbar__label" for="reservation-search">Buscar</label><input type="search" id="reservation-search" name="reservation_search" value="'.dol_escape_htmltag($reservationSearch).'" placeholder="ID, cliente, espacio o estado"><label class="reservation-sortbar__label" for="reservation-sort-select">Ordenar por</label><select class="flat reservation-sortbar__select" id="reservation-sort-select" name="sort_by"><option value="type"'.($sortBy==='type'?' selected':'').'>Tipo</option><option value="price"'.($sortBy==='price'?' selected':'').'>'.$langs->trans('Total').'</option><option value="number"'.($sortBy==='number'?' selected':'').'>Numero</option><option value="id"'.($sortBy==='id'?' selected':'').'>ID</option></select><input type="hidden" name="sort_direction" value="'.$sortDirection.'"><span class="reservation-sortbar__arrows"><a class="reservation-sortbar__direction'.($sortDirection==='ASC'?' is-active':'').'" href="'.dol_escape_htmltag($ascendingUrl).'" title="Ascendente" aria-label="Orden ascendente">↑</a><a class="reservation-sortbar__direction'.($sortDirection==='DESC'?' is-active':'').'" href="'.dol_escape_htmltag($descendingUrl).'" title="Descendente" aria-label="Orden descendente">↓</a></span><a class="reservation-sortbar__reset" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">Limpiar orden</a></form>';
	print '<table class="noborder centpercent"><tr class="liste_titre"><th>ID</th><th>'.$langs->trans('Customer').'</th><th>'.$langs->trans('Resource').'</th><th>Pase</th><th>'.$langs->trans('CheckIn').'</th><th>'.$langs->trans('CheckOut').'</th><th>'.$langs->trans('Breakfast').'</th><th class="right">Importe de alojamiento</th><th class="right">Importe de desayuno</th><th class="right">Tarifa total</th><th class="right">Descuento</th><th class="right">'.$langs->trans('Total').'</th><th>'.$langs->trans('Status').'</th><th></th></tr>';
	$reservationWhere = " WHERE b.entity=".(int)$conf->entity;
	if ($reservationSearch !== '') {
		$searchSql = $db->escape($reservationSearch);
		$reservationWhere .= " AND (CAST(b.rowid AS CHAR) LIKE '%".$searchSql."%' OR s.nom LIKE '%".$searchSql."%' OR b.status LIKE '%".$searchSql."%' OR b.resource_type LIKE '%".$searchSql."%' OR CAST(COALESCE(r.number,c.number,l.rowid) AS CHAR) LIKE '%".$searchSql."%')";
	}
	$res=$db->query("SELECT b.*,s.nom FROM ".$db->prefix()."reservas_booking b INNER JOIN ".$db->prefix()."societe s ON s.rowid=b.fk_soc LEFT JOIN ".$db->prefix()."reservas_ranch r ON b.resource_type='rancho' AND r.rowid=b.fk_space AND r.entity=b.entity LEFT JOIN ".$db->prefix()."cabinas_cabin c ON b.resource_type='cabina' AND c.rowid=b.fk_space AND c.entity=b.entity LEFT JOIN ".$db->prefix()."reservas_lounge l ON b.resource_type='salon' AND l.rowid=b.fk_space AND l.entity=b.entity".$reservationWhere." ORDER BY ".$sortOptions[$sortBy].' '.$sortDirection);
	if($res) while($r=$db->fetch_object($res)) {
		if($r->resource_type==='cabina') {$q=$db->query("SELECT c.number,t.type FROM ".$db->prefix()."cabinas_cabin c INNER JOIN ".$db->prefix()."cabinas_type t ON t.rowid=c.fk_type AND t.entity=c.entity WHERE c.rowid=".(int)$r->fk_space." AND c.entity=".(int)$conf->entity); $x=$q?$db->fetch_object($q):false; $name=$x?$x->number.' ('.$langs->trans($x->type).')':'';}
		elseif($r->resource_type==='rancho') {$q=$db->query("SELECT r.number,t.type FROM ".$db->prefix()."reservas_ranch r INNER JOIN ".$db->prefix()."reservas_ranch_type t ON t.rowid=r.fk_ranch_type AND t.entity=r.entity WHERE r.rowid=".(int)$r->fk_space." AND r.entity=".(int)$conf->entity); $x=$q?$db->fetch_object($q):false; $name=$x?$x->number.' ('.$langs->trans($x->type).')':'';}
		else {$name=$langs->trans('Lounge');}
		$breakfastAmount = (float) $r->breakfast_amount;
		$accommodationAmount = max(0, (float) $r->amount + (float) $r->discount_amount - $breakfastAmount);
		$tariffTotal = $accommodationAmount + $breakfastAmount;

		print '<tr class="oddeven"><td>'.(int)$r->rowid.
		'</td><td>'.dol_escape_htmltag($r->nom).
		'</td><td>'.$langs->trans($r->resource_type==='rancho'?'Rancho':($r->resource_type==='cabina'?'Cabin':'Lounge')).': '.dol_escape_htmltag($name).
		'</td><td>'.($r->resource_type==='rancho'?'Día completo':((int)$r->day_pass ? 'Pase del día' : 'Pase normal')).
		'</td>'.($r->resource_type==='rancho'?'<td colspan="2">'.dol_print_date($db->jdate($r->check_in),'day').
		'</td>':'<td>'.dol_print_date($db->jdate($r->check_in),'dayhour').
		'</td><td>'.dol_print_date($db->jdate($r->check_out),'dayhour').
		'</td>').'<td>'.($r->resource_type === 'cabina' ? yn($r->includes_breakfast) : '-').'</td>'.
		'<td class="right">'.reservasPrice($accommodationAmount).
		'</td><td class="right">'.reservasPrice($r->breakfast_amount).
		'</td><td class="right">'.reservasPrice($tariffTotal).
		'</td><td class="right">'.reservasPrice($r->discount_amount).
		'</td><td class="right">'.reservasPrice($r->amount).
		'</td>';
		if ($user->hasRight('reservas', 'booking', 'write')) {
			print '<td><form class="inline-block" method="POST"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="'.(int)$r->rowid.'"><select name="new_status" aria-label="Estado de la reserva '.(int)$r->rowid.'" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()">';
			foreach ($statuses as $statusOption) print '<option value="'.$statusOption.'"'.($r->status === $statusOption ? ' selected' : '').'>'.$langs->trans($labels[$statusOption]).'</option>';
			print '</select></form></td>';
		} else print '<td>'.$langs->trans($labels[$r->status] ?? 'ReservationStatusPending').'</td>';
		print '<td class="right">';
		if($user->hasRight('reservas','booking','delete'))
			print '<form class="inline-block" method="POST"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="'.(int)$r->rowid.'"><button class="button">'.$langs->trans('Delete').'</button></form>';
		print '</td></tr>';
	}
	print '</table>';
	print '<script>(function(){var input=document.getElementById("reservation-search"),table=input&&input.closest("form").nextElementSibling,sort=document.getElementById("reservation-sort-select");if(!input||!table)return;var rows=Array.prototype.slice.call(table.querySelectorAll("tr.oddeven"));function filter(){var term=input.value.trim().toLocaleLowerCase();rows.forEach(function(row){row.hidden=term!==""&&row.textContent.toLocaleLowerCase().indexOf(term)===-1;});}input.addEventListener("input",filter);sort.addEventListener("change",function(){var direction=document.querySelector("#reservation-sort input[name=sort_direction]").value;var url=new URL(window.location.href);url.searchParams.set("sort_by",sort.value);url.searchParams.set("sort_direction",direction);window.location.href=url.toString();});filter();})();</script>';
}
llxFooter();
$db->close();
