<?php
require_once __DIR__.'/../../main.inc.php';
require_once __DIR__.'/lib/reservas.lib.php';
require_once __DIR__.'/class/RanchTypeRepository.php';

$langs->loadLangs(array('reservas@reservas'));
if (!isModEnabled('reservas')) accessforbidden();
if (!$user->hasRight('reservas', 'booking', 'read')) accessforbidden();

/* Actions */
$repository = new ReservasRanchTypeRepository($db, $conf->entity);
$token = newToken();
$action = GETPOST('action', 'aZ09');
$id = GETPOSTINT('id');
$type = GETPOST('type', 'alphanohtml');
$capacity = GETPOSTINT('capacity');
$price = price2num(GETPOST('price', 'alphanohtml'));

if (in_array($action, array('add', 'update', 'delete'), true)) {
	if (empty($_SESSION['newtoken']) || GETPOST('token', 'alphanohtml') !== $_SESSION['newtoken']) accessforbidden();
	if ($action === 'delete') {
		if (!$user->hasRight('reservas', 'booking', 'delete')) accessforbidden();
		$assigned = $repository->getAssignedRanchInfo($id);
		if ($assigned === null) {
			setEventMessages($repository->getLastError(), null, 'errors');
		} elseif ($assigned['count'] > 0) {
			$spaceName = 'Rancho '.(int) $assigned['number'];
			if ($assigned['count'] > 1) $spaceName .= ' y otros '.((int) $assigned['count'] - 1).' ranchos';
			setEventMessages($langs->trans('RanchTypeAssignedTo').' '. $spaceName.'.', null, 'errors');
		} elseif ($repository->setActive($id, false)) {
			setEventMessages($langs->trans('RanchTypeDeactivated'), null, 'mesgs');
			header('Location: '.$_SERVER['PHP_SELF']);
			exit;
		} else {
			setEventMessages($repository->getLastError(), null, 'errors');
		}
	} else {
		if (!$user->hasRight('reservas', 'booking', 'write')) accessforbidden();
		if ($type === '' || $capacity < 1 || $price < 0) {
			setEventMessages($langs->trans('RanchTypeRequiredFields'), null, 'errors');
		} elseif (!$repository->save($action === 'update' ? $id : 0, $type, $capacity, $price)) {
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
	$row = array('type' => '', 'capacity' => 1, 'price' => '0.00');
	if ($action === 'edit') {
		$existingType = $repository->find($id);
		if ($existingType) $row = array_merge($row, (array) $existingType);
	}
} else {
	$types = $repository->findAll();
}

llxHeader('', $langs->trans('RanchTypes'));
print '<link rel="stylesheet" href="'.dol_buildpath('/reservas/css/reservation-ui.css', 1).'?v=20261119-redesign-16">';
print '<div class="reservas-app reservas-app--admin"><header class="reservas-hero reservas-hero--compact"><div class="reservas-hero__copy"><a class="reservas-back-link" href="'.DOL_URL_ROOT.'/custom/reservas/spaces_list.php"><span aria-hidden="true">←</span> '.$langs->trans('Spaces').'</a><span class="reservas-hero__eyebrow"><i></i> RÍO PALOMO <span>·</span> RANCHOS</span><h1>'.($isForm ? ($action === 'edit' ? 'Editar tipo de rancho' : 'Nuevo tipo de rancho') : $langs->trans('RanchTypes')).'</h1><p>Configura las capacidades y tarifas que definen tus ranchos.</p></div></header>';
require __DIR__.'/tpl/ranch_types_list.tpl.php';
print '</div>';
reservasPrintAjaxNavigation();
llxFooter();
$db->close();
