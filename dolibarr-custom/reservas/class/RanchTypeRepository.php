<?php
require_once __DIR__.'/ReservasRepository.php';

/**
 * Database operations for ranch type definitions.
 */
class ReservasRanchTypeRepository extends ReservasRepository
{
	public function find($id)
	{
		$result = $this->db->query("SELECT rowid,type,capacity,price FROM ".$this->db->prefix()."reservas_ranch_type WHERE rowid=".(int) $id." AND entity=".$this->entity);
		return $result ? $this->db->fetch_object($result) : false;
	}

	public function findAll()
	{
		$result = $this->db->query("SELECT rowid,type,capacity,price FROM ".$this->db->prefix()."reservas_ranch_type WHERE entity=".$this->entity." ORDER BY type,capacity,price");
		$types = array();
		if ($result) while ($type = $this->db->fetch_object($result)) $types[] = $type;
		return $types;
	}

	public function save($id, $type, $capacity, $price)
	{
		$typeSql = $this->db->escape($type);
		if ((int) $id > 0) {
			$sql = "UPDATE ".$this->db->prefix()."reservas_ranch_type SET type='".$typeSql."',capacity=".(int) $capacity.",price=".(float) $price." WHERE rowid=".(int) $id." AND entity=".$this->entity;
		} else {
			$sql = "INSERT INTO ".$this->db->prefix()."reservas_ranch_type (type,capacity,price,entity) VALUES ('".$typeSql."',".(int) $capacity.",".(float) $price.",".$this->entity.")";
		}
		return (bool) $this->db->query($sql);
	}

	public function deleteIfUnused($id)
	{
		$sql = "DELETE FROM ".$this->db->prefix()."reservas_ranch_type WHERE rowid=".(int) $id." AND entity=".$this->entity." AND NOT EXISTS (SELECT 1 FROM ".$this->db->prefix()."reservas_ranch WHERE fk_ranch_type=".(int) $id." AND entity=".$this->entity.")";
		$result = $this->db->query($sql);
		if (!$result) return array('success' => false, 'in_use_or_missing' => false);
		return array('success' => $this->db->affected_rows($result) > 0, 'in_use_or_missing' => $this->db->affected_rows($result) < 1);
	}
}
