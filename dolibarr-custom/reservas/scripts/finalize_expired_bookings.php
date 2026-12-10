<?php
/**
 * Hostinger cron entry point for finalizing expired reservations.
 * Run from CLI only. This script is located in htdocs/custom/reservas/scripts.
 */
if (PHP_SAPI !== 'cli') {
	exit(1);
}

$reservasDir = dirname(__DIR__);
$dolibarrRoot = dirname(__DIR__, 3);
require_once $dolibarrRoot.'/master.inc.php';
require_once $reservasDir.'/class/ReservasCron.class.php';

$cron = new ReservasCron($db);
$result = $cron->finalizeExpiredBookings();

if ($result < 0) {
	fwrite(STDERR, "No se pudieron finalizar las reservas vencidas.\n");
	exit(1);
}

fwrite(STDOUT, "Actualización de reservas finalizada.\n");
