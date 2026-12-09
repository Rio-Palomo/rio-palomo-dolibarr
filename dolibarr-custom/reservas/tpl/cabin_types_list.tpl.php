<?php
if ($isForm) {
	print '<form method="POST" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'"><input type="hidden" name="token" value="'.$token.'">';
	print '<input type="hidden" name="action" value="'.($action === 'create' ? 'add' : 'update').'">';
	if ($id) print '<input type="hidden" name="id" value="'.(int) $id.'">';
	print '<table class="border centpercent reservation-admin-form"><tr><td>'.$langs->trans('CabinType').'</td><td><input required maxlength="90" name="type" value="'.dol_escape_htmltag($row['type']).'"></td></tr>';
	print '<tr><td>'.$langs->trans('PricePerNight').' (CRC)</td><td><input required type="number" min="0" step="0.01" name="price_per_night" value="'.dol_escape_htmltag($row['price_per_night']).'"></td></tr>';
	print '<tr><td>'.$langs->trans('Capacity').'</td><td><input required type="number" min="1" name="capacity" value="'.(int) $row['capacity'].'"></td></tr>';
	print '<tr><td>'.$langs->trans('IncludesBreakfast').'</td><td><input type="checkbox" name="includes_breakfast" value="1"'.($row['includes_breakfast'] ? ' checked' : '').'></td></tr>';
	print '<tr><td>'.$langs->trans('BreakfastPrice').' (CRC)</td><td><input required type="number" min="0" step="0.01" name="breakfast_price" value="'.dol_escape_htmltag($row['breakfast_price']).'"></td></tr>';
	print '<tr><td>'.$langs->trans('TotalCabinNightlyPrice').' (CRC)</td><td><input type="text" id="cabin-nightly-total" readonly value=""></td></tr></table><div class="center"><input class="button" type="submit" value="'.$langs->trans('Save').'"> <a class="button" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">'.$langs->trans('Cancel').'</a></div></form>';
	print '<script defer src="'.dol_buildpath('/reservas/js/cabin-type-page.js', 1).'"></script>';
} else {
	if ($user->hasRight('reservas', 'booking', 'write')) print '<div class="tabsAction cabin-type-page-actions"><a class="butAction" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=create">'.$langs->trans('NewCabinType').'</a> <a class="butAction" href="'.DOL_URL_ROOT.'/custom/reservas/cabins_list.php">'.$langs->trans('BackToCabins').'</a></div>';
	print '<div class="reservation-admin-list-shell" role="region" aria-label="Lista de tipos de cabina" tabindex="0"><table class="noborder centpercent"><tr class="liste_titre"><th>'.$langs->trans('CabinType').'</th><th>'.$langs->trans('PricePerNight').'</th><th>'.$langs->trans('Capacity').'</th><th>'.$langs->trans('IncludesBreakfast').'</th><th>'.$langs->trans('BreakfastPrice').'</th><th>'.$langs->trans('TotalCabinNightlyPrice').'</th><th></th></tr>';
	foreach ($types as $cabinType) {
		print '<tr class="oddeven"><td>'.dol_escape_htmltag($cabinType->type).'</td><td class="right">'.reservasPrice($cabinType->price_per_night).'</td><td>'.(int) $cabinType->capacity.'</td><td>'.yn($cabinType->includes_breakfast).'</td><td class="right">'.reservasPrice($cabinType->breakfast_price).'</td><td class="right">'.reservasPrice((float) $cabinType->price_per_night + (float) $cabinType->breakfast_price).'</td><td class="right"><div class="cabin-type-row-actions">';
		if ($user->hasRight('reservas', 'booking', 'write')) print '<a href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=edit&id='.(int) $cabinType->rowid.'">'.$langs->trans('Edit').'</a> ';
		if ($user->hasRight('reservas', 'booking', 'delete')) print '<form class="inline-block" method="POST"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="'.(int) $cabinType->rowid.'"><button class="button" onclick="return confirm(\''.dol_escape_js($langs->trans('ConfirmDeleteCabinType')).'\')">'.$langs->trans('Delete').'</button></form>';
		print '</div></td></tr>';
	}
	print '</table></div>';
}
