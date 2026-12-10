CREATE TABLE IF NOT EXISTS llx_cabinas_cabin (
  rowid integer AUTO_INCREMENT PRIMARY KEY,
  name varchar(255) NOT NULL DEFAULT '',
  number integer NOT NULL,
  fk_type integer NOT NULL,
  active tinyint NOT NULL DEFAULT 1,
  entity integer NOT NULL DEFAULT 1,
  UNIQUE INDEX uk_cabinas_cabin_number (number, entity),
  INDEX idx_cabinas_cabin_type (fk_type)
) ENGINE=innodb;
