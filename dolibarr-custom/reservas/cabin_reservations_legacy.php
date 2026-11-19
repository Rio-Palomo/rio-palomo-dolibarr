<?php
require_once __DIR__.'/../../main.inc.php';
require_once __DIR__.'/class/BookingRepository.php';
if (!isModEnabled('reservas')) accessforbidden();
if (!$user->hasRight('reservas', 'booking', 'read')) accessforbidden();
$id = GETPOSTINT('id');
$repository = new ReservasBookingRepository($db, $conf->entity);
$row = $repository->findByLegacyId($id);
if ($row) header('Location: '.DOL_URL_ROOT.'/custom/reservas/reservations_list.php?action=edit&id='.(int)$row->rowid);
else header('Location: '.DOL_URL_ROOT.'/custom/reservas/reservations_list.php');
exit;
