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
$capacity = GETPOSTINT('capacity');
$price = price2num(GETPOST('price', 'alphanohtml'));

/* Actions */
if (in_array($action, array('add', 'update', 'delete'), true)) {
	if (empty($_SESSION['newtoken']) || GETPOST('token', 'alphanohtml') !== $_SESSION['newtoken']) accessforbidden();
	if ($action === 'delete') {
		if (!$user->hasRight('reservas', 'booking', 'delete')) accessforbidden();
		$sql = "DELETE FROM ".$db->prefix()."reservas_ranch_type WHERE rowid=".(int) $id." AND entity=".(int) $conf->entity." AND NOT EXISTS (SELECT 1 FROM ".$db->prefix()."reservas_ranch WHERE fk_ranch_type=".(int) $id." AND entity=".(int) $conf->entity.")";
		$resql = $db->query($sql);
		if (!$resql) setEventMessages($db->lasterror(), null, 'errors');
		elseif ($db->affected_rows($resql) < 1) setEventMessages($langs->trans('RanchTypeInUseOrMissing'), null, 'errors');
		else { header('Location: '.$_SERVER['PHP_SELF']); exit; }
	} else {
		if (!$user->hasRight('reservas', 'booking', 'write')) accessforbidden();
		if ($type === '' || $capacity < 1 || $price < 0) setEventMessages($langs->trans('RanchTypeRequiredFields'), null, 'errors');
		else {
			$escapedType = $db->escape($type);
			$sql = $action === 'add'
				? "INSERT INTO ".$db->prefix()."reservas_ranch_type (type, capacity, price, entity) VALUES ('".$escapedType."', ".(int) $capacity.", ".(float) $price.", ".(int) $conf->entity.")"
				: "UPDATE ".$db->prefix()."reservas_ranch_type SET type='".$escapedType."', capacity=".(int) $capacity.", price=".(float) $price." WHERE rowid=".(int) $id." AND entity=".(int) $conf->entity;
			if (!$db->query($sql)) setEventMessages($db->lasterror(), null, 'errors');
			else { header('Location: '.$_SERVER['PHP_SELF']); exit; }
		}
	}
}

/* Views */
llxHeader('', $langs->trans('RanchTypes'));
print load_fiche_titre($langs->trans('RanchTypes'));
if ($action === 'create' || $action === 'edit') {
	$row = array('type' => '', 'capacity' => 1, 'price' => '0.00');
	if ($action === 'edit') {
		$res = $db->query("SELECT type, capacity, price FROM ".$db->prefix()."reservas_ranch_type WHERE rowid=".(int) $id." AND entity=".(int) $conf->entity);
		if ($res && ($obj = $db->fetch_object($res))) $row = (array) $obj;
	}
	print '<form method="POST" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'"><input type="hidden" name="token" value="'.$formtoken.'"><input type="hidden" name="action" value="'.($action === 'create' ? 'add' : 'update').'">';
	if ($id) print '<input type="hidden" name="id" value="'.(int) $id.'">';
	print '<table class="border centpercent"><tr><td>'.$langs->trans('RanchType').'</td><td><input required maxlength="80" name="type" value="'.dol_escape_htmltag($row['type']).'"></td></tr>';
	print '<tr><td>'.$langs->trans('Capacity').'</td><td><input required type="number" min="1" step="1" name="capacity" value="'.(int) $row['capacity'].'"></td></tr>';
	print '<tr><td>'.$langs->trans('SpacePrice').' (CRC)</td><td><input required type="number" min="0" step="0.01" name="price" value="'.dol_escape_htmltag((string) $row['price']).'"></td></tr></table><div class="center"><input class="button" type="submit" value="'.$langs->trans('Save').'"> <a class="button" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">'.$langs->trans('Cancel').'</a></div></form>';
} else {
	if ($user->hasRight('reservas', 'booking', 'write')) print '<div class="tabsAction"><a class="butAction" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=create">'.$langs->trans('NewRanchType').'</a> <a class="butAction" href="'.DOL_URL_ROOT.'/custom/reservas/spaces_list.php">'.$langs->trans('BackToSpaces').'</a></div>';
	$res = $db->query("SELECT rowid, type, capacity, price FROM ".$db->prefix()."reservas_ranch_type WHERE entity=".(int) $conf->entity." ORDER BY type, capacity, price");
	print '<table class="noborder centpercent"><tr class="liste_titre"><th>'.$langs->trans('RanchType').'</th><th>'.$langs->trans('Capacity').'</th><th class="right">'.$langs->trans('SpacePrice').'</th><th></th></tr>';
	if ($res) while ($obj = $db->fetch_object($res)) {
		print '<tr class="oddeven"><td>'.dol_escape_htmltag($obj->type).'</td><td>'.(int) $obj->capacity.'</td><td class="right">'.reservasPrice($obj->price).'</td><td class="right">';
		if ($user->hasRight('reservas', 'booking', 'write')) print '<a href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=edit&id='.(int) $obj->rowid.'">'.$langs->trans('Edit').'</a> ';
		if ($user->hasRight('reservas', 'booking', 'delete')) print '<form class="inline-block" method="POST"><input type="hidden" name="token" value="'.$formtoken.'"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="'.(int) $obj->rowid.'"><button class="button" onclick="return confirm(\''.dol_escape_js($langs->trans('ConfirmDeleteRanchType')).'\')">'.$langs->trans('Delete').'</button></form>';
		print '</td></tr>';
	}
	print '</table>';
}
llxFooter();
$db->close();
