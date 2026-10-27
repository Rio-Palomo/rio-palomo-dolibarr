<?php
require_once __DIR__.'/../../main.inc.php';
require_once __DIR__.'/lib/reservas.lib.php';
$langs->loadLangs(array('reservas@reservas'));
if (!isModEnabled('reservas')) accessforbidden();
if (!$user->hasRight('reservas', 'booking', 'read')) accessforbidden();

$action = GETPOST('action', 'aZ09');
$id = GETPOSTINT('id');
$category = GETPOST('category', 'aZ09');
$ranchTypeId = GETPOSTINT('fk_ranch_type');
$sortBy = GETPOST('sort_by', 'aZ09');
$sortDirection = strtoupper(GETPOST('sort_direction', 'aZ09'));
$token = newToken();

if (in_array($action, array('add', 'update', 'delete'), true)) {
    if (empty($_SESSION['newtoken']) || GETPOST('token', 'alphanohtml') !== $_SESSION['newtoken']) accessforbidden();
    if ($action === 'delete') {
        if (!$user->hasRight('reservas', 'booking', 'delete')) accessforbidden();
        $category = GETPOST('category', 'aZ09');
        if ($category === 'rancho') {
            $used = $db->query("SELECT rowid FROM ".$db->prefix()."reservas_booking WHERE resource_type='rancho' AND fk_space=".(int)$id." AND entity=".(int)$conf->entity." LIMIT 1");
            if ($used && $db->num_rows($used)) setEventMessages($langs->trans('SpaceInUse'), null, 'errors');
            elseif (!$db->query("DELETE FROM ".$db->prefix()."reservas_ranch WHERE rowid=".(int)$id." AND entity=".(int)$conf->entity)) setEventMessages($db->lasterror(), null, 'errors');
            else { header('Location: '.$_SERVER['PHP_SELF']); exit; }
        } elseif ($category === 'salon') {
            $used = $db->query("SELECT rowid FROM ".$db->prefix()."reservas_booking WHERE resource_type='salon' AND fk_space=".(int)$id." AND entity=".(int)$conf->entity." LIMIT 1");
            if ($used && $db->num_rows($used)) setEventMessages($langs->trans('SpaceInUse'), null, 'errors');
            elseif (!$db->query("DELETE FROM ".$db->prefix()."reservas_lounge WHERE rowid=".(int)$id." AND entity=".(int)$conf->entity)) setEventMessages($db->lasterror(), null, 'errors');
            else { header('Location: '.$_SERVER['PHP_SELF']); exit; }
        }
    } else {
        if (!$user->hasRight('reservas', 'booking', 'write')) accessforbidden();
        $category = GETPOST('category', 'aZ09');
        $capacity = GETPOSTINT('capacity');
        $number = GETPOSTINT('number');
        $includesGrill = GETPOSTINT('includes_grill') ? 1 : 0;
        $isEdit = ($action === 'update');
        $valid = in_array($category, array('rancho', 'salon'), true);
        if ($category === 'rancho') $valid = $valid && $number > 0 && $ranchTypeId > 0;
        else $valid = $valid && $capacity > 0;
        $editExists = false;
        if ($isEdit) {
            $table = $category === 'rancho' ? 'reservas_ranch' : 'reservas_lounge';
            $q = $db->query("SELECT rowid FROM ".$db->prefix().$table." WHERE rowid=".(int)$id." AND entity=".(int)$conf->entity);
            $editExists = $q && $db->fetch_object($q);
        }
        if (!$valid || ($isEdit && !$editExists)) setEventMessages($langs->trans('SpaceRequiredFields'), null, 'errors');
        elseif ($category === 'salon' && !$isEdit) {
            $q = $db->query("SELECT rowid FROM ".$db->prefix()."reservas_lounge WHERE entity=".(int)$conf->entity." LIMIT 1");
            if ($q && $db->num_rows($q)) setEventMessages('Ya existe el salón. Edite el registro existente.', null, 'errors');
            elseif ($db->query("INSERT INTO ".$db->prefix()."reservas_lounge (capacity,entity) VALUES (".(int)$capacity.",".(int)$conf->entity.")")) { header('Location: '.$_SERVER['PHP_SELF']); exit; }
            else setEventMessages($db->lasterror(), null, 'errors');
        } elseif ($category === 'salon') {
            if ($db->query("UPDATE ".$db->prefix()."reservas_lounge SET capacity=".(int)$capacity." WHERE rowid=".(int)$id." AND entity=".(int)$conf->entity)) { header('Location: '.$_SERVER['PHP_SELF']); exit; }
            setEventMessages($db->lasterror(), null, 'errors');
        } else {
            $typeQuery = $db->query("SELECT rowid FROM ".$db->prefix()."reservas_ranch_type WHERE rowid=".(int)$ranchTypeId." AND entity=".(int)$conf->entity);
            $typeRow = $typeQuery ? $db->fetch_object($typeQuery) : false;
            if (!$typeQuery) setEventMessages($db->lasterror(), null, 'errors');
            elseif (!$typeRow) setEventMessages($langs->trans('SpaceRequiredFields'), null, 'errors');
            else {
                $sql = $isEdit
                    ? "UPDATE ".$db->prefix()."reservas_ranch SET fk_ranch_type=".(int)$typeRow->rowid.",number=".(int)$number.",includes_grill=".(int)$includesGrill." WHERE rowid=".(int)$id." AND entity=".(int)$conf->entity
                    : "INSERT INTO ".$db->prefix()."reservas_ranch (fk_ranch_type,number,includes_grill,entity) VALUES (".(int)$typeRow->rowid.",".(int)$number.",".(int)$includesGrill.",".(int)$conf->entity.")";
                if ($db->query($sql)) { header('Location: '.$_SERVER['PHP_SELF']); exit; }
                setEventMessages($db->lasterror(), null, 'errors');
            }
        }
    }
}

llxHeader('', $langs->trans('Spaces'));
print load_fiche_titre($langs->trans('Spaces'));
if (in_array($action, array('create', 'edit'), true)) {
    $category = in_array($category, array('rancho', 'salon'), true) ? $category : 'salon';
    $space = array('number'=>1, 'fk_ranch_type'=>0, 'capacity'=>1, 'includes_grill'=>0);
    if ($action === 'edit') {
        if ($category === 'rancho') $q = $db->query("SELECT r.number,r.fk_ranch_type,r.includes_grill FROM ".$db->prefix()."reservas_ranch r WHERE r.rowid=".(int)$id." AND r.entity=".(int)$conf->entity);
        else $q = $db->query("SELECT capacity FROM ".$db->prefix()."reservas_lounge WHERE rowid=".(int)$id." AND entity=".(int)$conf->entity);
        if ($q && ($row=$db->fetch_object($q))) $space = array_merge($space, (array)$row);
    }
    print '<form method="POST" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="'.($action==='create'?'add':'update').'"><input type="hidden" name="category" value="'.dol_escape_htmltag($category).'">';
    if ($id) print '<input type="hidden" name="id" value="'.(int)$id.'">';
    print '<table class="border centpercent">';
    if ($category === 'rancho') {
        print '<tr><td>'.$langs->trans('RanchType').'</td><td><select name="fk_ranch_type" required><option value="">—</option>';
        $typeQuery = $db->query("SELECT rowid,type,capacity,price FROM ".$db->prefix()."reservas_ranch_type WHERE entity=".(int)$conf->entity." ORDER BY type,capacity,price");
        if ($typeQuery) while ($ranchType = $db->fetch_object($typeQuery)) print '<option value="'.(int)$ranchType->rowid.'"'.((int)$space['fk_ranch_type']===(int)$ranchType->rowid?' selected':'').'>'.dol_escape_htmltag($ranchType->type).' — '.(int)$ranchType->capacity.' '.$langs->trans('Capacity').' — '.reservasPrice($ranchType->price).'</option>';
        print '</select> <a href="'.DOL_URL_ROOT.'/custom/reservas/ranch_types_list.php">'.$langs->trans('ManageRanchTypes').'</a></td></tr>';
    }
    if ($category === 'salon') print '<tr><td>'.$langs->trans('Capacity').'</td><td><input type="number" min="1" name="capacity" required value="'.(int)$space['capacity'].'"></td></tr>';
    if ($category === 'rancho') print '<tr><td>Numero</td><td><input type="number" min="1" name="number" required value="'.(int)$space['number'].'"></td></tr><tr><td>Incluye parrilla</td><td><input type="checkbox" name="includes_grill" value="1"'.(!empty($space['includes_grill'])?' checked':'').'></td></tr>';
    print '</table><div class="center"><input class="button" type="submit" value="'.$langs->trans('Save').'"> <a class="button" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">'.$langs->trans('Cancel').'</a></div></form>';
} else {
    if ($user->hasRight('reservas','booking','write')) {
        $salonQ = $db->query("SELECT rowid FROM ".$db->prefix()."reservas_lounge WHERE entity=".(int)$conf->entity." LIMIT 1");
        $salonRow = $salonQ ? $db->fetch_object($salonQ) : false;
        print '<div class="tabsAction">';
        if ($salonRow) print '<a class="butAction" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=edit&id='.(int)$salonRow->rowid.'&category=salon">Editar salón</a>';
        else print '<a class="butAction" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=create&category=salon">'.$langs->trans('NewLounge').'</a>';
        print ' <a class="butAction" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=create&category=rancho">Nuevo rancho</a> <a class="butAction" href="'.DOL_URL_ROOT.'/custom/reservas/ranch_types_list.php">'.$langs->trans('ManageRanchTypes').'</a></div>';
    }
    $sortOptions = array('number'=>'r.number', 'type'=>'t.type', 'price'=>'t.price');
    if (!isset($sortOptions[$sortBy])) $sortBy = 'number';
    if (!in_array($sortDirection, array('ASC', 'DESC'), true)) $sortDirection = 'ASC';
    print '<link rel="stylesheet" href="'.dol_buildpath('/reservas/css/reservation-estimate.css', 1).'">';
    $ascendingUrl = $_SERVER['PHP_SELF'].'?sort_by='.urlencode($sortBy).'&sort_direction=ASC';
    $descendingUrl = $_SERVER['PHP_SELF'].'?sort_by='.urlencode($sortBy).'&sort_direction=DESC';
    print '<form method="GET" class="reservation-sortbar" id="space-sort"><label class="reservation-sortbar__label" for="space-sort-select">Ordenar por</label><select class="flat reservation-sortbar__select" id="space-sort-select" name="sort_by" onchange="this.form.submit()"><option value="type"'.($sortBy==='type'?' selected':'').'>Tipo</option><option value="price"'.($sortBy==='price'?' selected':'').'>'.$langs->trans('SpacePrice').'</option><option value="number"'.($sortBy==='number'?' selected':'').'>Numero</option></select><input type="hidden" name="sort_direction" value="'.$sortDirection.'"><span class="reservation-sortbar__arrows"><a class="reservation-sortbar__direction'.($sortDirection==='ASC'?' is-active':'').'" href="'.dol_escape_htmltag($ascendingUrl).'" title="Ascendente" aria-label="Orden ascendente">↑</a><a class="reservation-sortbar__direction'.($sortDirection==='DESC'?' is-active':'').'" href="'.dol_escape_htmltag($descendingUrl).'" title="Descendente" aria-label="Orden descendente">↓</a></span><a class="reservation-sortbar__reset" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">Limpiar orden</a></form>';
    print '<table class="noborder centpercent"><tr class="liste_titre"><th>Tipo</th><th>Numero</th><th>'.$langs->trans('Capacity').'</th><th class="right">'.$langs->trans('SpacePrice').'</th><th>Incluye parrilla</th><th></th></tr>';
    $res=$db->query("SELECT r.rowid,r.number,r.includes_grill,t.type,t.capacity,t.price FROM ".$db->prefix()."reservas_ranch r INNER JOIN ".$db->prefix()."reservas_ranch_type t ON t.rowid=r.fk_ranch_type AND t.entity=r.entity WHERE r.entity=".(int)$conf->entity." AND r.active=1 ORDER BY ".$sortOptions[$sortBy].' '.$sortDirection);
    if ($res) while ($r=$db->fetch_object($res)) {
        $typeLabel = $langs->trans($r->type);
        $typeLabel = ucfirst($typeLabel === $r->type ? $r->type : $typeLabel);
        print '<tr class="oddeven"><td>'.dol_escape_htmltag($typeLabel).'</td><td>'.(int)$r->number.'</td><td>'.(int)$r->capacity.'</td><td class="right">'.reservasPrice($r->price).'</td><td>'.yn($r->includes_grill).'</td><td class="right">';
        if ($user->hasRight('reservas','booking','write')) print '<a href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=edit&category=rancho&id='.(int)$r->rowid.'">'.$langs->trans('Edit').'</a> ';
        if ($user->hasRight('reservas','booking','delete')) print '<form class="inline-block" method="POST"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="delete"><input type="hidden" name="category" value="rancho"><input type="hidden" name="id" value="'.(int)$r->rowid.'"><button class="button">'.$langs->trans('Delete').'</button></form>';
        print '</td></tr>';
    }
    if ($salonRow) {
        $q=$db->query("SELECT capacity FROM ".$db->prefix()."reservas_lounge WHERE rowid=".(int)$salonRow->rowid);
        $lounge=$q?$db->fetch_object($q):false;
        print '<tr class="oddeven"><td>'.$langs->trans('Lounge').'</td><td>'.($lounge?(int)$lounge->capacity:'—').'</td><td>—</td><td>—</td><td>—</td><td class="right">';
        if ($user->hasRight('reservas','booking','write')) print '<a href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=edit&category=salon&id='.(int)$salonRow->rowid.'">'.$langs->trans('Edit').'</a> ';
        if ($user->hasRight('reservas','booking','delete')) print '<form class="inline-block" method="POST"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="delete"><input type="hidden" name="category" value="salon"><input type="hidden" name="id" value="'.(int)$salonRow->rowid.'"><button class="button">'.$langs->trans('Delete').'</button></form>';
        print '</td></tr>';
    }
    print '</table>';
}
llxFooter();
$db->close();
