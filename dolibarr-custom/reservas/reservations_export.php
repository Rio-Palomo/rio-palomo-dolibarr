<?php
require_once __DIR__.'/../../main.inc.php';

if (!isModEnabled('reservas')) accessforbidden();
if (!$user->hasRight('reservas', 'booking', 'read')) accessforbidden();

/** Escape a value for an XML text node. */
function reservasExportXmlText($value)
{
	$value = (string) ($value === null ? '' : $value);
	$value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value);
	return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

/** Convert a one-based column number to an Excel column name. */
function reservasExportColumnName($number)
{
	$name = '';
	while ($number > 0) {
		$remainder = ($number - 1) % 26;
		$name = chr(65 + $remainder).$name;
		$number = (int) (($number - 1) / 26);
	}
	return $name;
}

/** Return grouping keys based on a reservation's arrival date. */
function reservasExportPeriodKeys($dateValue)
{
	$date = new DateTime((string) $dateValue);
	return array($date->format('Y-m'), $date->format('o-\\WW'));
}

/** Build a worksheet with inline strings and numeric cells. */
function reservasExportWorksheetXml(array $rows)
{
	$xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
	$xml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
	foreach ($rows as $rowIndex => $row) {
		$rowNumber = $rowIndex + 1;
		$xml .= '<row r="'.$rowNumber.'">';
		foreach ($row as $columnIndex => $value) {
			$cell = reservasExportColumnName($columnIndex + 1).$rowNumber;
			if (is_int($value) || is_float($value) || (is_string($value) && $value !== '' && is_numeric($value))) {
				$number = str_replace(',', '.', (string) $value);
				$xml .= '<c r="'.$cell.'"><v>'.reservasExportXmlText($number).'</v></c>';
			} else {
				$xml .= '<c r="'.$cell.'" t="inlineStr"><is><t xml:space="preserve">'.reservasExportXmlText($value).'</t></is></c>';
			}
		}
		$xml .= '</row>';
	}
	$lastRow = max(1, count($rows));
	$lastColumn = reservasExportColumnName(count($rows) ? count($rows[0]) : 1);
	$xml .= '</sheetData><autoFilter ref="A1:'.$lastColumn.$lastRow.'"/></worksheet>';
	return $xml;
}

$entity = (int) $conf->entity;
$prefix = $db->prefix();
$period = GETPOST('period', 'aZ09') ?: 'all';
$bookingDateFilter = '';
$legacyDateFilter = '';
$filenamePeriod = 'todo';
if ($period === 'range') {
	$dateFromInput = GETPOST('date_from', 'alphanohtml');
	$dateToInput = GETPOST('date_to', 'alphanohtml');
	$dateFrom = DateTime::createFromFormat('!Y-m-d', $dateFromInput);
	$dateTo = DateTime::createFromFormat('!Y-m-d', $dateToInput);
	if (!$dateFrom || !$dateTo || $dateFrom->format('Y-m-d') !== $dateFromInput || $dateTo->format('Y-m-d') !== $dateToInput || $dateFrom > $dateTo) {
		http_response_code(400);
		exit('Selecciona un rango de fechas válido.');
	}
	$dateToExclusive = clone $dateTo;
	$dateToExclusive->modify('+1 day');
	$startSql = $db->escape($dateFrom->format('Y-m-d 00:00:00'));
	$endSql = $db->escape($dateToExclusive->format('Y-m-d 00:00:00'));
	$bookingDateFilter = " AND b.check_in>='".$startSql."' AND b.check_in<'".$endSql."'";
	$legacyDateFilter = " AND r.check_in>='".$startSql."' AND r.check_in<'".$endSql."'";
	$filenamePeriod = $dateFromInput.'_al_'.$dateToInput;
} elseif ($period !== 'all') {
	http_response_code(400);
	exit('El periodo de exportación no es válido.');
}
$statusLabels = array(
	'pending' => 'Pendiente',
	'confirmed' => 'Confirmada',
	'in_progress' => 'En curso',
	'completed' => 'Finalizada',
	'cancelled' => 'Cancelada',
	'no_show' => 'No se presentó',
);

$reservationRows = array(array('ID', 'Origen', 'Cliente', 'Tipo de espacio', 'Espacio', 'Tipo', 'Entrada', 'Salida', 'Mes de entrada (AAAA-MM)', 'Semana ISO de entrada (AAAA-W##)', 'Modalidad', 'Estado', 'Total', 'Descuento', 'Desayuno incluido', 'Importe de desayuno'));
$sql = "SELECT b.rowid AS id,s.nom AS customer,b.resource_type,CASE WHEN b.resource_type='cabina' THEN CONCAT('Cabina ',c.number,IF(c.name<>'',CONCAT(' - ',c.name),'')) WHEN b.resource_type='rancho' THEN CONCAT('Rancho ',r.number) ELSE CONCAT('Salón ',l.rowid) END AS resource_name,CASE WHEN b.resource_type='cabina' THEN ct.type WHEN b.resource_type='rancho' THEN rt.type ELSE 'Salón' END AS resource_type_label,b.check_in,b.check_out,b.day_pass,b.status,b.amount,b.discount_amount,b.includes_breakfast,b.breakfast_amount,'Reservas' AS source FROM ".$prefix."reservas_booking b INNER JOIN ".$prefix."societe s ON s.rowid=b.fk_soc LEFT JOIN ".$prefix."cabinas_cabin c ON b.resource_type='cabina' AND c.rowid=b.fk_space AND c.entity=b.entity LEFT JOIN ".$prefix."cabinas_type ct ON ct.rowid=c.fk_type AND ct.entity=c.entity LEFT JOIN ".$prefix."reservas_ranch r ON b.resource_type='rancho' AND r.rowid=b.fk_space AND r.entity=b.entity LEFT JOIN ".$prefix."reservas_ranch_type rt ON rt.rowid=r.fk_ranch_type AND rt.entity=r.entity LEFT JOIN ".$prefix."reservas_lounge l ON b.resource_type='salon' AND l.rowid=b.fk_space AND l.entity=b.entity WHERE b.entity=".$entity.$bookingDateFilter." ORDER BY b.check_in DESC,b.rowid DESC";
$result = $db->query($sql);
if (!$result) {
	dol_syslog(__FILE__.': failed to export reservations: '.$db->lasterror(), LOG_ERR);
	http_response_code(500);
	exit('No se pudieron leer las reservas.');
}
while ($row = $db->fetch_object($result)) {
	$periodKeys = reservasExportPeriodKeys($row->check_in);
	$reservationRows[] = array(
		(int) $row->id,
		$row->source,
		$row->customer,
		$row->resource_type === 'cabina' ? 'Cabina' : ($row->resource_type === 'rancho' ? 'Rancho' : 'Salón'),
		$row->resource_name,
		$row->resource_type_label,
		$row->check_in,
		$row->check_out,
		$periodKeys[0],
		$periodKeys[1],
		$row->resource_type === 'rancho' || (int) $row->day_pass ? 'Pase del día' : 'Pase normal',
		isset($statusLabels[$row->status]) ? $statusLabels[$row->status] : $row->status,
		(float) $row->amount,
		(float) $row->discount_amount,
		(int) $row->includes_breakfast ? 'Sí' : 'No',
		(float) $row->breakfast_amount,
	);
}

// Include older cabin rentals that have not yet been linked to a unified reservation.
$sql = "SELECT r.rowid AS id,s.nom AS customer,c.number,c.name,t.type,r.check_in,r.check_out,r.status,r.total_amount,r.cabin_amount,r.includes_breakfast,r.breakfast_amount FROM ".$prefix."cabinas_rental r INNER JOIN ".$prefix."societe s ON s.rowid=r.fk_soc INNER JOIN ".$prefix."cabinas_cabin c ON c.rowid=r.fk_cabin AND c.entity=r.entity LEFT JOIN ".$prefix."cabinas_type t ON t.rowid=c.fk_type AND t.entity=c.entity LEFT JOIN ".$prefix."reservas_booking b ON b.legacy_id=r.rowid AND b.entity=r.entity WHERE r.entity=".$entity." AND b.rowid IS NULL".$legacyDateFilter." ORDER BY r.check_in DESC,r.rowid DESC";
$result = $db->query($sql);
if (!$result) {
	dol_syslog(__FILE__.': failed to export legacy cabin reservations: '.$db->lasterror(), LOG_ERR);
	http_response_code(500);
	exit('No se pudieron leer las rentas antiguas de cabinas.');
}
while ($row = $db->fetch_object($result)) {
	$periodKeys = reservasExportPeriodKeys($row->check_in);
	$reservationRows[] = array(
		(int) $row->id,
		'Renta antigua de cabina',
		$row->customer,
		'Cabina',
		'Cabina '.$row->number.($row->name !== '' ? ' - '.$row->name : ''),
		$row->type,
		$row->check_in,
		$row->check_out,
		$periodKeys[0],
		$periodKeys[1],
		'Pase normal',
		isset($statusLabels[$row->status]) ? $statusLabels[$row->status] : $row->status,
		(float) $row->total_amount,
		0,
		(int) $row->includes_breakfast ? 'Sí' : 'No',
		(float) $row->breakfast_amount,
	);
}

$cabinRows = array(array('ID', 'Número', 'Nombre', 'Tipo', 'Capacidad', 'Precio por noche', 'Desayuno incluido', 'Precio del desayuno'));
$sql = "SELECT c.rowid,c.number,c.name,t.type,t.capacity,t.price_per_night,t.includes_breakfast,t.breakfast_price FROM ".$prefix."cabinas_cabin c INNER JOIN ".$prefix."cabinas_type t ON t.rowid=c.fk_type AND t.entity=c.entity WHERE c.entity=".$entity." AND c.active=1 AND t.active=1 ORDER BY c.number";
$result = $db->query($sql);
if (!$result) {
	dol_syslog(__FILE__.': failed to export cabins: '.$db->lasterror(), LOG_ERR);
	http_response_code(500);
	exit('No se pudieron leer las cabinas.');
}
while ($row = $db->fetch_object($result)) {
	$cabinRows[] = array((int) $row->rowid, (int) $row->number, $row->name, $row->type, (int) $row->capacity, (float) $row->price_per_night, (int) $row->includes_breakfast ? 'Sí' : 'No', (float) $row->breakfast_price);
}

$ranchRows = array(array('ID', 'Número', 'Tipo', 'Capacidad', 'Precio', 'Parrilla incluida'));
$sql = "SELECT r.rowid,r.number,r.includes_grill,t.type,t.capacity,t.price FROM ".$prefix."reservas_ranch r INNER JOIN ".$prefix."reservas_ranch_type t ON t.rowid=r.fk_ranch_type AND t.entity=r.entity WHERE r.entity=".$entity." AND r.active=1 AND t.active=1 ORDER BY r.number";
$result = $db->query($sql);
if (!$result) {
	dol_syslog(__FILE__.': failed to export ranches: '.$db->lasterror(), LOG_ERR);
	http_response_code(500);
	exit('No se pudieron leer los ranchos.');
}
while ($row = $db->fetch_object($result)) {
	$ranchRows[] = array((int) $row->rowid, (int) $row->number, $row->type, (int) $row->capacity, (float) $row->price, (int) $row->includes_grill ? 'Sí' : 'No');
}

if (!class_exists('ZipArchive')) {
	http_response_code(500);
	exit('El servidor PHP necesita tener habilitada la extensión Zip para crear archivos Excel.');
}

$sheets = array('Reservas' => $reservationRows, 'Cabinas' => $cabinRows, 'Ranchos' => $ranchRows);
$contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
$contentTypes .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>';
foreach (array_keys($sheets) as $index => $sheetName) $contentTypes .= '<Override PartName="/xl/worksheets/sheet'.($index + 1).'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
$contentTypes .= '</Types>';

$workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
$workbook .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
$workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
$workbookRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
foreach (array_keys($sheets) as $index => $sheetName) {
	$sheetNumber = $index + 1;
	$workbook .= '<sheet name="'.reservasExportXmlText($sheetName).'" sheetId="'.$sheetNumber.'" r:id="rId'.$sheetNumber.'"/>';
	$workbookRels .= '<Relationship Id="rId'.$sheetNumber.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$sheetNumber.'.xml"/>';
}
$workbook .= '</sheets></workbook>';
$workbookRels .= '</Relationships>';
$rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
$rootRels .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';

$temporaryFile = tempnam(sys_get_temp_dir(), 'reservas_excel_');
$zip = new ZipArchive();
if ($temporaryFile === false || $zip->open($temporaryFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
	if ($temporaryFile) @unlink($temporaryFile);
	http_response_code(500);
	exit('No se pudo generar el archivo Excel.');
}
$zip->addFromString('[Content_Types].xml', $contentTypes);
$zip->addFromString('_rels/.rels', $rootRels);
$zip->addFromString('xl/workbook.xml', $workbook);
$zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
foreach (array_values($sheets) as $index => $rows) $zip->addFromString('xl/worksheets/sheet'.($index + 1).'.xml', reservasExportWorksheetXml($rows));
$zip->close();

$filename = 'reservas_espacios_'.$filenamePeriod.'_'.date('Ymd_His').'.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="'.$filename.'"');
header('Content-Length: '.filesize($temporaryFile));
header('Cache-Control: private, max-age=0, must-revalidate');
readfile($temporaryFile);
@unlink($temporaryFile);
exit;
