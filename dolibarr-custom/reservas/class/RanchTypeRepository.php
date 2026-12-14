<?php
require_once __DIR__.'/ReservasRepository.php';

/**
 * Database operations for ranch type definitions.
 */
class ReservasRanchTypeRepository extends ReservasRepository
{
	public function find($id)
	{
		$result = $this->db->query("SELECT rowid,type,capacity,price FROM ".$this->db->prefix()."reservas_ranch_type WHERE rowid=".(int) $id." AND active=1 AND entity=".$this->entity);
		return $result ? $this->db->fetch_object($result) : false;
	}

	public function findAll()
	{
		$result = $this->db->query("SELECT rowid,type,capacity,price FROM ".$this->db->prefix()."reservas_ranch_type WHERE entity=".$this->entity." AND active=1 ORDER BY type,capacity,price");
		$types = array();
		if ($result) while ($type = $this->db->fetch_object($result)) $types[] = $type;
		return $types;
	}

	public function save($id, $type, $capacity, $price)
	{
		$typeSql = $this->db->escape($type);
		if ((int) $id > 0) {
			$sql = "UPDATE ".$this->db->prefix()."reservas_ranch_type SET type='".$typeSql."',capacity=".(int) $capacity.",price=".(float) $price." WHERE rowid=".(int) $id." AND active=1 AND entity=".$this->entity;
		} else {
			$sql = "INSERT INTO ".$this->db->prefix()."reservas_ranch_type (type,capacity,price,entity) VALUES ('".$typeSql."',".(int) $capacity.",".(float) $price.",".$this->entity.")";
		}
		return (bool) $this->db->query($sql);
	}

	public function getAssignedRanchInfo($id)
	{
		$sql = "SELECT number FROM ".$this->db->prefix()."reservas_ranch WHERE fk_ranch_type=".(int) $id." AND entity=".$this->entity." ORDER BY number";
		$result = $this->db->query($sql);
		if (!$result) return null;
		$info = array('count' => 0, 'number' => 0);
		while ($ranch = $this->db->fetch_object($result)) {
			$info['count']++;
			if ($info['count'] === 1) $info['number'] = (int) $ranch->number;
		}
		return $info;
	}

	public function setActive($id, $active)
	{
		return (bool) $this->db->query("UPDATE ".$this->db->prefix()."reservas_ranch_type SET active=".($active ? 1 : 0)." WHERE rowid=".(int) $id." AND entity=".$this->entity);
	}
}
