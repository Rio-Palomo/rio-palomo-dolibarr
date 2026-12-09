<?php
if ($isForm) {
	print '<form method="POST" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="'.($action === 'create' ? 'add' : 'update').'">';
	if ($id) print '<input type="hidden" name="id" value="'.(int) $id.'">';
	print '<table class="border centpercent reservation-admin-form"><tr><td>'.$langs->trans('RanchType').'</td><td><input required maxlength="80" name="type" value="'.dol_escape_htmltag($row['type']).'"></td></tr>';
	print '<tr><td>'.$langs->trans('Capacity').'</td><td><input required type="number" min="1" step="1" name="capacity" value="'.(int) $row['capacity'].'"></td></tr>';
	print '<tr><td>'.$langs->trans('SpacePrice').' (CRC)</td><td><input required type="number" min="0" step="0.01" name="price" value="'.dol_escape_htmltag((string) $row['price']).'"></td></tr></table><div class="center"><input class="button" type="submit" value="'.$langs->trans('Save').'"> <a class="button" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">'.$langs->trans('Cancel').'</a></div></form>';
} else {
	if ($user->hasRight('reservas', 'booking', 'write')) print '<div class="tabsAction"><a class="butAction" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=create">'.$langs->trans('NewRanchType').'</a> <a class="butAction" href="'.DOL_URL_ROOT.'/custom/reservas/spaces_list.php">'.$langs->trans('BackToSpaces').'</a></div>';
	print '<div class="reservation-admin-list-shell" role="region" aria-label="Lista de tipos de rancho" tabindex="0"><table class="noborder centpercent"><tr class="liste_titre"><th>'.$langs->trans('RanchType').'</th><th>'.$langs->trans('Capacity').'</th><th class="right">'.$langs->trans('SpacePrice').'</th><th></th></tr>';
	foreach ($types as $ranchType) {
		print '<tr class="oddeven"><td>'.dol_escape_htmltag($ranchType->type).'</td><td>'.(int) $ranchType->capacity.'</td><td class="right">'.reservasPrice($ranchType->price).'</td><td class="right">';
		if ($user->hasRight('reservas', 'booking', 'write')) print '<a href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=edit&id='.(int) $ranchType->rowid.'">'.$langs->trans('Edit').'</a> ';
		if ($user->hasRight('reservas', 'booking', 'delete')) print '<form class="inline-block" method="POST"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="'.(int) $ranchType->rowid.'"><button class="button" onclick="return confirm(\''.dol_escape_js($langs->trans('ConfirmDeleteRanchType')).'\')">'.$langs->trans('Delete').'</button></form>';
		print '</td></tr>';
	}
	print '</table></div>';
}
