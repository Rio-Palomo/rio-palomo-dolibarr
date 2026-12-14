<?php
require_once __DIR__.'/../../main.inc.php';
require_once __DIR__.'/lib/reservas.lib.php';
require_once __DIR__.'/class/CabinTypeRepository.php';

$langs->loadLangs(array('reservas@reservas'));
if (!isModEnabled('reservas')) accessforbidden();
if (!$user->hasRight('reservas', 'booking', 'read')) accessforbidden();

/* Actions */
$repository = new ReservasCabinTypeRepository($db, $conf->entity);
$token = newToken();
$action = GETPOST('action', 'aZ09');
$id = GETPOSTINT('id');
$type = GETPOST('type', 'alphanohtml');
$price = price2num(GETPOST('price_per_night', 'alphanohtml'));
$capacity = GETPOSTINT('capacity');
$includesBreakfast = GETPOSTINT('includes_breakfast') ? 1 : 0;
$breakfastPrice = price2num(GETPOST('breakfast_price', 'alphanohtml'));

if (in_array($action, array('add', 'update', 'delete'), true)) {
	if (empty($_SESSION['newtoken']) || GETPOST('token', 'alphanohtml') !== $_SESSION['newtoken']) accessforbidden();
	if ($action === 'delete') {
		if (!$user->hasRight('reservas', 'booking', 'delete')) accessforbidden();
		$assigned = $repository->getAssignedCabinInfo($id);
		if ($assigned === null) {
			setEventMessages($repository->getLastError(), null, 'errors');
		} elseif ($assigned['count'] > 0) {
			$spaceName = 'Cabina '.(int) $assigned['number'];
			if (trim($assigned['name']) !== '') $spaceName .= ' ('.dol_escape_htmltag($assigned['name']).')';
			if ($assigned['count'] > 1) $spaceName .= ' y otras '.((int) $assigned['count'] - 1).' cabinas';
			setEventMessages($langs->trans('CabinTypeAssignedTo').' '. $spaceName.'.', null, 'errors');
		} elseif ($repository->setActive($id, false)) {
			setEventMessages($langs->trans('CabinTypeDeactivated'), null, 'mesgs');
			header('Location: '.$_SERVER['PHP_SELF']);
			exit;
		} else {
			setEventMessages($repository->getLastError(), null, 'errors');
		}
	} else {
		if (!$user->hasRight('reservas', 'booking', 'write')) accessforbidden();
		if ($type === '' || $capacity < 1 || $price < 0 || $breakfastPrice < 0) {
			setEventMessages($langs->trans('CabinTypeRequiredFields'), null, 'errors');
		} elseif (!$repository->save($action === 'update' ? $id : 0, $type, $price, $capacity, $includesBreakfast, $breakfastPrice)) {
			setEventMessages($repository->getLastError(), null, 'errors');
		} else {
			header('Location: '.$_SERVER['PHP_SELF']);
			exit;
		}
	}
}

/* Views */
$isForm = in_array($action, array('create', 'edit'), true);
if ($isForm) {
	$row = array('type' => '', 'price_per_night' => '0.00', 'capacity' => 1, 'includes_breakfast' => 0, 'breakfast_price' => '0.00');
	if ($action === 'edit') {
		$existingType = $repository->find($id);
		if ($existingType) $row = array_merge($row, (array) $existingType);
	}
} else {
	$types = $repository->findAll();
}

llxHeader('', $langs->trans('CabinTypes'));
print '<link rel="stylesheet" href="'.dol_buildpath('/reservas/css/reservation-ui.css', 1).'?v=20261209-cabin-actions-17">';
print '<div class="reservas-app reservas-app--admin"><header class="reservas-hero reservas-hero--compact"><div class="reservas-hero__copy"><a class="reservas-back-link" href="'.DOL_URL_ROOT.'/custom/reservas/cabins_list.php"><span aria-hidden="true">←</span> Cabinas</a><span class="reservas-hero__eyebrow"><i></i> RÍO PALOMO <span>·</span> ESPACIOS</span><h1>'.($isForm ? ($action === 'edit' ? 'Editar tipo de cabina' : 'Nuevo tipo de cabina') : $langs->trans('CabinTypes')).'</h1><p>Define capacidad, tarifas y servicio de desayuno para las cabinas.</p></div></header>';
require __DIR__.'/tpl/cabin_types_list.tpl.php';
print '</div>';
reservasPrintAjaxNavigation();
llxFooter();
$db->close();
