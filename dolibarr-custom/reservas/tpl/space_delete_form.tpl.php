<?php
print '<form class="inline-block" method="POST"><input type="hidden" name="token" value="'.$token.'"><input type="hidden" name="action" value="delete"><input type="hidden" name="category" value="'.dol_escape_htmltag($deleteSpaceCategory).'"><input type="hidden" name="id" value="'.(int) $deleteSpaceId.'"><button class="button">'.$langs->trans('Delete').'</button></form>';
