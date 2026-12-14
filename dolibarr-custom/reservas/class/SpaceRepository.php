<?php
require_once __DIR__.'/ReservasRepository.php';

/**
 * Database operations for ranches and the lounge managed by the module.
 */
class ReservasSpaceRepository extends ReservasRepository
{
	public function findSpace($category, $id)
	{
		$id = (int) $id;
		if ($category === 'rancho') {
			$sql = "SELECT r.rowid,r.number,r.fk_ranch_type,r.includes_grill FROM ".$this->db->prefix()."reservas_ranch r INNER JOIN ".$this->db->prefix()."reservas_ranch_type t ON t.rowid=r.fk_ranch_type AND t.entity=r.entity AND t.active=1 WHERE r.rowid=".$id." AND r.active=1 AND r.entity=".$this->entity;
		} elseif ($category === 'salon') {
			$sql = "SELECT rowid,capacity FROM ".$this->db->prefix()."reservas_lounge WHERE rowid=".$id." AND entity=".$this->entity;
		} else {
			return false;
		}
		$result = $this->db->query($sql);
		return $result ? $this->db->fetch_object($result) : false;
	}

	public function findLounge()
	{
		$result = $this->db->query("SELECT rowid,capacity FROM ".$this->db->prefix()."reservas_lounge WHERE entity=".$this->entity." LIMIT 1");
		return $result ? $this->db->fetch_object($result) : false;
	}

	public function findRanchTypes()
	{
		$result = $this->db->query("SELECT rowid,type,capacity,price FROM ".$this->db->prefix()."reservas_ranch_type WHERE entity=".$this->entity." AND active=1 ORDER BY type,capacity,price");
		$types = array();
		if ($result) while ($row = $this->db->fetch_object($result)) $types[] = $row;
		return $types;
	}

	public function findRanches($sortBy, $sortDirection)
	{
		$sortColumns = array('number' => 'r.number', 'type' => 't.type', 'price' => 't.price');
		if (!isset($sortColumns[$sortBy])) $sortBy = 'number';
		if (!in_array($sortDirection, array('ASC', 'DESC'), true)) $sortDirection = 'ASC';
		$sql = "SELECT r.rowid,r.number,r.includes_grill,r.active,t.type,t.capacity,t.price FROM ".$this->db->prefix()."reservas_ranch r INNER JOIN ".$this->db->prefix()."reservas_ranch_type t ON t.rowid=r.fk_ranch_type AND t.entity=r.entity WHERE r.entity=".$this->entity." AND r.active=1 AND t.active=1 ORDER BY ".$sortColumns[$sortBy].' '.$sortDirection;
		$result = $this->db->query($sql);
		$ranches = array();
		if ($result) while ($row = $this->db->fetch_object($result)) $ranches[] = $row;
		return $ranches;
	}

	public function loungeIsInUse($id)
	{
		$result = $this->db->query("SELECT rowid FROM ".$this->db->prefix()."reservas_booking WHERE resource_type='salon' AND fk_space=".(int) $id." AND entity=".$this->entity." LIMIT 1");
		return $result ? $this->db->num_rows($result) > 0 : null;
	}

	public function ranchIsInUse($id)
	{
		$result = $this->db->query("SELECT rowid FROM ".$this->db->prefix()."reservas_booking WHERE resource_type='rancho' AND fk_space=".(int) $id." AND entity=".$this->entity." LIMIT 1");
		return $result ? $this->db->num_rows($result) > 0 : null;
	}

	public function ranchHasInProgressBooking($id)
	{
		$result = $this->db->query("SELECT rowid FROM ".$this->db->prefix()."reservas_booking WHERE resource_type='rancho' AND fk_space=".(int) $id." AND entity=".$this->entity." AND status='in_progress' LIMIT 1");
		return $result ? $this->db->num_rows($result) > 0 : null;
	}

	public function delete($category, $id)
	{
		$tables = array('salon' => 'reservas_lounge');
		if (!isset($tables[$category])) return false;
		return (bool) $this->db->query("DELETE FROM ".$this->db->prefix().$tables[$category]." WHERE rowid=".(int) $id." AND entity=".$this->entity);
	}

	/** Toggle a ranch without removing its booking history. */
	public function setRanchActive($id, $active)
	{
		return (bool) $this->db->query("UPDATE ".$this->db->prefix()."reservas_ranch SET active=".($active ? 1 : 0)." WHERE rowid=".(int) $id." AND entity=".$this->entity);
	}

	public function saveLounge($id, $capacity)
	{
		if ((int) $id > 0) {
			$sql = "UPDATE ".$this->db->prefix()."reservas_lounge SET capacity=".(int) $capacity." WHERE rowid=".(int) $id." AND entity=".$this->entity;
		} else {
			$existing = $this->db->query("SELECT rowid FROM ".$this->db->prefix()."reservas_lounge WHERE entity=".$this->entity." LIMIT 1");
			if ($existing && $this->db->num_rows($existing)) return 'exists';
			$sql = "INSERT INTO ".$this->db->prefix()."reservas_lounge (capacity,entity) VALUES (".(int) $capacity.",".$this->entity.")";
		}
		return $this->db->query($sql) ? true : false;
	}

	public function saveRanch($id, $typeId, $number, $includesGrill)
	{
		$typeId = (int) $typeId;
		$result = $this->db->query("SELECT rowid FROM ".$this->db->prefix()."reservas_ranch_type WHERE rowid=".$typeId." AND active=1 AND entity=".$this->entity);
		$type = $result ? $this->db->fetch_object($result) : false;
		if (!$result) return false;
		if (!$type) return 'invalid_type';

		if ((int) $id > 0) {
			$sql = "UPDATE ".$this->db->prefix()."reservas_ranch SET fk_ranch_type=".(int) $type->rowid.",number=".(int) $number.",includes_grill=".(int) $includesGrill." WHERE rowid=".(int) $id." AND entity=".$this->entity;
		} else {
			$sql = "INSERT INTO ".$this->db->prefix()."reservas_ranch (fk_ranch_type,number,includes_grill,entity) VALUES (".(int) $type->rowid.",".(int) $number.",".(int) $includesGrill.",".$this->entity.")";
		}
		return $this->db->query($sql) ? true : false;
	}
}
