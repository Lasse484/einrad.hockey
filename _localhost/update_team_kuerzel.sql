-- #253: Teams erhalten ein eindeutiges Kürzel (3–4 Zeichen)
ALTER TABLE `teams_liga`
    ADD COLUMN `kuerzel` VARCHAR(4) NULL DEFAULT NULL AFTER `teamname`,
    ADD UNIQUE KEY `teams_liga_kuerzel` (`kuerzel`);
