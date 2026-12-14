<?php
if ($isForm) {
	$formAction = $action === 'create' ? 'add' : 'update';
	print '<form method="POST" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="'.$formAction.'"><input type="hidden" name="category" value="'.dol_escape_htmltag($category).'">';
	if ($id) print '<input type="hidden" name="id" value="'.(int) $id.'">';
	print '<table class="border centpercent reservation-admin-form">';
	if ($category === 'rancho') {
		print '<tr><td>'.$langs->trans('RanchType').'</td><td><select name="fk_ranch_type" required><option value="">—</option>';
		foreach ($ranchTypes as $ranchType) {
			print '<option value="'.(int) $ranchType->rowid.'"'.((int) $space['fk_ranch_type'] === (int) $ranchType->rowid ? ' selected' : '').'>'.dol_escape_htmltag($ranchType->type).' — '.(int) $ranchType->capacity.' '.$langs->trans('Capacity').' — '.reservasPrice($ranchType->price).'</option>';
		}
		print '</select> <a href="'.DOL_URL_ROOT.'/custom/reservas/ranch_types_list.php">'.$langs->trans('ManageRanchTypes').'</a></td></tr>';
	}
	if ($category === 'salon') print '<tr><td>'.$langs->trans('Capacity').'</td><td><input type="number" min="1" name="capacity" required value="'.(int) $space['capacity'].'"></td></tr>';
	if ($category === 'rancho') print '<tr><td>Numero</td><td><input type="number" min="1" name="number" required value="'.(int) $space['number'].'"></td></tr><tr><td>Incluye parrilla</td><td><input type="checkbox" name="includes_grill" value="1"'.(!empty($space['includes_grill']) ? ' checked' : '').'></td></tr>';
	print '</table><div class="center"><input class="button" type="submit" value="'.$langs->trans('Save').'"> <a class="button" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">'.$langs->trans('Cancel').'</a></div></form>';
} else {
	if ($user->hasRight('reservas', 'booking', 'write')) {
		print '<div class="tabsAction">';
		if ($lounge) print '<a class="butAction" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=edit&id='.(int) $lounge->rowid.'&category=salon">Editar salón</a> ';
		print '<a class="butAction" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=create&category=rancho">Nuevo rancho</a> <a class="butAction" href="'.DOL_URL_ROOT.'/custom/reservas/ranch_types_list.php">'.$langs->trans('ManageRanchTypes').'</a></div>';
	}
	print '<link rel="stylesheet" href="'.dol_buildpath('/reservas/css/reservation-estimate.css', 1).'?v=20261119-redesign-16">';
	$ascendingUrl = $_SERVER['PHP_SELF'].'?sort_by='.urlencode($sortBy).'&sort_direction=ASC';
	$descendingUrl = $_SERVER['PHP_SELF'].'?sort_by='.urlencode($sortBy).'&sort_direction=DESC';
	print '<form method="GET" class="reservation-sortbar" id="space-sort"><label class="reservation-sortbar__label" for="space-sort-select">Ordenar por</label><select class="flat reservation-sortbar__select" id="space-sort-select" name="sort_by" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()"><option value="type"'.($sortBy === 'type' ? ' selected' : '').'>Tipo</option><option value="price"'.($sortBy === 'price' ? ' selected' : '').'>'.$langs->trans('SpacePrice').'</option><option value="number"'.($sortBy === 'number' ? ' selected' : '').'>Numero</option></select><input type="hidden" name="sort_direction" value="'.$sortDirection.'"><span class="reservation-sortbar__arrows"><a class="reservation-sortbar__direction'.($sortDirection === 'ASC' ? ' is-active' : '').'" href="'.dol_escape_htmltag($ascendingUrl).'" title="Ascendente" aria-label="Orden ascendente">↑</a><a class="reservation-sortbar__direction'.($sortDirection === 'DESC' ? ' is-active' : '').'" href="'.dol_escape_htmltag($descendingUrl).'" title="Descendente" aria-label="Orden descendente">↓</a></span><a class="reservation-sortbar__reset" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">Limpiar orden</a></form>';
	print '<div class="reservation-admin-list-shell" role="region" aria-label="Lista de ranchos y salón" tabindex="0"><table class="noborder centpercent"><tr class="liste_titre"><th>Tipo</th><th>Numero</th><th>'.$langs->trans('Capacity').'</th><th class="right">'.$langs->trans('SpacePrice').'</th><th>Incluye parrilla</th><th></th></tr>';
	foreach ($ranches as $ranch) {
		$typeLabel = $langs->trans($ranch->type);
		$typeLabel = ucfirst($typeLabel === $ranch->type ? $ranch->type : $typeLabel);
		print '<tr class="oddeven"><td>'.dol_escape_htmltag($typeLabel).'</td><td>'.(int) $ranch->number.'</td><td>'.(int) $ranch->capacity.'</td><td class="right">'.reservasPrice($ranch->price).'</td><td>'.yn($ranch->includes_grill).'</td><td class="right">';
		if ($user->hasRight('reservas', 'booking', 'write')) print '<a href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=edit&category=rancho&id='.(int) $ranch->rowid.'">'.$langs->trans('Edit').'</a> ';
		if ($user->hasRight('reservas', 'booking', 'delete')) {
			$ranchAction = 'deactivate_ranch';
			$ranchActionLabel = 'Eliminar';
			print '<form class="inline-block reservation-ranch-toggle" method="POST"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="'.$ranchAction.'"><input type="hidden" name="category" value="rancho"><input type="hidden" name="id" value="'.(int) $ranch->rowid.'"><button class="button" type="submit">'.$ranchActionLabel.'</button></form>';
		}
		print '</td></tr>';
	}
	if ($lounge) {
		print '<tr class="oddeven"><td>'.$langs->trans('Lounge').'</td><td>'.(int) $lounge->capacity.'</td><td>—</td><td>—</td><td>—</td><td class="right">';
		if ($user->hasRight('reservas', 'booking', 'write')) print '<a href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=edit&category=salon&id='.(int) $lounge->rowid.'">'.$langs->trans('Edit').'</a> ';
		if ($user->hasRight('reservas', 'booking', 'delete')) {
			$deleteSpaceId = $lounge->rowid;
			$deleteSpaceCategory = 'salon';
			require __DIR__.'/space_delete_form.tpl.php';
		}
		print '</td></tr>';
	}
	print '</table></div>';
}
