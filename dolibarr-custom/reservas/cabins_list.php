<?php
/* Copyright (C) 2026 Río Palomo */
require_once __DIR__.'/../../main.inc.php';
require_once __DIR__.'/lib/reservas.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/class/html.form.class.php';
$langs->loadLangs(array('reservas@reservas'));
$formtoken = newToken();
if (!isModEnabled('reservas')) accessforbidden();
if (!$user->hasRight('reservas', 'booking', 'read')) accessforbidden();
$action = GETPOST('action', 'aZ09');
$id = GETPOSTINT('id');
$name = GETPOST('name', 'alphanohtml');
$number = GETPOSTINT('number');
$typeid = GETPOSTINT('fk_type');
$sortBy = GETPOST('sort_by', 'aZ09');
$sortDirection = strtoupper(GETPOST('sort_direction', 'aZ09'));
$error = 0;

/* Actions */
if ($action === 'add' || $action === 'update') {
	if (!$user->hasRight('reservas', 'booking', 'write')) accessforbidden();
	if (empty($_SESSION['newtoken']) || GETPOST('token', 'alphanohtml') !== $_SESSION['newtoken']) accessforbidden();
	if ($name === '' || $number < 1 || $typeid < 1) {
		setEventMessages($langs->trans('CabinRequiredFields'), null, 'errors');
	} else {
		$typeres = $db->query("SELECT rowid FROM ".$db->prefix()."cabinas_type WHERE rowid=".(int) $typeid." AND entity=".(int) $conf->entity);
		if (!$typeres || !$db->fetch_object($typeres)) {
			$error++;
			setEventMessages($langs->trans('CabinRequiredFields'), null, 'errors');
		} else {
			$escapedName = $db->escape($name);
			$sql = $action === 'add'
				? "INSERT INTO ".$db->prefix()."cabinas_cabin (name, number, fk_type, entity) VALUES ('".$escapedName."', ".(int) $number.", ".(int) $typeid.", ".(int) $conf->entity.")"
				: "UPDATE ".$db->prefix()."cabinas_cabin SET name='".$escapedName."', number=".(int) $number.", fk_type=".(int) $typeid." WHERE rowid=".(int) $id." AND entity=".(int) $conf->entity;
			if (!$db->query($sql)) { $error++; setEventMessages($db->lasterror(), null, 'errors'); }
		}
		if (!$error) { header('Location: '.$_SERVER['PHP_SELF']); exit; }
	}
} elseif ($action === 'delete') {
	if (!$user->hasRight('reservas', 'booking', 'delete')) accessforbidden();
	if (empty($_SESSION['newtoken']) || GETPOST('token', 'alphanohtml') !== $_SESSION['newtoken']) accessforbidden();
	$sql = "DELETE FROM ".$db->prefix()."cabinas_cabin WHERE rowid=".(int) $id." AND entity=".(int) $conf->entity;
	if (!$db->query($sql)) setEventMessages($db->lasterror(), null, 'errors');
	else { header('Location: '.$_SERVER['PHP_SELF']); exit; }
}

/* Views */
llxHeader('', $langs->trans('Cabins'));
print load_fiche_titre($langs->trans('Cabins'));
if ($action !== 'create' && $action !== 'edit') {
	$totalres = $db->query("SELECT SUM(t.price_per_night) AS total_value FROM ".$db->prefix()."cabinas_cabin c INNER JOIN ".$db->prefix()."cabinas_type t ON t.rowid=c.fk_type AND t.entity=c.entity WHERE c.entity=".(int) $conf->entity);
	$totalvalue = 0;
	if ($totalres && ($totalrow = $db->fetch_object($totalres))) $totalvalue = (float) $totalrow->total_value;
	print '<div class="border" style="display:inline-block; min-width:250px; padding:16px 22px; margin:12px 0 20px; border-left:4px solid #6c8ebf; background-color:#fff; box-shadow:0 2px 8px rgba(0,0,0,.08); border-radius:6px;">';
	print '<div class="opacitymedium" style="font-size:0.9em; margin-bottom:6px;">'.$langs->trans('TotalCabinsValue').'</div>';
	print '<div style="font-size:1.6em; font-weight:bold;">'.reservasPrice($totalvalue).'</div>';
	print '</div>';
}
if ($action !== 'create' && $action !== 'edit') {
	$totalres = $db->query("SELECT SUM(t.price_per_night) AS total_value FROM ".$db->prefix()."cabinas_cabin c INNER JOIN ".$db->prefix()."cabinas_type t ON t.rowid=c.fk_type AND t.entity=c.entity WHERE c.entity=".(int) $conf->entity);
	$totalvalue = 0;
	if ($totalres && ($totalrow = $db->fetch_object($totalres))) $totalvalue = (float) $totalrow->total_value;
	print '<div class="border" style="display:inline-block; padding:12px 20px; margin:8px 0 16px;">';
	print '<div class="opacitymedium">'.$langs->trans('TotalCabinsValue').'</div>';
	print '<div class="center"><strong>'.reservasPrice($totalvalue).'</strong></div>';
	print '</div>';
}
$form = new Form($db);
if ($action === 'create' || $action === 'edit') {
	$cabin = array('name' => '', 'number' => '', 'fk_type' => '');
	if ($action === 'edit' && $id > 0) {
		$res = $db->query("SELECT name, number, fk_type FROM ".$db->prefix()."cabinas_cabin WHERE rowid=".(int) $id." AND entity=".(int) $conf->entity);
		if ($res && ($obj = $db->fetch_object($res))) $cabin = (array) $obj;
	}
	print '<form method="POST" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">';
	print '<input type="hidden" name="token" value="'.$formtoken.'">';
	print '<input type="hidden" name="action" value="'.($action === 'create' ? 'add' : 'update').'">';
	if ($id) print '<input type="hidden" name="id" value="'.(int) $id.'">';
	print '<table class="border centpercent"><tr><td>'.$langs->trans('CabinName').'</td><td><input type="text" maxlength="255" name="name" value="'.dol_escape_htmltag($cabin['name']).'" required></td></tr>';
	print '<tr><td>'.$langs->trans('CabinNumber').'</td><td><input type="number" min="1" name="number" value="'.(int) $cabin['number'].'" required></td></tr>';
	print '<tr><td>'.$langs->trans('CabinType').'</td><td><select name="fk_type" required><option value="">—</option>';
	$res = $db->query("SELECT rowid, type FROM ".$db->prefix()."cabinas_type WHERE entity=".(int) $conf->entity." ORDER BY type");
	if ($res) while ($obj = $db->fetch_object($res)) print '<option value="'.(int) $obj->rowid.'"'.(((int) $cabin['fk_type'] === (int) $obj->rowid) ? ' selected' : '').'>'.dol_escape_htmltag($obj->type).'</option>';
	print '</select> <a href="'.DOL_URL_ROOT.'/custom/reservas/cabin_types_list.php">'.$langs->trans('ManageCabinTypes').'</a></td></tr></table><div class="center"><input class="button" type="submit" value="'.$langs->trans('Save').'"> <a class="button" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">'.$langs->trans('Cancel').'</a></div></form>';
} else {
	if ($user->hasRight('reservas', 'booking', 'write')) print '<div class="tabsAction"><a class="butAction" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=create">'.$langs->trans('NewCabin').'</a> <a class="butAction" href="'.DOL_URL_ROOT.'/custom/reservas/cabin_types_list.php">'.$langs->trans('ManageCabinTypes').'</a></div>';
	$sortOptions = array('type'=>'t.type', 'price'=>'t.price_per_night', 'number'=>'c.number');
	if (!isset($sortOptions[$sortBy])) $sortBy = 'number';
	if (!in_array($sortDirection, array('ASC', 'DESC'), true)) $sortDirection = 'ASC';
	print '<link rel="stylesheet" href="'.dol_buildpath('/reservas/css/reservation-estimate.css', 1).'">';
	$ascendingUrl = $_SERVER['PHP_SELF'].'?sort_by='.urlencode($sortBy).'&sort_direction=ASC';
	$descendingUrl = $_SERVER['PHP_SELF'].'?sort_by='.urlencode($sortBy).'&sort_direction=DESC';
	print '<form method="GET" class="reservation-sortbar" id="cabin-sort"><label class="reservation-sortbar__label" for="cabin-sort-select">Ordenar por</label><select class="flat reservation-sortbar__select" id="cabin-sort-select" name="sort_by" onchange="this.form.submit()"><option value="type"'.($sortBy==='type'?' selected':'').'>'.$langs->trans('CabinType').'</option><option value="price"'.($sortBy==='price'?' selected':'').'>'.$langs->trans('PricePerNight').'</option><option value="number"'.($sortBy==='number'?' selected':'').'>'.$langs->trans('CabinNumber').'</option></select><input type="hidden" name="sort_direction" value="'.$sortDirection.'"><span class="reservation-sortbar__arrows"><a class="reservation-sortbar__direction'.($sortDirection==='ASC'?' is-active':'').'" href="'.dol_escape_htmltag($ascendingUrl).'" title="Ascendente" aria-label="Orden ascendente">↑</a><a class="reservation-sortbar__direction'.($sortDirection==='DESC'?' is-active':'').'" href="'.dol_escape_htmltag($descendingUrl).'" title="Descendente" aria-label="Orden descendente">↓</a></span><a class="reservation-sortbar__reset" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">Limpiar orden</a></form>';
	$sql = "SELECT c.rowid, c.name, c.number, t.type, t.price_per_night, t.capacity, t.includes_breakfast FROM ".$db->prefix()."cabinas_cabin c LEFT JOIN ".$db->prefix()."cabinas_type t ON t.rowid=c.fk_type AND t.entity=c.entity WHERE c.entity=".(int) $conf->entity." ORDER BY ".$sortOptions[$sortBy].' '.$sortDirection;
	$res = $db->query($sql);
	print '<table class="noborder centpercent"><tr class="liste_titre"><th>'.$langs->trans('CabinName').'</th><th>'.$langs->trans('CabinNumber').'</th><th>'.$langs->trans('CabinType').'</th><th>'.$langs->trans('PricePerNight').'</th><th>'.$langs->trans('Capacity').'</th><th>'.$langs->trans('Breakfast').'</th><th></th></tr>';
	if ($res) while ($obj = $db->fetch_object($res)) {
		print '<tr class="oddeven"><td>'.dol_escape_htmltag($obj->name).'</td><td>'.(int) $obj->number.'</td><td>'.dol_escape_htmltag($obj->type).'</td><td class="right">'.reservasPrice($obj->price_per_night).'</td><td>'.(int) $obj->capacity.'</td><td>'.yn($obj->includes_breakfast).'</td><td class="right">';
		if ($user->hasRight('reservas', 'booking', 'write')) print '<a href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=edit&id='.(int) $obj->rowid.'">'.$langs->trans('Edit').'</a> ';
		if ($user->hasRight('reservas', 'booking', 'delete')) print '<form class="inline-block" method="POST"><input type="hidden" name="token" value="'.$formtoken.'"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="'.(int) $obj->rowid.'"><button class="button" onclick="return confirm(\''.dol_escape_js($langs->trans('ConfirmDeleteCabin')).'\')">'.$langs->trans('Delete').'</button></form>';
		print '</td></tr>';
	}
	print '</table>';
}
llxFooter();
$db->close();
