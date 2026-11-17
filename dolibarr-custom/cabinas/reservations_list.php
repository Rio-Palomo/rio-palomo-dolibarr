<?php
/* Copyright (C) 2026 Río Palomo */
require_once __DIR__.'/../../main.inc.php';
$langs->loadLangs(array('cabinas@cabinas', 'companies'));
if (!isModEnabled('cabinas')) accessforbidden();
if (!$user->hasRight('cabinas', 'cabin', 'read')) accessforbidden();

$action = GETPOST('action', 'aZ09');
$id = GETPOSTINT('id');
$formtoken = newToken();
$formdata = array(
	'fk_soc' => GETPOSTINT('fk_soc'),
	'fk_cabin' => GETPOSTINT('fk_cabin'),
	'check_in' => GETPOST('check_in', 'alphanohtml'),
	'check_out' => GETPOST('check_out', 'alphanohtml'),
	'include_breakfast' => GETPOSTINT('include_breakfast'),
	'breakfast_price' => GETPOST('breakfast_price', 'alphanohtml'),
	'status' => GETPOST('status', 'aZ09') ?: 'pending'
);
$reservationStatuses = array('pending', 'confirmed', 'in_progress', 'completed', 'cancelled');
$reservationStatusLabels = array(
	'pending' => 'ReservationStatusPending',
	'confirmed' => 'ReservationStatusConfirmed',
	'in_progress' => 'ReservationStatusInProgress',
	'completed' => 'ReservationStatusCompleted',
	'cancelled' => 'ReservationStatusCancelled'
);

/* Actions */
if (in_array($action, array('add', 'update', 'delete'), true)) {
	if (empty($_SESSION['newtoken']) || GETPOST('token', 'alphanohtml') !== $_SESSION['newtoken']) accessforbidden();
	if ($action === 'delete') {
		if (!$user->hasRight('cabinas', 'cabin', 'delete')) accessforbidden();
		$sql = "DELETE FROM ".$db->prefix()."cabinas_rental WHERE rowid=".(int) $id." AND entity=".(int) $conf->entity;
		if ($db->query($sql)) {
			header('Location: '.$_SERVER['PHP_SELF']);
			exit;
		}
		setEventMessages($db->lasterror(), null, 'errors');
	} else {
		if (!$user->hasRight('cabinas', 'cabin', 'write')) accessforbidden();
		if ($action === 'update') {
			$existingres = $db->query("SELECT check_in, check_out FROM ".$db->prefix()."cabinas_rental WHERE rowid=".(int) $id." AND entity=".(int) $conf->entity);
			$existingreservation = $existingres ? $db->fetch_object($existingres) : false;
			if ($existingreservation) {
				$formdata['check_in'] = str_replace(' ', 'T', substr($existingreservation->check_in, 0, 16));
				$formdata['check_out'] = str_replace(' ', 'T', substr($existingreservation->check_out, 0, 16));
			} else {
				$formdata['check_in'] = '';
				$formdata['check_out'] = '';
			}
		}
		$checkIn = DateTime::createFromFormat('!Y-m-d\TH:i', $formdata['check_in']);
		$checkOut = DateTime::createFromFormat('!Y-m-d\TH:i', $formdata['check_out']);
		$inErrors = DateTime::getLastErrors();
		$outErrors = DateTime::getLastErrors();
		$invalidDate = !$checkIn || !$checkOut
			|| ($inErrors && ($inErrors['warning_count'] || $inErrors['error_count']))
			|| ($outErrors && ($outErrors['warning_count'] || $outErrors['error_count']));
		$errors = array();
		if (!$formdata['fk_soc'] || !$formdata['fk_cabin'] || $invalidDate || $checkIn >= $checkOut) {
			$errors[] = $langs->trans('ReservationRequiredFields');
		} elseif (!in_array($formdata['status'], $reservationStatuses, true)) {
			$errors[] = $langs->trans('ReservationInvalidStatus');
		} else {
			$clientres = $db->query("SELECT rowid FROM ".$db->prefix()."societe WHERE rowid=".(int) $formdata['fk_soc']." AND client IN (1, 3) AND entity IN (".getEntity('societe').")");
			$cabinres = $db->query("SELECT c.rowid, t.price_per_night, t.includes_breakfast, t.breakfast_price FROM ".$db->prefix()."cabinas_cabin c INNER JOIN ".$db->prefix()."cabinas_type t ON t.rowid=c.fk_type AND t.entity=c.entity WHERE c.rowid=".(int) $formdata['fk_cabin']." AND c.entity=".(int) $conf->entity);
			$cabin = $cabinres ? $db->fetch_object($cabinres) : false;
			if (!$clientres || !$db->fetch_object($clientres) || !$cabin) {
				$errors[] = $langs->trans('ReservationInvalidCustomerOrCabin');
			} else {
				$inSql = $db->escape($checkIn->format('Y-m-d H:i:s'));
				$outSql = $db->escape($checkOut->format('Y-m-d H:i:s'));
				$overlapSql = "SELECT rowid FROM ".$db->prefix()."cabinas_rental WHERE fk_cabin=".(int) $formdata['fk_cabin']." AND entity=".(int) $conf->entity." AND status NOT IN ('cancelled', 'completed', 'no_show') AND check_in < '".$outSql."' AND check_out > '".$inSql."'";
				if ($action === 'update') $overlapSql .= " AND rowid <> ".(int) $id;
				if (in_array($formdata['status'], array('cancelled', 'completed', 'no_show'), true)) $overlapSql .= " AND 1 = 0";
				$overlapres = $db->query($overlapSql);
				if (!$overlapres) $errors[] = $db->lasterror();
				elseif ($db->num_rows($overlapres)) $errors[] = $langs->trans('ReservationCabinUnavailable');
				else {
					$checkInDay = clone $checkIn;
					$checkOutDay = clone $checkOut;
					$checkInDay->setTime(0, 0);
					$checkOutDay->setTime(0, 0);
					$nights = (int) $checkInDay->diff($checkOutDay)->days;
				$withBreakfast = $formdata['include_breakfast'] ? 1 : 0;
				$breakfastRate = 0;
				if ($withBreakfast) {
					if ((int) $cabin->includes_breakfast) $breakfastRate = (float) $cabin->breakfast_price;
					else {
						$breakfastRate = price2num($formdata['breakfast_price']);
						if ($formdata['breakfast_price'] === '' || $breakfastRate < 0) $errors[] = $langs->trans('BreakfastPriceRequired');
					}
				}
					$cabinAmount = (float) $cabin->price_per_night * $nights;
				$breakfastAmount = $withBreakfast ? (float) $breakfastRate * $nights : 0;
					$totalAmount = $cabinAmount + $breakfastAmount;
				if (!$errors && $action === 'add') {
						$statusSql = $db->escape($formdata['status']);
						$sql = "INSERT INTO ".$db->prefix()."cabinas_rental (fk_soc, fk_cabin, check_in, check_out, cabin_amount, includes_breakfast, breakfast_amount, total_amount, status, reservation_date, entity, datec) VALUES (".(int) $formdata['fk_soc'].", ".(int) $formdata['fk_cabin'].", '".$inSql."', '".$outSql."', ".(float) $cabinAmount.", ".(int) $withBreakfast.", ".(float) $breakfastAmount.", ".(float) $totalAmount.", '".$statusSql."', '".$db->idate(dol_now())."', ".(int) $conf->entity.", '".$db->idate(dol_now())."')";
				} elseif (!$errors) {
						$statusSql = $db->escape($formdata['status']);
						$sql = "UPDATE ".$db->prefix()."cabinas_rental SET fk_soc=".(int) $formdata['fk_soc'].", fk_cabin=".(int) $formdata['fk_cabin'].", check_in='".$inSql."', check_out='".$outSql."', cabin_amount=".(float) $cabinAmount.", includes_breakfast=".(int) $withBreakfast.", breakfast_amount=".(float) $breakfastAmount.", total_amount=".(float) $totalAmount.", status='".$statusSql."' WHERE rowid=".(int) $id." AND entity=".(int) $conf->entity;
					}
					if (!empty($sql) && $db->query($sql)) {
						header('Location: '.$_SERVER['PHP_SELF']);
						exit;
					}
					$errors[] = $db->lasterror();
				}
			}
		}
		if ($errors) setEventMessages('', $errors, 'errors');
	}
}

/* Views */
llxHeader('', $langs->trans('Reservations'));
print load_fiche_titre($langs->trans('Reservations'));
$isForm = in_array($action, array('create', 'edit', 'add', 'update'), true);
if ($isForm && $user->hasRight('cabinas', 'cabin', 'write')) {
	if (in_array($action, array('edit', 'update'), true) && $id && !$formdata['check_in']) {
		$res = $db->query("SELECT fk_soc, fk_cabin, check_in, check_out, includes_breakfast, status FROM ".$db->prefix()."cabinas_rental WHERE rowid=".(int) $id." AND entity=".(int) $conf->entity);
		if ($res && ($row = $db->fetch_object($res))) {
			$formdata['fk_soc'] = (int) $row->fk_soc;
			$formdata['fk_cabin'] = (int) $row->fk_cabin;
			$formdata['check_in'] = str_replace(' ', 'T', substr($row->check_in, 0, 16));
			$formdata['check_out'] = str_replace(' ', 'T', substr($row->check_out, 0, 16));
			$formdata['include_breakfast'] = (int) $row->includes_breakfast;
			$formdata['status'] = $row->status;
		}
	}
	print '<form method="POST" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'"><input type="hidden" name="token" value="'.$formtoken.'">';
	print '<input type="hidden" name="action" value="'.(in_array($action, array('create', 'add'), true) ? 'add' : 'update').'">';
	if ($id) print '<input type="hidden" name="id" value="'.(int) $id.'">';
	print '<table class="border centpercent"><tr><td class="titlefield">'.$langs->trans('Customer').'</td><td><select name="fk_soc" class="minwidth300" required><option value="">'.$langs->trans('SelectThirdParty').'</option>';
	$clients = $db->query("SELECT rowid, nom FROM ".$db->prefix()."societe WHERE client IN (1, 3) AND entity IN (".getEntity('societe').") ORDER BY nom");
	if ($clients) while ($client = $db->fetch_object($clients)) print '<option value="'.(int) $client->rowid.'"'.(((int) $formdata['fk_soc'] === (int) $client->rowid) ? ' selected' : '').'>'.dol_escape_htmltag($client->nom).'</option>';
	print '</select></td></tr><tr><td>'.$langs->trans('Cabin').'</td><td><select name="fk_cabin" class="minwidth300" required><option value="">'.$langs->trans('SelectCabin').'</option>';
	$cabins = $db->query("SELECT c.rowid, c.number, t.type, t.price_per_night, t.includes_breakfast, t.breakfast_price FROM ".$db->prefix()."cabinas_cabin c INNER JOIN ".$db->prefix()."cabinas_type t ON t.rowid=c.fk_type AND t.entity=c.entity WHERE c.entity=".(int) $conf->entity." ORDER BY c.number");
	if ($cabins) while ($cabinrow = $db->fetch_object($cabins)) {
		print '<option value="'.(int) $cabinrow->rowid.'" data-nightly="'.dol_escape_htmltag((string) $cabinrow->price_per_night).'" data-breakfast-available="'.(int) $cabinrow->includes_breakfast.'" data-breakfast-nightly="'.dol_escape_htmltag((string) $cabinrow->breakfast_price).'"'.(((int) $formdata['fk_cabin'] === (int) $cabinrow->rowid) ? ' selected' : '').'>'.dol_escape_htmltag($langs->trans('CabinNumber')).' '.(int) $cabinrow->number.' - '.dol_escape_htmltag($cabinrow->type).'</option>';
	}
	$dateReadOnly = $id ? ' readonly aria-readonly="true"' : '';
	print '</select></td></tr><tr><td>'.$langs->trans('CheckIn').'</td><td><input type="datetime-local" name="check_in" required value="'.dol_escape_htmltag($formdata['check_in']).'"'.$dateReadOnly;
	if ($id) print '><span class="opacitymedium marginleftonly">'.$langs->trans('ReservationDatesLocked').'</span>';
	else print '>';
	print '</td></tr>';
	print '<tr><td>'.$langs->trans('CheckOut').'</td><td><input type="datetime-local" name="check_out" required value="'.dol_escape_htmltag($formdata['check_out']).'"'.$dateReadOnly;
	if ($id) print '><span class="opacitymedium marginleftonly">'.$langs->trans('ReservationDatesLocked').'</span>';
	else print '>';
	print '</td></tr>';
	print '<tr><td>'.$langs->trans('IncludeBreakfast').'</td><td><input type="checkbox" name="include_breakfast" value="1"'.($formdata['include_breakfast'] ? ' checked' : '').'></td></tr>';
	print '<tr id="breakfast-price-row" style="display:none"><td>'.$langs->trans('BreakfastPrice').'</td><td><input type="number" min="0" step="0.01" name="breakfast_price" value="'.dol_escape_htmltag($formdata['breakfast_price']).'"></td></tr>';
	print '<tr><td>'.$langs->trans('Status').'</td><td><select name="status" required>';
	foreach ($reservationStatuses as $reservationStatus) {
		print '<option value="'.dol_escape_htmltag($reservationStatus).'"'.($formdata['status'] === $reservationStatus ? ' selected' : '').'>'.dol_escape_htmltag($langs->trans($reservationStatusLabels[$reservationStatus])).'</option>';
	}
	print '</select></td></tr></table>';
	if (!$id) {
		$currency = getDolGlobalString('MAIN_MONNAIE', 'MXN');
		print '<div id="reservation-estimate" class="border" data-currency="'.dol_escape_htmltag($currency).'" style="display:inline-block; min-width:290px; padding:16px 20px; margin:16px 0; border-left:4px solid #6c8ebf; border-radius:6px;">';
		print '<div class="titre">'.$langs->trans('ReservationEstimate').'</div>';
		print '<div>'.$langs->trans('Nights').': <strong id="estimate-nights">0</strong></div>';
		print '<div>'.$langs->trans('CabinAmount').': <span id="estimate-cabin-amount">—</span></div>';
		print '<div>'.$langs->trans('BreakfastAmount').': <span id="estimate-breakfast-amount">—</span></div>';
		print '<div class="margin-top"><strong>'.$langs->trans('EstimatedTotal').': <span id="estimate-total">—</span></strong></div>';
		print '<div class="opacitymedium">'.$langs->trans('EstimateUpdatesOnInput').'</div></div>';
		print '<script defer src="'.dol_buildpath('/cabinas/js/reservation-estimate.js', 1).'?v=20261116-breakfast-total"></script>';
	}
	print '<script>(function(){var cabin=document.querySelector("[name=fk_cabin]"),breakfast=document.querySelector("[name=include_breakfast]"),price=document.querySelector("[name=breakfast_price]"),row=document.getElementById("breakfast-price-row");if(!cabin||!breakfast||!price||!row)return;function sync(changed){var o=cabin.options[cabin.selectedIndex],included=o&&o.getAttribute("data-breakfast-available")==="1";if(changed){breakfast.checked=!!included;if(price.value===""&&o)price.value=o.getAttribute("data-breakfast-nightly")||"";}row.style.display=breakfast.checked&&!included?"":"none";price.required=breakfast.checked&&!included;}cabin.addEventListener("change",function(){sync(true)});breakfast.addEventListener("change",function(){var o=cabin.options[cabin.selectedIndex];if(breakfast.checked&&price.value===""&&o)price.value=o.getAttribute("data-breakfast-nightly")||"";sync(false)});sync(false);})();</script>';
	print '<div class="center"><input class="button" type="submit" value="'.$langs->trans('Save').'"> <a class="button" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">'.$langs->trans('Cancel').'</a></div></form>';
} else {
	if ($user->hasRight('cabinas', 'cabin', 'write')) print '<div class="tabsAction"><a class="butAction" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=create">'.$langs->trans('NewReservation').'</a></div>';
	$sql = "SELECT r.rowid, r.check_in, r.check_out, r.total_amount, r.includes_breakfast, r.status, s.rowid AS socid, s.nom, c.number FROM ".$db->prefix()."cabinas_rental r INNER JOIN ".$db->prefix()."societe s ON s.rowid=r.fk_soc INNER JOIN ".$db->prefix()."cabinas_cabin c ON c.rowid=r.fk_cabin WHERE r.entity=".(int) $conf->entity." ORDER BY r.check_in DESC";
	$res = $db->query($sql);
	print '<table class="noborder centpercent"><tr class="liste_titre"><th>'.$langs->trans('Customer').'</th><th>'.$langs->trans('Cabin').'</th><th>'.$langs->trans('CheckIn').'</th><th>'.$langs->trans('CheckOut').'</th><th>'.$langs->trans('Breakfast').'</th><th class="right">'.$langs->trans('Total').'</th><th>'.$langs->trans('Status').'</th><th></th></tr>';
	if ($res) while ($reservation = $db->fetch_object($res)) {
		$statusLabel = isset($reservationStatusLabels[$reservation->status]) ? $langs->trans($reservationStatusLabels[$reservation->status]) : dol_escape_htmltag($reservation->status);
		print '<tr class="oddeven"><td><a href="'.DOL_URL_ROOT.'/societe/card.php?socid='.(int) $reservation->socid.'">'.dol_escape_htmltag($reservation->nom).'</a></td><td>'.(int) $reservation->number.'</td><td>'.dol_print_date($db->jdate($reservation->check_in), 'dayhour').'</td><td>'.dol_print_date($db->jdate($reservation->check_out), 'dayhour').'</td><td>'.yn($reservation->includes_breakfast).'</td><td class="right">'.price($reservation->total_amount).'</td><td>'.$statusLabel.'</td><td class="right">';
		if ($user->hasRight('cabinas', 'cabin', 'write')) print '<a href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=edit&id='.(int) $reservation->rowid.'">'.$langs->trans('Edit').'</a> ';
		if ($user->hasRight('cabinas', 'cabin', 'delete')) print '<form class="inline-block" method="POST"><input type="hidden" name="token" value="'.$formtoken.'"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="'.(int) $reservation->rowid.'"><button class="button" onclick="return confirm(\''.dol_escape_js($langs->trans('ConfirmDeleteReservation')).'\')">'.$langs->trans('Delete').'</button></form>';
		print '</td></tr>';
	}
	print '</table>';
}
llxFooter();
$db->close();
