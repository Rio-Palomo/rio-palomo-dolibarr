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
	'RESERVAS_RANCH_DISCOUNT_PERCENT' => 'ranch_discount_percent',
	'RESERVAS_CABIN_DISCOUNT_PERCENT' => 'cabin_discount_percent',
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
	$ranchPercent = filter_var($settings['RESERVAS_RANCH_DISCOUNT_PERCENT'], FILTER_VALIDATE_FLOAT);
	$cabinPercent = filter_var($settings['RESERVAS_CABIN_DISCOUNT_PERCENT'], FILTER_VALIDATE_FLOAT);
	$ranchDays = GETPOST('ranch_discount_days', 'array');
	$cabinDays = GETPOST('cabin_discount_days', 'array');
	$ranchDays = array_values(array_intersect(array('1','2','3','4','5'), array_map('strval', is_array($ranchDays) ? $ranchDays : array())));
	$cabinDays = array_values(array_intersect(array('1','2','3','4','5','6','7'), array_map('strval', is_array($cabinDays) ? $cabinDays : array())));
	if ($minNights === false || $minNights < 1 || $discountPercent === false || $discountPercent < 0 || $discountPercent > 100 || $ranchPercent === false || $ranchPercent < 0 || $ranchPercent > 100 || $cabinPercent === false || $cabinPercent < 0 || $cabinPercent > 100) $valid = false;
	if (!$valid) {
		setEventMessages('Revisa los horarios y el descuento. El mínimo de noches debe ser mayor que cero y el descuento debe estar entre 0 y 100%.', null, 'errors');
	} else {
		$settings['RESERVAS_DISCOUNT_MIN_NIGHTS'] = (string) $minNights;
		$settings['RESERVAS_DISCOUNT_PERCENT'] = (string) $discountPercent;
		$settings['RESERVAS_RANCH_DISCOUNT_DAYS'] = implode(',', $ranchDays);
		$settings['RESERVAS_RANCH_DISCOUNT_PERCENT'] = (string) $ranchPercent;
		$settings['RESERVAS_CABIN_DISCOUNT_DAYS'] = implode(',', $cabinDays);
		$settings['RESERVAS_CABIN_DISCOUNT_PERCENT'] = (string) $cabinPercent;
		// Keep the posted selections visible after saving, including when all boxes are unchecked.
		$postedRanchDays = $settings['RESERVAS_RANCH_DISCOUNT_DAYS'];
		$postedCabinDays = $settings['RESERVAS_CABIN_DISCOUNT_DAYS'];
		$saved = true;
		foreach ($settings as $key => $value) {
			if (dolibarr_set_const($db, $key, (string) $value, 'chaine', 0, '', $conf->entity) <= 0) $saved = false;
		}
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
$settings['RESERVAS_RANCH_DISCOUNT_DAYS'] = $_SERVER['REQUEST_METHOD'] === 'POST' && isset($postedRanchDays) ? $postedRanchDays : getDolGlobalString('RESERVAS_RANCH_DISCOUNT_DAYS', getDolGlobalString('RESERVAS_WEEKDAY_DISCOUNT_DAYS', ''));
$settings['RESERVAS_RANCH_DISCOUNT_PERCENT'] = GETPOST('ranch_discount_percent', 'alphanohtml') !== '' ? GETPOST('ranch_discount_percent', 'alphanohtml') : getDolGlobalString('RESERVAS_RANCH_DISCOUNT_PERCENT', getDolGlobalString('RESERVAS_WEEKDAY_DISCOUNT_PERCENT', '0'));
$settings['RESERVAS_CABIN_DISCOUNT_DAYS'] = $_SERVER['REQUEST_METHOD'] === 'POST' && isset($postedCabinDays) ? $postedCabinDays : getDolGlobalString('RESERVAS_CABIN_DISCOUNT_DAYS', '');
$settings['RESERVAS_CABIN_DISCOUNT_PERCENT'] = GETPOST('cabin_discount_percent', 'alphanohtml') !== '' ? GETPOST('cabin_discount_percent', 'alphanohtml') : getDolGlobalString('RESERVAS_CABIN_DISCOUNT_PERCENT', '0');

$title = $langs->trans('ReservationHours');
llxHeader('', $title);
$head = reservasAdminPrepareHead();
print dol_get_fiche_head($head, 'schedule', $title, 0, 'reservas@reservas');
print '<p>Configura los horarios y beneficios disponibles para cada modalidad.</p><form method="POST"><input type="hidden" name="token" value="'.newToken().'">';
print '<table class="noborder centpercent"><tr class="liste_titre"><th colspan="2">Pase del día</th></tr><tr class="oddeven"><td>Check in</td><td><input type="time" name="day_check_in_time" required value="'.dol_escape_htmltag($settings['RESERVAS_DAY_CHECKIN_TIME']).'"></td></tr><tr class="oddeven"><td>Check out</td><td><input type="time" name="day_check_out_time" required value="'.dol_escape_htmltag($settings['RESERVAS_DAY_CHECKOUT_TIME']).'"></td></tr>';
print '<tr class="liste_titre"><th colspan="2">Pase normal (una noche o más)</th></tr><tr class="oddeven"><td>Check in</td><td><input type="time" name="check_in_time" required value="'.dol_escape_htmltag($settings['RESERVAS_CHECKIN_TIME']).'"></td></tr><tr class="oddeven"><td>Check out</td><td><input type="time" name="check_out_time" required value="'.dol_escape_htmltag($settings['RESERVAS_CHECKOUT_TIME']).'"></td></tr>';
print '<tr class="liste_titre"><th colspan="2">Descuento para pase normal</th></tr><tr class="oddeven"><td>Aplicar a partir de</td><td><input type="number" name="discount_min_nights" min="1" step="1" required value="'.(int)$settings['RESERVAS_DISCOUNT_MIN_NIGHTS'].'"> noches</td></tr><tr class="oddeven"><td>Descuento</td><td><input type="number" name="discount_percent" min="0" max="100" step="0.01" required value="'.dol_escape_htmltag($settings['RESERVAS_DISCOUNT_PERCENT']).'"> %</td></tr>';
print '</table><div class="divhalf nomargintop"><table class="noborder centpercent"><tr class="liste_titre"><th colspan="2">Descuento para ranchos</th></tr><tr class="oddeven"><td>Días de entrada aplicables</td><td>';
$ranchSelectedDays = array_map('intval', explode(',', $settings['RESERVAS_RANCH_DISCOUNT_DAYS']));
foreach (array('1'=>'Lunes','2'=>'Martes','3'=>'Miércoles','4'=>'Jueves','5'=>'Viernes') as $day => $label) print '<label style="margin-right:12px"><input type="checkbox" name="ranch_discount_days[]" value="'.$day.'"'.(in_array($day, $ranchSelectedDays, true) ? ' checked' : '').'> '.$label.'</label>';
print '</td></tr><tr class="oddeven"><td>Descuento</td><td><input type="number" name="ranch_discount_percent" min="0" max="100" step="0.01" required value="'.dol_escape_htmltag($settings['RESERVAS_RANCH_DISCOUNT_PERCENT']).'"> %</td></tr></table></div><div class="divhalf nomargintop"><table class="noborder centpercent"><tr class="liste_titre"><th colspan="2">Descuento para cabinas</th></tr><tr class="oddeven"><td>Días de entrada aplicables</td><td>';
$cabinSelectedDays = array_map('intval', explode(',', $settings['RESERVAS_CABIN_DISCOUNT_DAYS']));
foreach (array('1'=>'Lunes','2'=>'Martes','3'=>'Miércoles','4'=>'Jueves','5'=>'Viernes','6'=>'Sábado','7'=>'Domingo') as $day => $label) print '<label style="margin-right:12px"><input type="checkbox" name="cabin_discount_days[]" value="'.$day.'"'.(in_array($day, $cabinSelectedDays, true) ? ' checked' : '').'> '.$label.'</label>';
print '</td></tr><tr class="oddeven"><td>Descuento</td><td><input type="number" name="cabin_discount_percent" min="0" max="100" step="0.01" required value="'.dol_escape_htmltag($settings['RESERVAS_CABIN_DISCOUNT_PERCENT']).'"> %</td></tr></table></div><div class="center"><input class="button" type="submit" value="'.dol_escape_htmltag($langs->trans('Save')).'"></div></form>';
print dol_get_fiche_end();
llxFooter();
$db->close();
