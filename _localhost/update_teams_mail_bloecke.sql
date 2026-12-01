-- #149: Auswahl, zu welchen Turnierblöcken Mails über neue Turniere verschickt werden (NULL = alle)
ALTER TABLE `teams_details`
    ADD COLUMN `mail_bloecke` VARCHAR(255) NULL DEFAULT NULL;
