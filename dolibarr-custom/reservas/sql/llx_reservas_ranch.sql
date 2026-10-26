CREATE TABLE IF NOT EXISTS llx_reservas_ranch (
  rowid integer AUTO_INCREMENT PRIMARY KEY,
  fk_ranch_type integer NOT NULL,
  number integer NOT NULL,
  includes_grill tinyint NOT NULL DEFAULT 0,
  active tinyint NOT NULL DEFAULT 1,
  entity integer NOT NULL DEFAULT 1,
  UNIQUE INDEX uk_reservas_ranch_number (number, entity),
  INDEX idx_reservas_ranch_type (fk_ranch_type, entity)
) ENGINE=innodb;
