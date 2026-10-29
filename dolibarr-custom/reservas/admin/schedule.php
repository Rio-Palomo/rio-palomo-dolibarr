<?php
require_once __DIR__.'/../../../main.inc.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/admin.lib.php';
require_once __DIR__.'/../lib/reservas.lib.php';
$langs->loadLangs(array('admin', 'reservas@reservas'));
if (!$user->admin) accessforbidden();

$settingNames = array(
	'RESERVAS_DAY_CHECKIN_TIME' => 'day_check_in_time',
	'RESERVAS_DAY_CHECKOUT_TIME' => 'day_check_out_time',
	'RESERVAS_CHECKIN_TIME' => 'check_in_time',
	'RESERVAS_CHECKOUT_TIME' => 'check_out_time',
	'RESERVAS_DISCOUNT_MIN_NIGHTS' => 'discount_min_nights',
	'RESERVAS_DISCOUNT_PERCENT' => 'discount_percent',
);
$settings = array();
foreach ($settingNames as $key => $input) $settings[$key] = GETPOST($input, 'alphanohtml');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (empty($_SESSION['newtoken']) || GETPOST('token', 'alphanohtml') !== $_SESSION['newtoken']) accessforbidden();
	$valid = true;
	foreach (array('RESERVAS_DAY_CHECKIN_TIME', 'RESERVAS_DAY_CHECKOUT_TIME', 'RESERVAS_CHECKIN_TIME', 'RESERVAS_CHECKOUT_TIME') as $key) {
		if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $settings[$key])) $valid = false;
	}
	$minNights = filter_var($settings['RESERVAS_DISCOUNT_MIN_NIGHTS'], FILTER_VALIDATE_INT);
	$discountPercent = filter_var($settings['RESERVAS_DISCOUNT_PERCENT'], FILTER_VALIDATE_FLOAT);
	if ($minNights === false || $minNights < 1 || $discountPercent === false || $discountPercent < 0 || $discountPercent > 100) $valid = false;
	if (!$valid) {
		setEventMessages('Revisa los horarios y el descuento. El mínimo de noches debe ser mayor que cero y el descuento debe estar entre 0 y 100%.', null, 'errors');
	} else {
		$settings['RESERVAS_DISCOUNT_MIN_NIGHTS'] = (string) $minNights;
		$settings['RESERVAS_DISCOUNT_PERCENT'] = (string) $discountPercent;
		$saved = true;
		foreach ($settings as $key => $value) if (dolibarr_set_const($db, $key, $value, 'chaine', 0, '', $conf->entity) <= 0) $saved = false;
		if ($saved) setEventMessages('Configuración guardada.', null, 'mesgs');
		else setEventMessages($db->lasterror(), null, 'errors');
	}
}
$settings['RESERVAS_DAY_CHECKIN_TIME'] = getDolGlobalString('RESERVAS_DAY_CHECKIN_TIME', '09:00');
$settings['RESERVAS_DAY_CHECKOUT_TIME'] = getDolGlobalString('RESERVAS_DAY_CHECKOUT_TIME', '18:00');
$settings['RESERVAS_CHECKIN_TIME'] = getDolGlobalString('RESERVAS_CHECKIN_TIME', '14:00');
$settings['RESERVAS_CHECKOUT_TIME'] = getDolGlobalString('RESERVAS_CHECKOUT_TIME', '11:00');
$settings['RESERVAS_DISCOUNT_MIN_NIGHTS'] = getDolGlobalInt('RESERVAS_DISCOUNT_MIN_NIGHTS', 3);
$settings['RESERVAS_DISCOUNT_PERCENT'] = getDolGlobalString('RESERVAS_DISCOUNT_PERCENT', '0');

$title = $langs->trans('ReservationHours');
llxHeader('', $title);
$head = reservasAdminPrepareHead();
print dol_get_fiche_head($head, 'schedule', $title, 0, 'reservas@reservas');
print '<p>Configura los horarios y beneficios disponibles para cada modalidad.</p><form method="POST"><input type="hidden" name="token" value="'.newToken().'">';
print '<table class="noborder centpercent"><tr class="liste_titre"><th colspan="2">Pase del día</th></tr><tr class="oddeven"><td>Check in</td><td><input type="time" name="day_check_in_time" required value="'.dol_escape_htmltag($settings['RESERVAS_DAY_CHECKIN_TIME']).'"></td></tr><tr class="oddeven"><td>Check out</td><td><input type="time" name="day_check_out_time" required value="'.dol_escape_htmltag($settings['RESERVAS_DAY_CHECKOUT_TIME']).'"></td></tr>';
print '<tr class="liste_titre"><th colspan="2">Pase normal (una noche o más)</th></tr><tr class="oddeven"><td>Check in</td><td><input type="time" name="check_in_time" required value="'.dol_escape_htmltag($settings['RESERVAS_CHECKIN_TIME']).'"></td></tr><tr class="oddeven"><td>Check out</td><td><input type="time" name="check_out_time" required value="'.dol_escape_htmltag($settings['RESERVAS_CHECKOUT_TIME']).'"></td></tr>';
print '<tr class="liste_titre"><th colspan="2">Descuento para pase normal</th></tr><tr class="oddeven"><td>Aplicar a partir de</td><td><input type="number" name="discount_min_nights" min="1" step="1" required value="'.(int)$settings['RESERVAS_DISCOUNT_MIN_NIGHTS'].'"> noches</td></tr><tr class="oddeven"><td>Descuento</td><td><input type="number" name="discount_percent" min="0" max="100" step="0.01" required value="'.dol_escape_htmltag($settings['RESERVAS_DISCOUNT_PERCENT']).'"> %</td></tr></table><div class="center"><input class="button" type="submit" value="'.dol_escape_htmltag($langs->trans('Save')).'"></div></form>';
print dol_get_fiche_end();
llxFooter();
$db->close();
