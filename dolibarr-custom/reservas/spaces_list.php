<?php
require_once __DIR__.'/../../main.inc.php';
require_once __DIR__.'/lib/reservas.lib.php';
$langs->loadLangs(array('reservas@reservas'));
if (!isModEnabled('reservas')) accessforbidden();
if (!$user->hasRight('reservas', 'booking', 'read')) accessforbidden();

$action = GETPOST('action', 'aZ09');
$id = GETPOSTINT('id');
$category = GETPOST('category', 'aZ09');
$token = newToken();
$types = array('pequeno'=>'Pequeño', 'mediano'=>'Mediano', 'grande'=>'Grande');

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
        $price = price2num(GETPOST('price', 'alphanohtml'));
        $number = GETPOSTINT('number');
        $size = GETPOST('size', 'aZ09');
        $includesGrill = GETPOSTINT('includes_grill') ? 1 : 0;
        $isEdit = ($action === 'update');
        $valid = in_array($category, array('rancho', 'salon'), true) && $capacity > 0;
        if ($category === 'rancho') $valid = $valid && $number > 0 && $price >= 0 && isset($types[$size]);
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
            $typeSql = $db->escape($size);
            $typeQuery = $db->query("SELECT rowid FROM ".$db->prefix()."reservas_ranch_type WHERE type='".$typeSql."' AND capacity=".(int)$capacity." AND price=".(float)$price." AND entity=".(int)$conf->entity);
            $typeRow = $typeQuery ? $db->fetch_object($typeQuery) : false;
            if (!$typeQuery) setEventMessages($db->lasterror(), null, 'errors');
            else {
                if (!$typeRow) {
                    if (!$db->query("INSERT INTO ".$db->prefix()."reservas_ranch_type (type,capacity,price,entity) VALUES ('".$typeSql."',".(int)$capacity.",".(float)$price.",".(int)$conf->entity.")")) setEventMessages($db->lasterror(), null, 'errors');
                    else $typeRow = (object)array('rowid'=>$db->last_insert_id($db->prefix().'reservas_ranch_type'));
                }
                if ($typeRow) {
                    $sql = $isEdit
                        ? "UPDATE ".$db->prefix()."reservas_ranch SET fk_ranch_type=".(int)$typeRow->rowid.",number=".(int)$number.",includes_grill=".(int)$includesGrill." WHERE rowid=".(int)$id." AND entity=".(int)$conf->entity
                        : "INSERT INTO ".$db->prefix()."reservas_ranch (fk_ranch_type,number,includes_grill,entity) VALUES (".(int)$typeRow->rowid.",".(int)$number.",".(int)$includesGrill.",".(int)$conf->entity.")";
                    if ($db->query($sql)) { header('Location: '.$_SERVER['PHP_SELF']); exit; }
                    setEventMessages($db->lasterror(), null, 'errors');
                }
            }
        }
    }
}

llxHeader('', $langs->trans('Spaces'));
print load_fiche_titre($langs->trans('Spaces'));
if (in_array($action, array('create', 'edit'), true)) {
    $category = in_array($category, array('rancho', 'salon'), true) ? $category : 'salon';
    $space = array('number'=>1, 'size'=>'pequeno', 'capacity'=>1, 'price'=>'0.00', 'includes_grill'=>0);
    if ($action === 'edit') {
        if ($category === 'rancho') $q = $db->query("SELECT r.number,r.includes_grill,t.type AS size,t.capacity,t.price FROM ".$db->prefix()."reservas_ranch r INNER JOIN ".$db->prefix()."reservas_ranch_type t ON t.rowid=r.fk_ranch_type AND t.entity=r.entity WHERE r.rowid=".(int)$id." AND r.entity=".(int)$conf->entity);
        else $q = $db->query("SELECT capacity FROM ".$db->prefix()."reservas_lounge WHERE rowid=".(int)$id." AND entity=".(int)$conf->entity);
        if ($q && ($row=$db->fetch_object($q))) $space = array_merge($space, (array)$row);
    }
    print '<form method="POST" action="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="'.($action==='create'?'add':'update').'"><input type="hidden" name="category" value="'.dol_escape_htmltag($category).'">';
    if ($id) print '<input type="hidden" name="id" value="'.(int)$id.'">';
    print '<table class="border centpercent">';
    if ($category === 'rancho') {
        print '<tr><td>Tipo</td><td><select name="size" required>';
        foreach ($types as $key=>$label) print '<option value="'.$key.'"'.($space['size']===$key?' selected':'').'>'.$label.'</option>';
        print '</select></td></tr>';
    }
    print '<tr><td>'.$langs->trans('Capacity').'</td><td><input type="number" min="1" name="capacity" required value="'.(int)$space['capacity'].'"></td></tr>';
    if ($category === 'rancho') print '<tr><td>'.$langs->trans('SpacePrice').' (CRC)</td><td><input type="number" min="0" step="0.01" name="price" required value="'.dol_escape_htmltag((string)$space['price']).'"></td></tr><tr><td>Numero</td><td><input type="number" min="1" name="number" required value="'.(int)$space['number'].'"></td></tr><tr><td>Incluye parrilla</td><td><input type="checkbox" name="includes_grill" value="1"'.(!empty($space['includes_grill'])?' checked':'').'></td></tr>';
    print '</table><div class="center"><input class="button" type="submit" value="'.$langs->trans('Save').'"> <a class="button" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'">'.$langs->trans('Cancel').'</a></div></form>';
} else {
    if ($user->hasRight('reservas','booking','write')) {
        $salonQ = $db->query("SELECT rowid FROM ".$db->prefix()."reservas_lounge WHERE entity=".(int)$conf->entity." LIMIT 1");
        $salonRow = $salonQ ? $db->fetch_object($salonQ) : false;
        print '<div class="tabsAction">';
        if ($salonRow) print '<a class="butAction" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=edit&id='.(int)$salonRow->rowid.'&category=salon">Editar salón</a>';
        else print '<a class="butAction" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=create&category=salon">'.$langs->trans('NewLounge').'</a>';
        print ' <a class="butAction" href="'.dol_escape_htmltag($_SERVER['PHP_SELF']).'?action=create&category=rancho">Nuevo rancho</a></div>';
    }
    print '<table class="noborder centpercent"><tr class="liste_titre"><th>Tipo</th><th>'.$langs->trans('Capacity').'</th><th class="right">'.$langs->trans('SpacePrice').'</th><th>Numero</th><th>Incluye parrilla</th><th></th></tr>';
    $res=$db->query("SELECT r.rowid,r.number,r.includes_grill,t.type,t.capacity,t.price FROM ".$db->prefix()."reservas_ranch r INNER JOIN ".$db->prefix()."reservas_ranch_type t ON t.rowid=r.fk_ranch_type AND t.entity=r.entity WHERE r.entity=".(int)$conf->entity." AND r.active=1 ORDER BY r.number");
    if ($res) while ($r=$db->fetch_object($res)) {
        print '<tr class="oddeven"><td>'.$langs->trans($r->type).'</td><td>'.(int)$r->capacity.'</td><td class="right">'.reservasPrice($r->price).'</td><td>'.(int)$r->number.'</td><td>'.yn($r->includes_grill).'</td><td class="right">';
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
