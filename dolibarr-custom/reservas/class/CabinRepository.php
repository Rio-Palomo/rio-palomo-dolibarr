<?php
require_once __DIR__.'/ReservasRepository.php';

/**
 * Database operations for cabins and cabin types.
 */
class ReservasCabinRepository extends ReservasRepository
{
	public function findCabin($id)
	{
		$result = $this->db->query("SELECT c.rowid,c.name,c.number,c.fk_type,c.active FROM ".$this->db->prefix()."cabinas_cabin c INNER JOIN ".$this->db->prefix()."cabinas_type t ON t.rowid=c.fk_type AND t.entity=c.entity AND t.active=1 WHERE c.rowid=".(int) $id." AND c.active=1 AND c.entity=".$this->entity);
		return $result ? $this->db->fetch_object($result) : false;
	}

	public function findTypes()
	{
		$result = $this->db->query("SELECT rowid,type FROM ".$this->db->prefix()."cabinas_type WHERE entity=".$this->entity." AND active=1 ORDER BY type");
		$types = array();
		if ($result) while ($type = $this->db->fetch_object($result)) $types[] = $type;
		return $types;
	}

	public function findCabins($sortBy, $sortDirection)
	{
		$sortColumns = array('type' => 't.type', 'price' => 't.price_per_night', 'number' => 'c.number');
		if (!isset($sortColumns[$sortBy])) $sortBy = 'number';
		if (!in_array($sortDirection, array('ASC', 'DESC'), true)) $sortDirection = 'ASC';
		$sql = "SELECT c.rowid,c.name,c.number,c.active,t.type,t.price_per_night,t.capacity,t.includes_breakfast FROM ".$this->db->prefix()."cabinas_cabin c INNER JOIN ".$this->db->prefix()."cabinas_type t ON t.rowid=c.fk_type AND t.entity=c.entity WHERE c.entity=".$this->entity." AND c.active=1 AND t.active=1 ORDER BY ".$sortColumns[$sortBy].' '.$sortDirection;
		$result = $this->db->query($sql);
		$cabins = array();
		if ($result) while ($cabin = $this->db->fetch_object($result)) $cabins[] = $cabin;
		return $cabins;
	}

	public function getTotalNightlyValue()
	{
		$result = $this->db->query("SELECT SUM(t.price_per_night) AS total_value FROM ".$this->db->prefix()."cabinas_cabin c INNER JOIN ".$this->db->prefix()."cabinas_type t ON t.rowid=c.fk_type AND t.entity=c.entity WHERE c.entity=".$this->entity." AND c.active=1 AND t.active=1");
		$row = $result ? $this->db->fetch_object($result) : false;
		return $row ? (float) $row->total_value : 0;
	}

	public function save($id, $name, $number, $typeId)
	{
		$typeResult = $this->db->query("SELECT rowid FROM ".$this->db->prefix()."cabinas_type WHERE rowid=".(int) $typeId." AND active=1 AND entity=".$this->entity);
		$type = $typeResult ? $this->db->fetch_object($typeResult) : false;
		if (!$typeResult) return false;
		if (!$type) return 'invalid_type';

		$nameSql = $this->db->escape($name);
		if ((int) $id > 0) {
			$sql = "UPDATE ".$this->db->prefix()."cabinas_cabin SET name='".$nameSql."',number=".(int) $number.",fk_type=".(int) $type->rowid." WHERE rowid=".(int) $id." AND entity=".$this->entity;
		} else {
			$sql = "INSERT INTO ".$this->db->prefix()."cabinas_cabin (name,number,fk_type,entity) VALUES ('".$nameSql."',".(int) $number.",".(int) $type->rowid.",".$this->entity.")";
		}
		return $this->db->query($sql) ? true : false;
	}

	public function cabinHasInProgressBooking($id)
	{
		$result = $this->db->query("SELECT rowid FROM ".$this->db->prefix()."reservas_booking WHERE resource_type='cabina' AND fk_space=".(int) $id." AND entity=".$this->entity." AND status='in_progress' LIMIT 1");
		return $result ? $this->db->num_rows($result) > 0 : null;
	}

	public function setActive($id, $active)
	{
		return (bool) $this->db->query("UPDATE ".$this->db->prefix()."cabinas_cabin SET active=".($active ? 1 : 0)." WHERE rowid=".(int) $id." AND entity=".$this->entity);
	}
}
