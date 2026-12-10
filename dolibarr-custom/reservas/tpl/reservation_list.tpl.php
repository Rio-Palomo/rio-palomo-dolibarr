<?php
	$exportUrl = dol_buildpath('/reservas/reservations_export.php', 1);
	print '<link rel="stylesheet" href="'.dol_buildpath('/reservas/css/reservation-ui.css', 1).'?v=20261119-redesign-16">';
	print '<header class="reservas-hero"><div class="reservas-hero__copy"><span class="reservas-hero__eyebrow"><i></i> RÍO PALOMO <span>·</span> ESPACIOS</span><h1>Reservas</h1><p>Administra disponibilidad y mantén cada estancia en orden.</p></div><div class="reservas-hero__actions">';
	if ($user->hasRight('reservas','booking','write')) print '<a class="reservas-primary-action" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=create"><span aria-hidden="true">＋</span> '.$langs->trans('NewReservation').'</a>';
	print '</div></header>';
	print '<section class="reservation-export-toolbar" aria-label="Exportar reservas">';
	print '<a class="reservas-primary-action reservation-export-toolbar__button" href="'.dol_escape_htmltag($exportUrl.'?period=all').'">'.$langs->trans('ExportAllReservations').'</a>';
	print '<form id="reservation-export-range-form" class="reservation-export-toolbar__group" method="GET" action="'.dol_escape_htmltag($exportUrl).'"><label>Desde<input id="reservation-export-date-from" type="date" name="date_from" required></label><label>Hasta<input id="reservation-export-date-to" type="date" name="date_to" required></label><button class="reservas-primary-action reservation-export-toolbar__button" type="submit" name="period" value="range">'.$langs->trans('ExportReservationsByRange').'</button></form>';
	print '</section>';
	print '<link rel="stylesheet" href="'.dol_buildpath('/reservas/css/reservation-estimate.css', 1).'?v=20261119-redesign-16">';
	$ascendingUrl = $_SERVER['PHP_SELF'].'?sort_by='.urlencode($sortBy).'&sort_direction=ASC';
	$descendingUrl = $_SERVER['PHP_SELF'].'?sort_by='.urlencode($sortBy).'&sort_direction=DESC';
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
	$createReservationEnd = clone $calendarDate;
	$createReservationEnd->modify('+1 day');
	$createReservationUrl = $_SERVER['PHP_SELF'].'?action=create&resource_category=cabina&check_in_date='.$selectedKey.'&check_out_date='.$createReservationEnd->format('Y-m-d').'&availability_search=1';
	$todayKey = $todayDate;
	print '<link rel="stylesheet" href="'.dol_buildpath('/reservas/css/reservation-calendar.css', 1).'?v=20261210-export-primary-finish">';
	print '<section class="reservation-calendar"><header class="reservation-calendar__header"><div><span class="reservation-calendar__eyebrow">RESERVAS</span><h2>Calendario de espacios</h2><p>Elige un día para consultar qué espacios están reservados.</p></div><nav aria-label="Navegar por mes"><a class="button" href="'.dol_escape_htmltag($_SERVER['PHP_SELF'].'?calendar_date='.$previousMonth->format('Y-m-d')).'" aria-label="Mes anterior">‹</a><strong>'.dol_escape_htmltag($calendarMonthLabel).'</strong><a class="button" href="'.dol_escape_htmltag($_SERVER['PHP_SELF'].'?calendar_date='.$nextMonth->format('Y-m-d')).'" aria-label="Mes siguiente">›</a><a class="reservation-calendar__today" href="'.dol_escape_htmltag($_SERVER['PHP_SELF'].'?calendar_date='.$todayKey).'">Hoy</a></nav></header><div class="reservation-calendar__grid">';
	foreach ($weekdays as $weekday) print '<div class="reservation-calendar__weekday">'.$weekday.'</div>';
	for ($blank=0; $blank<$offset; $blank++) print '<div class="reservation-calendar__blank" aria-hidden="true"></div>';
	for ($dayNumber=1; $dayNumber<=$calendarDays; $dayNumber++) {
		$dayKey = $calendarMonth->format('Y-m-').str_pad((string)$dayNumber, 2, '0', STR_PAD_LEFT);
		$dayBookings = isset($bookingsByDay[$dayKey]) ? $bookingsByDay[$dayKey] : array();
		$spaceNames = array();
		foreach ($dayBookings as $dayBooking) $spaceNames[$dayBooking['id']] = $dayBooking['space_name'].' · #'.$dayBooking['id'];
		print '<a class="reservation-calendar__day'.($dayKey===$selectedKey?' is-selected':'').($dayKey===$todayKey?' is-today':'').(count($spaceNames)?' has-bookings':'').'" href="'.dol_escape_htmltag($_SERVER['PHP_SELF'].'?calendar_date='.$dayKey).'"'.($dayKey===$todayKey?' aria-current="date"':'').'><span>'.$dayNumber.'</span>';
		if ($spaceNames) foreach ($spaceNames as $spaceName) print '<small>'.dol_escape_htmltag($spaceName).'</small>';
		else print '<small>Disponible</small>';
		print '</a>';
	}
	print '</div><div class="reservation-calendar__details"><h3>Espacios reservados el '.dol_print_date($calendarDate->getTimestamp(), 'day').'</h3>';
	if ($user->hasRight('reservas', 'booking', 'write')) print '<a class="button reservation-calendar__create" href="'.dol_escape_htmltag($createReservationUrl).'">Crear reserva para este día</a>';
	if (!empty($bookingsByDay[$selectedKey])) {
		print '<div class="reservation-calendar__bookings">';
		foreach ($bookingsByDay[$selectedKey] as $booking) print '<article data-reservation-id="'.(int)$booking['id'].'" class="reservation-calendar__booking--'.dol_escape_htmltag($booking['status']).'"><strong>'.dol_escape_htmltag($booking['space_name']).' · #'.(int)$booking['id'].'</strong><span>'.dol_escape_htmltag($booking['customer']).'</span><small>'.($booking['resource_type'] === 'rancho' ? 'Todo el día' : dol_print_date($db->jdate($booking['check_in']), 'dayhour').' – '.dol_print_date($db->jdate($booking['check_out']), 'dayhour')).'</small><em>'.$langs->trans($labels[$booking['status']] ?? 'ReservationStatusPending').'</em></article>';
		print '</div>';
	} else print '<p class="reservation-calendar__empty">No hay espacios reservados para este día.</p>';
	print '</div></section>';
	print '<form method="GET" class="reservation-sortbar" id="reservation-sort" onsubmit="return false"><label class="reservation-sortbar__label" for="reservation-search">Buscar</label><input type="search" id="reservation-search" name="reservation_search" value="'.dol_escape_htmltag($reservationSearch).'" placeholder="ID, cliente, espacio o estado"><label class="reservation-sortbar__label" for="reservation-sort-select">Ordenar por</label><select class="flat reservation-sortbar__select" id="reservation-sort-select" name="sort_by"><option value="type"'.($sortBy==='type'?' selected':'').'>Tipo</option><option value="price"'.($sortBy==='price'?' selected':'').'>'.$langs->trans('Total').'</option><option value="number"'.($sortBy==='number'?' selected':'').'>Numero</option><option value="id"'.($sortBy==='id'?' selected':'').'>ID</option></select><input type="hidden" name="sort_direction" value="'.$sortDirection.'"><span class="reservation-sortbar__arrows"><a class="reservation-sortbar__direction'.($sortDirection==='ASC'?' is-active':'').'" href="'.dol_escape_htmltag($ascendingUrl).'" title="Ascendente" aria-label="Orden ascendente">↑</a><a class="reservation-sortbar__direction'.($sortDirection==='DESC'?' is-active':'').'" href="'.dol_escape_htmltag($descendingUrl).'" title="Descendente" aria-label="Orden descendente">↓</a></span><a class="reservation-sortbar__reset" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">Limpiar orden</a></form>';
	print '<div class="reservation-list-shell"><table class="noborder centpercent reservation-list"><tr class="liste_titre"><th>ID</th><th>'.$langs->trans('Customer').'</th><th>'.$langs->trans('Resource').'</th><th>Pase</th><th>'.$langs->trans('CheckIn').'</th><th>'.$langs->trans('CheckOut').'</th><th>'.$langs->trans('Breakfast').'</th><th class="right">Importe de alojamiento</th><th class="right">Importe de desayuno</th><th class="right">Tarifa total</th><th class="right">Descuento</th><th class="right">'.$langs->trans('Total').'</th><th>'.$langs->trans('Status').'</th><th></th></tr>';
	foreach ($reservations as $r) {
		if ($r->resource_type === 'cabina') $name = $r->cabin_number ? $r->cabin_number.' ('.$langs->trans($r->cabin_type).')' : '';
		elseif ($r->resource_type === 'rancho') $name = $r->ranch_number ? $r->ranch_number.' ('.$langs->trans($r->ranch_type).')' : '';
		else $name = $langs->trans('Lounge');
		$breakfastAmount = (float) $r->breakfast_amount;
		$accommodationAmount = max(0, (float) $r->amount + (float) $r->discount_amount - $breakfastAmount);
		$tariffTotal = $accommodationAmount + $breakfastAmount;

		$statusClass = in_array($r->status, array('cancelled', 'no_show'), true) ? 'completed' : $r->status;
		print '<tr class="oddeven reservation-row reservation-row--'.dol_escape_htmltag($statusClass).'" data-reservation-id="'.(int)$r->rowid.'"><td><span class="reservation-row__marker" aria-label="'.dol_escape_htmltag($langs->trans($labels[$statusClass] ?? 'ReservationStatusCompleted')).'" title="'.dol_escape_htmltag($langs->trans($labels[$statusClass] ?? 'ReservationStatusCompleted')).'"></span>'.(int)$r->rowid.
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
			print '<td class="reservation-status-cell"><form class="inline-block" method="POST"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="update_status"><input type="hidden" name="id" value="'.(int)$r->rowid.'"><select name="new_status" aria-label="Estado de la reserva '.(int)$r->rowid.'" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()">';
			foreach ($statuses as $statusOption) print '<option value="'.$statusOption.'"'.($statusClass === $statusOption ? ' selected' : '').'>'.$langs->trans($labels[$statusOption]).'</option>';
			print '</select></form></td>';
		} else print '<td class="reservation-status-cell">'.$langs->trans($labels[$statusClass] ?? 'ReservationStatusPending').'</td>';
		print '<td class="right">';
		if($user->hasRight('reservas','booking','delete'))
			print '<form class="inline-block" method="POST"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="'.(int)$r->rowid.'"><button class="button">'.$langs->trans('Delete').'</button></form>';
		print '</td></tr>';
	}
	print '</table></div>';
