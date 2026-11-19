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
		$deleted = $repository->deleteIfUnused($id);
		if (!$deleted['success']) {
			if ($deleted['in_use_or_missing']) setEventMessages($langs->trans('CabinTypeInUseOrMissing'), null, 'errors');
			else setEventMessages($repository->getLastError(), null, 'errors');
		} else {
			header('Location: '.$_SERVER['PHP_SELF']);
			exit;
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
print load_fiche_titre($langs->trans('CabinTypes'));
require __DIR__.'/tpl/cabin_types_list.tpl.php';
llxFooter();
$db->close();
