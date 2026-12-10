<?php
	$ranchDateValue = $checkInDate ?: substr($f['check_in'], 0, 10);
	$ranchCabinCheckout = DateTime::createFromFormat('!Y-m-d', $ranchDateValue);
	if ($ranchCabinCheckout) $ranchCabinCheckout->modify('+1 day');
	print '<link rel="stylesheet" href="'.dol_buildpath('/reservas/css/reservation-ui.css', 1).'?v=20261119-redesign-16">';
	print '<link rel="stylesheet" href="'.dol_buildpath('/reservas/css/reservation-availability.css', 1).'?v=20261119-redesign-16">';
	print '<header class="reservas-hero reservas-hero--form"><div class="reservas-hero__copy"><a class="reservas-back-link" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'"><span aria-hidden="true">←</span> Volver a reservas</a><span class="reservas-hero__eyebrow"><i></i> RÍO PALOMO <span>·</span> ESPACIOS</span><h1>Nueva reserva</h1><p>Busca disponibilidad y prepara los detalles de la estancia.</p></div></header>';
	
	print '<section class="reservation-availability">
	<div class="reservation-availability__intro">
	<span class="reservation-availability__eyebrow">RESERVAS</span>
	<h2>Encuentra un espacio libre</h2>
	<p>Consulta disponibilidad por fecha y selecciona el espacio que quieres reservar.</p>

	</div>
	<form method="GET" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).
	'" class="reservation-availability__search">
	<input type="hidden" name="action" 
	value="create">
	<label>Tipo de espacio
	<select id="reservation-resource-category" 
	name="resource_category" required>
	<option value="cabina"'
	.($resourceCategory==='cabina'?' selected':'').
	'>Cabina</option><option value="rancho"'.
	($resourceCategory==='rancho'?' selected':'')
	.'>Rancho</option></select></label>';


	if ($resourceCategory === 'rancho') print '<label>Día de reserva<input type="date" name="check_in_date" required value="'.dol_escape_htmltag($checkInDate ?: substr($f['check_in'], 0, 10)).'"></label>';
	else print '<label>Entrada<input type="date" name="check_in_date" required value="'.dol_escape_htmltag(substr($f['check_in'], 0, 10)).'"></label><label>Salida<input type="date" name="check_out_date" required value="'.dol_escape_htmltag(substr($f['check_out'], 0, 10)).'"></label>';
	print '<button class="button" type="submit" name="availability_search" value="1">Consultar fechas</button></form>';
	if ($availabilitySearch && !$availabilityValid) print '<div class="reservation-availability__message reservation-availability__message--error">Selecciona una fecha válida para consultar disponibilidad.</div>';
	elseif ($availabilitySearch && $availabilityValid) print '<div class="reservation-availability__message">Disponibilidad revisada '.($resourceCategory === 'rancho' ? 'para el ' : 'del ').'<strong>'.dol_print_date($availabilityStart->getTimestamp(), 'day').'</strong>'.($resourceCategory === 'rancho' ? '' : ' al <strong>'.dol_print_date($availabilityEndDay->getTimestamp(), 'day').'</strong>').'. Selecciona un espacio disponible.</div>';
	print '</section>';
	if ($action !== 'create' || ($availabilitySearch && $availabilityValid)) {
	print '<form id="reservation-booking-form" method="POST" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="add">';
	if ($id) print '<input type="hidden" name="id" value="'.(int)$id.'">';
	print '<input id="reservation-resource-category-value" type="hidden" name="resource_category" value="'.dol_escape_htmltag($resourceCategory).'"><table class="border centpercent reservation-booking-fields"><tr><td>'.$langs->trans('Customer').'</td><td><select class="minwidth300" name="fk_soc" required><option value="">'.$langs->trans('SelectThirdParty').'</option>';
	foreach ($customers as $customer) print '<option value="'.(int)$customer->rowid.'"'.((int) $f['fk_soc'] === (int) $customer->rowid ? ' selected' : '').'>'.dol_escape_htmltag($customer->nom).'</option>';
	print '</select></td></tr><tr><td>'.$langs->trans('Resource').'</td><td><select class="minwidth300" name="resource_choice" required><option value="">'.$langs->trans('ReservationSelectSpace').'</option>';
	$cabinAvailabilityCards = array();
	$ranchAvailabilityCards = array();
	foreach(array('rancho'=>'Ranchos','cabina'=>'Cabins','salon'=>'Lounges') as $type=>$group) {
		print '<optgroup label="'.$langs->trans($group).'" data-resource-category="'.$type.'">';
		$resources = $resourcesByType[$type];
		foreach ($resources as $r) {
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
					if ($period['start'] < $rangeEnd && $period['end'] > $rangeStart) { $cabinUnavailable = true; break; }
				}
			}
			if ($type === 'rancho' && $availabilitySearch && $availabilityValid) {
				foreach (($ranchPeriodsById[(int)$r->rowid] ?? array()) as $period) {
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
		print '<tr style="display:none"><td colspan="2"><input type="hidden" name="pass_type" value="day"><input type="hidden" name="check_out_date" value="'.dol_escape_htmltag($ranchCabinCheckout ? $ranchCabinCheckout->format('Y-m-d') : '').'"><input type="hidden" name="stay_days" value="1"></td></tr>';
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
	print '<link rel="stylesheet" href="'.dol_buildpath('/reservas/css/reservation-estimate.css', 1).'?v=20261119-redesign-16">';
		print '<script defer src="'.dol_buildpath('/reservas/js/reservation-estimate.js', 1).'?v=20261117-night-discount-override"></script>';
	}
