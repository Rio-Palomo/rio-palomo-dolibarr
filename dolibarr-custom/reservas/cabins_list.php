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
} elseif (in_array($action, array('deactivate_cabin', 'activate_cabin'), true)) {
	if (!$user->hasRight('reservas', 'booking', 'delete')) accessforbidden();
	if (empty($_SESSION['newtoken']) || GETPOST('token', 'alphanohtml') !== $_SESSION['newtoken']) accessforbidden();
	$activating = $action === 'activate_cabin';
	$inProgress = $activating ? false : $repository->cabinHasInProgressBooking($id);
	if ($inProgress === null) {
		setEventMessages($repository->getLastError(), null, 'errors');
	} elseif ($inProgress) {
		setEventMessages($langs->trans('SpaceHasInProgressBooking'), null, 'errors');
	} elseif ($repository->setActive($id, $activating)) {
		setEventMessages($langs->trans($activating ? 'CabinReactivated' : 'CabinDeactivated'), null, 'mesgs');
		header('Location: '.$_SERVER['PHP_SELF']);
		exit;
	} else {
		setEventMessages($repository->getLastError(), null, 'errors');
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
print '<link rel="stylesheet" href="'.dol_buildpath('/reservas/css/reservation-ui.css', 1).'?v=20261119-redesign-16">';
print '<div class="reservas-app reservas-app--admin"><header class="reservas-hero reservas-hero--compact"><div class="reservas-hero__copy"><a class="reservas-back-link" href="'.DOL_URL_ROOT.'/custom/reservas/reservations_list.php"><span aria-hidden="true">←</span> Reservas</a><span class="reservas-hero__eyebrow"><i></i> RÍO PALOMO <span>·</span> ESPACIOS</span><h1>'.($isForm ? ($action === 'edit' ? 'Editar cabina' : 'Nueva cabina') : $langs->trans('Cabins')).'</h1><p>Administra las cabinas y consulta su valor por noche.</p></div></header>';
require __DIR__.'/tpl/cabins_list.tpl.php';
print '</div>';
reservasPrintAjaxNavigation();
llxFooter();
$db->close();
