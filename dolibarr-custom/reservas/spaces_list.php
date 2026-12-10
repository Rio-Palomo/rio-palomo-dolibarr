<?php
require_once __DIR__.'/../../main.inc.php';
require_once __DIR__.'/lib/reservas.lib.php';
require_once __DIR__.'/class/SpaceRepository.php';

$langs->loadLangs(array('reservas@reservas'));
if (!isModEnabled('reservas')) accessforbidden();
if (!$user->hasRight('reservas', 'booking', 'read')) accessforbidden();

/* Actions */
$repository = new ReservasSpaceRepository($db, $conf->entity);
$action = GETPOST('action', 'aZ09');
$id = GETPOSTINT('id');
$category = GETPOST('category', 'aZ09');
$ranchTypeId = GETPOSTINT('fk_ranch_type');
$sortBy = GETPOST('sort_by', 'aZ09');
$sortDirection = strtoupper(GETPOST('sort_direction', 'aZ09'));
$token = newToken();

if (in_array($action, array('add', 'update', 'delete', 'deactivate_ranch', 'activate_ranch'), true)) {
	if (empty($_SESSION['newtoken']) || GETPOST('token', 'alphanohtml') !== $_SESSION['newtoken']) accessforbidden();

	if ($action === 'delete') {
		if (!$user->hasRight('reservas', 'booking', 'delete')) accessforbidden();
		$category = GETPOST('category', 'aZ09');
		if ($category === 'rancho') {
			setEventMessages('Los ranchos se desactivan para conservar su historial.', null, 'errors');
		} elseif ($category === 'salon') {
			$inUse = $repository->loungeIsInUse($id);
			if ($inUse === null) {
				setEventMessages($repository->getLastError(), null, 'errors');
			} elseif ($inUse) {
				setEventMessages($langs->trans('SpaceInUse'), null, 'errors');
			} elseif (!$repository->delete($category, $id)) {
				setEventMessages($repository->getLastError(), null, 'errors');
			} else {
				header('Location: '.$_SERVER['PHP_SELF']);
				exit;
			}
		}
	} elseif (in_array($action, array('deactivate_ranch', 'activate_ranch'), true)) {
		if (!$user->hasRight('reservas', 'booking', 'delete')) accessforbidden();
		$category = GETPOST('category', 'aZ09');
		$activating = $action === 'activate_ranch';
		if ($category !== 'rancho' || $id <= 0) {
			setEventMessages($langs->trans('SpaceRequiredFields'), null, 'errors');
		} else {
			$inProgress = $activating ? false : $repository->ranchHasInProgressBooking($id);
			if ($inProgress === null) {
				setEventMessages($repository->getLastError(), null, 'errors');
			} elseif ($inProgress) {
				setEventMessages($langs->trans('SpaceHasInProgressBooking'), null, 'errors');
			} elseif ($repository->setRanchActive($id, $activating)) {
				setEventMessages($langs->trans($activating ? 'RanchReactivated' : 'RanchDeactivated'), null, 'mesgs');
				header('Location: '.$_SERVER['PHP_SELF']);
				exit;
			} else {
				setEventMessages($repository->getLastError(), null, 'errors');
			}
		}
	} else {
		if (!$user->hasRight('reservas', 'booking', 'write')) accessforbidden();
		$category = GETPOST('category', 'aZ09');
		$capacity = GETPOSTINT('capacity');
		$number = GETPOSTINT('number');
		$includesGrill = GETPOSTINT('includes_grill') ? 1 : 0;
		$isEdit = ($action === 'update');
		$valid = in_array($category, array('rancho', 'salon'), true);
		if ($category === 'rancho') $valid = $valid && $number > 0 && $ranchTypeId > 0;
		else $valid = $valid && $capacity > 0;
		$existingSpace = $isEdit ? $repository->findSpace($category, $id) : true;

		if (!$valid || ($isEdit && !$existingSpace)) {
			setEventMessages($langs->trans('SpaceRequiredFields'), null, 'errors');
		} else {
			$result = $category === 'salon'
				? $repository->saveLounge($isEdit ? $id : 0, $capacity)
				: $repository->saveRanch($isEdit ? $id : 0, $ranchTypeId, $number, $includesGrill);

			if ($result === true) {
				header('Location: '.$_SERVER['PHP_SELF']);
				exit;
			} elseif ($result === 'exists') {
				setEventMessages('Ya existe el salón. Edite el registro existente.', null, 'errors');
			} elseif ($result === 'invalid_type') {
				setEventMessages($langs->trans('SpaceRequiredFields'), null, 'errors');
			} else {
				setEventMessages($repository->getLastError(), null, 'errors');
			}
		}
	}
}

/* Views */
$isForm = in_array($action, array('create', 'edit'), true);
$space = array('number' => 1, 'fk_ranch_type' => 0, 'capacity' => 1, 'includes_grill' => 0);
if ($isForm) {
	$category = in_array($category, array('rancho', 'salon'), true) ? $category : 'salon';
	if ($action === 'edit') {
		$existingSpace = $repository->findSpace($category, $id);
		if ($existingSpace) $space = array_merge($space, (array) $existingSpace);
	}
	$ranchTypes = $category === 'rancho' ? $repository->findRanchTypes() : array();
} else {
	if (!in_array($sortBy, array('number', 'type', 'price'), true)) $sortBy = 'number';
	if (!in_array($sortDirection, array('ASC', 'DESC'), true)) $sortDirection = 'ASC';
	$lounge = $repository->findLounge();
	$ranches = $repository->findRanches($sortBy, $sortDirection);
}

llxHeader('', $langs->trans('Spaces'));
print '<link rel="stylesheet" href="'.dol_buildpath('/reservas/css/reservation-ui.css', 1).'?v=20261119-redesign-16">';
print '<div class="reservas-app reservas-app--admin"><header class="reservas-hero reservas-hero--compact"><div class="reservas-hero__copy"><a class="reservas-back-link" href="'.DOL_URL_ROOT.'/custom/reservas/reservations_list.php"><span aria-hidden="true">←</span> Reservas</a><span class="reservas-hero__eyebrow"><i></i> RÍO PALOMO <span>·</span> RANCHOS</span><h1>'.($isForm ? (($category === 'rancho' ? 'rancho' : 'salón').' · '.($action === 'edit' ? 'Editar' : 'Nuevo')) : $langs->trans('Spaces')).'</h1><p>Configura los ranchos y el salón disponibles para recibir reservas.</p></div></header>';
require __DIR__.'/tpl/spaces_list.tpl.php';
print '</div>';
reservasPrintAjaxNavigation();
llxFooter();
$db->close();
