-- #152: Optionaler Halbzeitstand je Spiel
ALTER TABLE `spiele`
    ADD COLUMN `halbzeit_a` INT(11) NULL DEFAULT NULL AFTER `tore_b`,
    ADD COLUMN `halbzeit_b` INT(11) NULL DEFAULT NULL AFTER `halbzeit_a`;
