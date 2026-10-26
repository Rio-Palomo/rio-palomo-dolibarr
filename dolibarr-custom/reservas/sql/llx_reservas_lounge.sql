CREATE TABLE IF NOT EXISTS llx_reservas_lounge (
  rowid integer AUTO_INCREMENT PRIMARY KEY,
  capacity integer NOT NULL DEFAULT 1,
  active tinyint NOT NULL DEFAULT 1,
  entity integer NOT NULL DEFAULT 1,
  INDEX idx_reservas_lounge_entity (entity)
) ENGINE=innodb;
