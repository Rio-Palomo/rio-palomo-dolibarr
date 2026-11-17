<?php
/* Copyright (C) 2026 Río Palomo */
require_once __DIR__.'/../../main.inc.php';
require_once __DIR__.'/lib/reservas.lib.php';
$langs->loadLangs(array('reservas@reservas'));
$formtoken = newToken();
if (!isModEnabled('reservas')) accessforbidden();
if (!$user->hasRight('reservas', 'booking', 'read')) accessforbidden();
$action = GETPOST('action', 'aZ09');
$id = GETPOSTINT('id');
$type = GETPOST('type', 'alphanohtml');
$price = price2num(GETPOST('price_per_night', 'alphanohtml'));
$capacity = GETPOSTINT('capacity');
$breakfast = GETPOSTINT('includes_breakfast') ? 1 : 0;
$breakfastPrice = price2num(GETPOST('breakfast_price', 'alphanohtml'));

/* Actions */
if (in_array($action, array('add', 'update', 'delete'), true)) {
	if (empty($_SESSION['newtoken']) || GETPOST('token', 'alphanohtml') !== $_SESSION['newtoken']) accessforbidden();
	if ($action === 'delete') {
		if (!$user->hasRight('reservas', 'booking', 'delete')) accessforbidden();
		$sql = "DELETE FROM ".$db->prefix()."cabinas_type WHERE rowid=".(int) $id." AND entity=".(int) $conf->entity." AND NOT EXISTS (SELECT 1 FROM ".$db->prefix()."cabinas_cabin WHERE fk_type=".(int) $id." AND entity=".(int) $conf->entity.")";
		$resql = $db->query($sql);
		if (!$resql) setEventMessages($db->lasterror(), null, 'errors');
		elseif ($db->affected_rows($resql) < 1) setEventMessages($langs->trans('CabinTypeInUseOrMissing'), null, 'errors');
		else { header('Location: '.$_SERVER['PHP_SELF']); exit; }
	} else {
		if (!$user->hasRight('reservas', 'booking', 'write')) accessforbidden();
		if ($type === '' || $capacity < 1 || $price < 0 || $breakfastPrice < 0) setEventMessages($langs->trans('CabinTypeRequiredFields'), null, 'errors');
		else {
			$escapedType = $db->escape($type);
			$sql = $action === 'add'
				? "INSERT INTO ".$db->prefix()."cabinas_type (type, price_per_night, capacity, includes_breakfast, breakfast_price, entity) VALUES ('".$escapedType."', ".(float) $price.", ".(int) $capacity.", ".(int) $breakfast.", ".(float) $breakfastPrice.", ".(int) $conf->entity.")"
				: "UPDATE ".$db->prefix()."cabinas_type SET type='".$escapedType."', price_per_night=".(float) $price.", capacity=".(int) $capacity.", includes_breakfast=".(int) $breakfast.", breakfast_price=".(float) $breakfastPrice." WHERE rowid=".(int) $id." AND entity=".(int) $conf->entity;
			if (!$db->query($sql)) setEventMessages($db->lasterror(), null, 'errors');
			else { header('Location: '.$_SERVER['PHP_SELF']); exit; }
		}
	}
}

/* Views */
llxHeader('', $langs->trans('CabinTypes'));
print load_fiche_titre($langs->trans('CabinTypes'));
if ($action === 'create' || $action === 'edit') {
	$row = array('type' => '', 'price_per_night' => '0.00', 'capacity' => 1, 'includes_breakfast' => 0, 'breakfast_price' => '0.00');
	if ($action === 'edit') {
		$res = $db->query("SELECT * FROM ".$db->prefix()."cabinas_type WHERE rowid=".(int) $id." AND entity=".(int) $conf->entity);
		if ($res && ($obj = $db->fetch_object($res))) $row = (array) $obj;
	}
	print '<form method="POST" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'"><input type="hidden" name="token" value="'.$formtoken.'">';
	print '<input type="hidden" name="action" value="'.($action === 'create' ? 'add' : 'update').'">';
	if ($id) print '<input type="hidden" name="id" value="'.(int) $id.'">';
	print '<table class="border centpercent"><tr><td>'.$langs->trans('CabinType').'</td><td><input required maxlength="90" name="type" value="'.dol_escape_htmltag($row['type']).'"></td></tr>';
	print '<tr><td>'.$langs->trans('PricePerNight').' (CRC)</td><td><input required type="number" min="0" step="0.01" name="price_per_night" value="'.dol_escape_htmltag($row['price_per_night']).'"></td></tr>';
	print '<tr><td>'.$langs->trans('Capacity').'</td><td><input required type="number" min="1" name="capacity" value="'.(int) $row['capacity'].'"></td></tr>';
	print '<tr><td>'.$langs->trans('IncludesBreakfast').'</td><td><input type="checkbox" name="includes_breakfast" value="1"'.($row['includes_breakfast'] ? ' checked' : '').'></td></tr>';
	print '<tr><td>'.$langs->trans('BreakfastPrice').' (CRC)</td><td><input required type="number" min="0" step="0.01" name="breakfast_price" value="'.dol_escape_htmltag($row['breakfast_price']).'"></td></tr>';
	print '<tr><td>'.$langs->trans('TotalCabinNightlyPrice').' (CRC)</td><td><input type="text" id="cabin-nightly-total" readonly value=""></td></tr></table><div class="center"><input class="button" type="submit" value="'.$langs->trans('Save').'"> <a class="button" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">'.$langs->trans('Cancel').'</a></div></form>';
	print '<script>(function(){var form=document.querySelector("form"),nightly=form.querySelector("[name=price_per_night]"),breakfast=form.querySelector("[name=breakfast_price]"),total=document.getElementById("cabin-nightly-total");function update(){total.value=((parseFloat(nightly.value)||0)+(parseFloat(breakfast.value)||0)).toFixed(2);}nightly.addEventListener("input",update);breakfast.addEventListener("input",update);update();})();</script>';
} else {
	if ($user->hasRight('reservas', 'booking', 'write')) print '<div class="tabsAction"><a class="butAction" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=create">'.$langs->trans('NewCabinType').'</a> <a class="butAction" href="'.DOL_URL_ROOT.'/custom/reservas/cabins_list.php">'.$langs->trans('BackToCabins').'</a></div>';
	$res = $db->query("SELECT * FROM ".$db->prefix()."cabinas_type WHERE entity=".(int) $conf->entity." ORDER BY type");
	print '<table class="noborder centpercent"><tr class="liste_titre"><th>'.$langs->trans('CabinType').'</th><th>'.$langs->trans('PricePerNight').'</th><th>'.$langs->trans('Capacity').'</th><th>'.$langs->trans('IncludesBreakfast').'</th><th>'.$langs->trans('BreakfastPrice').'</th><th>'.$langs->trans('TotalCabinNightlyPrice').'</th><th></th></tr>';
	if ($res) while ($obj = $db->fetch_object($res)) {
		print '<tr class="oddeven"><td>'.dol_escape_htmltag($obj->type).'</td><td class="right">'.reservasPrice($obj->price_per_night).'</td><td>'.(int) $obj->capacity.'</td><td>'.yn($obj->includes_breakfast).'</td><td class="right">'.reservasPrice($obj->breakfast_price).'</td><td class="right">'.reservasPrice((float)$obj->price_per_night + (float)$obj->breakfast_price).'</td><td class="right">';
		if ($user->hasRight('reservas', 'booking', 'write')) print '<a href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=edit&id='.(int) $obj->rowid.'">'.$langs->trans('Edit').'</a> ';
		if ($user->hasRight('reservas', 'booking', 'delete')) print '<form class="inline-block" method="POST"><input type="hidden" name="token" value="'.$formtoken.'"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="'.(int) $obj->rowid.'"><button class="button" onclick="return confirm(\''.dol_escape_js($langs->trans('ConfirmDeleteCabinType')).'\')">'.$langs->trans('Delete').'</button></form>';
		print '</td></tr>';
	}
	print '</table>';
}
llxFooter();
$db->close();
