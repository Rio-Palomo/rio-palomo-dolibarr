<?php
require_once __DIR__.'/../../main.inc.php';
require_once __DIR__.'/lib/reservas.lib.php';
require_once __DIR__.'/class/CabinRepository.php';

$langs->loadLangs(array('reservas@reservas'));
if (!isModEnabled('reservas')) accessforbidden();
if (!$user->hasRight('reservas', 'booking', 'read')) accessforbidden();

/* Actions */
$repository = new ReservasCabinRepository($db, $conf->entity);
$token = newToken();
$action = GETPOST('action', 'aZ09');
$id = GETPOSTINT('id');
$name = GETPOST('name', 'alphanohtml');
$number = GETPOSTINT('number');
$typeId = GETPOSTINT('fk_type');
$sortBy = GETPOST('sort_by', 'aZ09');
$sortDirection = strtoupper(GETPOST('sort_direction', 'aZ09'));

if (in_array($action, array('add', 'update'), true)) {
	if (!$user->hasRight('reservas', 'booking', 'write')) accessforbidden();
	if (empty($_SESSION['newtoken']) || GETPOST('token', 'alphanohtml') !== $_SESSION['newtoken']) accessforbidden();
	if ($name === '' || $number < 1 || $typeId < 1) {
		setEventMessages($langs->trans('CabinRequiredFields'), null, 'errors');
	} else {
		$result = $repository->save($action === 'update' ? $id : 0, $name, $number, $typeId);
		if ($result === true) {
			header('Location: '.$_SERVER['PHP_SELF']);
			exit;
		} elseif ($result === 'invalid_type') {
			setEventMessages($langs->trans('CabinRequiredFields'), null, 'errors');
		} else {
			setEventMessages($repository->getLastError(), null, 'errors');
		}
	}
} elseif ($action === 'delete') {
	if (!$user->hasRight('reservas', 'booking', 'delete')) accessforbidden();
	if (empty($_SESSION['newtoken']) || GETPOST('token', 'alphanohtml') !== $_SESSION['newtoken']) accessforbidden();
	if (!$repository->delete($id)) setEventMessages($repository->getLastError(), null, 'errors');
	else {
		header('Location: '.$_SERVER['PHP_SELF']);
		exit;
	}
}

/* Views */
$isForm = in_array($action, array('create', 'edit'), true);
if ($isForm) {
	$cabin = array('name' => '', 'number' => '', 'fk_type' => '');
	if ($action === 'edit') {
		$existingCabin = $repository->findCabin($id);
		if ($existingCabin) $cabin = array_merge($cabin, (array) $existingCabin);
	}
	$types = $repository->findTypes();
} else {
	if (!in_array($sortBy, array('type', 'price', 'number'), true)) $sortBy = 'number';
	if (!in_array($sortDirection, array('ASC', 'DESC'), true)) $sortDirection = 'ASC';
	$totalValue = $repository->getTotalNightlyValue();
	$cabins = $repository->findCabins($sortBy, $sortDirection);
}

llxHeader('', $langs->trans('Cabins'));
print load_fiche_titre($langs->trans('Cabins'));
require __DIR__.'/tpl/cabins_list.tpl.php';
llxFooter();
$db->close();
