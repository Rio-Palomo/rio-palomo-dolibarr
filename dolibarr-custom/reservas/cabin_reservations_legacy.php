<?php
require_once __DIR__.'/../../main.inc.php';
if (!isModEnabled('reservas')) accessforbidden();
if (!$user->hasRight('reservas', 'booking', 'read')) accessforbidden();
$id = GETPOSTINT('id');
$res = $db->query("SELECT rowid FROM ".$db->prefix()."reservas_booking WHERE legacy_id=".(int)$id." AND entity=".(int)$conf->entity);
$row = $res ? $db->fetch_object($res) : false;
if ($row) header('Location: '.DOL_URL_ROOT.'/custom/reservas/reservations_list.php?action=edit&id='.(int)$row->rowid);
else header('Location: '.DOL_URL_ROOT.'/custom/reservas/reservations_list.php');
exit;
