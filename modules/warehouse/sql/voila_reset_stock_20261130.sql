-- =============================================================================
-- SARL VOILA - Inventaire : remise à zéro des mouvements + stock final au 30/11/2026
-- =============================================================================
-- A exécuter UNE SEULE FOIS sur la base de production (phpMyAdmin > SQL, ou
--   mysql --default-character-set=utf8mb4 -u USER -p BASE < voila_reset_stock_20261130.sql)
-- après avoir déployé le code (module Inventaire) et fait une sauvegarde complète.
--
-- Ce script :
--   1. sauvegarde les tables concernées dans des tables *_bak_20261130 ;
--   2. supprime toutes les entrées / sorties (réceptions, livraisons, exportations
--      et réceptions production, transferts internes, ajustements, inventaires
--      physiques, historique des mouvements, journal d'activité, notifications) ;
--   3. remet les compteurs de numérotation à 1 (par groupe d'articles et globaux,
--      exportations / réceptions production) ;
--   4. corrige les articles (groupes manquants, code en double MP_078) et crée les
--      articles présents dans les inventaires mais absents du système ;
--   5. rattache tous les articles au « Dépot 1 » et masque les dépôts 2, 3 et 4 ;
--   6. charge le stock final au 30/11/2026 (fournitures de bureau, droguerie &
--      produits d'entretien, matière première, emballage, produits finis) comme
--      stock d'ouverture du Dépot 1.
-- Les factures, clients, fournisseurs et bons de commande ne sont pas modifiés.
-- Généré le 2026-12-05.
-- =============================================================================

SET NAMES utf8mb4;
SET @stock_date := '2026-11-30 23:59:59';
SET @warehouse := 1;

-- -----------------------------------------------------------------------------
-- 1. Sauvegardes (conservées tant qu'elles ne sont pas supprimées à la main)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tblgoods_receipt_bak_20261130 AS SELECT * FROM tblgoods_receipt;
CREATE TABLE IF NOT EXISTS tblgoods_receipt_detail_bak_20261130 AS SELECT * FROM tblgoods_receipt_detail;
CREATE TABLE IF NOT EXISTS tblgoods_delivery_bak_20261130 AS SELECT * FROM tblgoods_delivery;
CREATE TABLE IF NOT EXISTS tblgoods_delivery_detail_bak_20261130 AS SELECT * FROM tblgoods_delivery_detail;
CREATE TABLE IF NOT EXISTS tblgoods_delivery_invoices_pr_orders_bak_20261130 AS SELECT * FROM tblgoods_delivery_invoices_pr_orders;
CREATE TABLE IF NOT EXISTS tblgoods_transaction_detail_bak_20261130 AS SELECT * FROM tblgoods_transaction_detail;
CREATE TABLE IF NOT EXISTS tblinternal_delivery_note_bak_20261130 AS SELECT * FROM tblinternal_delivery_note;
CREATE TABLE IF NOT EXISTS tblinternal_delivery_note_detail_bak_20261130 AS SELECT * FROM tblinternal_delivery_note_detail;
CREATE TABLE IF NOT EXISTS tblwh_loss_adjustment_bak_20261130 AS SELECT * FROM tblwh_loss_adjustment;
CREATE TABLE IF NOT EXISTS tblwh_loss_adjustment_detail_bak_20261130 AS SELECT * FROM tblwh_loss_adjustment_detail;
CREATE TABLE IF NOT EXISTS tblstock_take_bak_20261130 AS SELECT * FROM tblstock_take;
CREATE TABLE IF NOT EXISTS tblstock_take_detail_bak_20261130 AS SELECT * FROM tblstock_take_detail;
CREATE TABLE IF NOT EXISTS tblinventory_manage_bak_20261130 AS SELECT * FROM tblinventory_manage;
CREATE TABLE IF NOT EXISTS tblwh_activity_log_bak_20261130 AS SELECT * FROM tblwh_activity_log;
CREATE TABLE IF NOT EXISTS tblwh_goods_delivery_activity_log_bak_20261130 AS SELECT * FROM tblwh_goods_delivery_activity_log;
CREATE TABLE IF NOT EXISTS tblwh_group_numbering_bak_20261130 AS SELECT * FROM tblwh_group_numbering;
CREATE TABLE IF NOT EXISTS tblitems_bak_20261130 AS SELECT * FROM tblitems;
CREATE TABLE IF NOT EXISTS tblwarehouse_bak_20261130 AS SELECT * FROM tblwarehouse;
CREATE TABLE IF NOT EXISTS tbloptions_bak_20261130 AS SELECT * FROM tbloptions;

START TRANSACTION;

-- -----------------------------------------------------------------------------
-- 2. Suppression de toutes les entrées / sorties
-- -----------------------------------------------------------------------------
DELETE FROM tblgoods_receipt_detail;
DELETE FROM tblgoods_receipt;
DELETE FROM tblgoods_delivery_detail;
DELETE FROM tblgoods_delivery_invoices_pr_orders;
DELETE FROM tblgoods_delivery;
DELETE FROM tblinternal_delivery_note_detail;
DELETE FROM tblinternal_delivery_note;
DELETE FROM tblwh_loss_adjustment_detail;
DELETE FROM tblwh_loss_adjustment;
DELETE FROM tblstock_take_detail;
DELETE FROM tblstock_take;
DELETE FROM tblgoods_transaction_detail;
DELETE FROM tblinventory_manage;
DELETE FROM tblwh_activity_log;
DELETE FROM tblwh_goods_delivery_activity_log;
DELETE FROM tblwh_approval_details;
DELETE FROM tblnotifications WHERE link LIKE 'warehouse/%';

-- -----------------------------------------------------------------------------
-- 3. Numérotation : tout recommence à 1
-- -----------------------------------------------------------------------------
UPDATE tblwh_group_numbering SET receipt_next_number = 1, delivery_next_number = 1, receipt_year = 2026, delivery_year = 2026;
UPDATE tbloptions SET value = '1' WHERE name IN (
    'next_inventory_received_mumber', 'next_inventory_delivery_mumber', 'next_internal_delivery_mumber',
    'wh_prod_export_next_number', 'wh_prod_reception_next_number');
UPDATE tbloptions SET value = '2026' WHERE name IN ('wh_global_receipt_number_year', 'wh_global_delivery_number_year', 'wh_prod_export_year', 'wh_prod_reception_year');

-- -----------------------------------------------------------------------------
-- 4. Corrections des articles
-- -----------------------------------------------------------------------------
-- articles sans groupe
UPDATE tblitems SET group_id = 1 WHERE id = 297 AND commodity_code = 'MP-019';  -- CACAO -> Matière première
UPDATE tblitems SET group_id = 3 WHERE id = 305 AND commodity_code = 'pf-004';  -- choco more 36pcs - caramel -> Produit fini
UPDATE tblitems SET group_id = 3 WHERE id = 307 AND commodity_code = 'pf-013';  -- swissly - chocolat -> Produit fini
-- code MP_078 utilisé par deux articles : le carton (emballage) reçoit un code EMB
UPDATE tblitems SET commodity_code = 'EMB-057' WHERE id = 287 AND commodity_code = 'MP_078';
-- article de test retiré des listes
UPDATE tblitems SET active = 0 WHERE id = 286 AND commodity_code = 'TEST_PRODUIT';

-- nouveaux articles (absents du système, présents dans l'inventaire du 30/11/2026)
INSERT INTO tblitems (userid, description, long_description, rate, tax, tax2, unit, group_id, commodity_code, commodity_barcode, unit_id, sku_code, sku_name, purchase_price, sub_group, commodity_type, warehouse_id, origin, color_id, style_id, model_id, size_id, commodity_name, color, guarantee, profif_ratio, active, long_descriptions, without_checking_warehouse, series_id, parent_id, attributes, parent_attributes, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, rate_bl)
    SELECT userid, 'Carton DOODIE kids Noisette', '', 0, tax, tax2, 'pcs', 2, 'EMB-058', NULL, 5, '', '', NULL, sub_group, commodity_type, 1, origin, color_id, style_id, model_id, size_id, 'Carton DOODIE kids Noisette', color, guarantee, profif_ratio, 1, NULL, without_checking_warehouse, series_id, 0, NULL, NULL, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, 0 FROM tblitems WHERE id = 91 AND NOT EXISTS (SELECT 1 FROM (SELECT commodity_code FROM tblitems) x WHERE x.commodity_code = 'EMB-058');
INSERT INTO tblitems (userid, description, long_description, rate, tax, tax2, unit, group_id, commodity_code, commodity_barcode, unit_id, sku_code, sku_name, purchase_price, sub_group, commodity_type, warehouse_id, origin, color_id, style_id, model_id, size_id, commodity_name, color, guarantee, profif_ratio, active, long_descriptions, without_checking_warehouse, series_id, parent_id, attributes, parent_attributes, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, rate_bl)
    SELECT userid, 'Film opp DOODI Noisette', '', 0, tax, tax2, 'kg', 2, 'EMB-059', NULL, 3, '', '', NULL, sub_group, commodity_type, 1, origin, color_id, style_id, model_id, size_id, 'Film opp DOODI Noisette', color, guarantee, profif_ratio, 1, NULL, without_checking_warehouse, series_id, 0, NULL, NULL, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, 0 FROM tblitems WHERE id = 120 AND NOT EXISTS (SELECT 1 FROM (SELECT commodity_code FROM tblitems) x WHERE x.commodity_code = 'EMB-059');
INSERT INTO tblitems (userid, description, long_description, rate, tax, tax2, unit, group_id, commodity_code, commodity_barcode, unit_id, sku_code, sku_name, purchase_price, sub_group, commodity_type, warehouse_id, origin, color_id, style_id, model_id, size_id, commodity_name, color, guarantee, profif_ratio, active, long_descriptions, without_checking_warehouse, series_id, parent_id, attributes, parent_attributes, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, rate_bl)
    SELECT userid, 'Swissly - Aid mubarek', '', 0, tax, tax2, 'Carton', 3, 'PF-021', NULL, 11, '', '', NULL, sub_group, commodity_type, 1, origin, color_id, style_id, model_id, size_id, 'Swissly - Aid mubarek', color, guarantee, profif_ratio, 1, NULL, without_checking_warehouse, series_id, 0, NULL, NULL, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, 0 FROM tblitems WHERE id = 146 AND NOT EXISTS (SELECT 1 FROM (SELECT commodity_code FROM tblitems) x WHERE x.commodity_code = 'PF-021');
INSERT INTO tblitems (userid, description, long_description, rate, tax, tax2, unit, group_id, commodity_code, commodity_barcode, unit_id, sku_code, sku_name, purchase_price, sub_group, commodity_type, warehouse_id, origin, color_id, style_id, model_id, size_id, commodity_name, color, guarantee, profif_ratio, active, long_descriptions, without_checking_warehouse, series_id, parent_id, attributes, parent_attributes, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, rate_bl)
    SELECT userid, 'Baguette a relier', '', 0, tax, tax2, 'pcs', 6, 'FB-072', NULL, 5, '', '', NULL, sub_group, commodity_type, 1, origin, color_id, style_id, model_id, size_id, 'Baguette a relier', color, guarantee, profif_ratio, 1, NULL, without_checking_warehouse, series_id, 0, NULL, NULL, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, 0 FROM tblitems WHERE id = 233 AND NOT EXISTS (SELECT 1 FROM (SELECT commodity_code FROM tblitems) x WHERE x.commodity_code = 'FB-072');
INSERT INTO tblitems (userid, description, long_description, rate, tax, tax2, unit, group_id, commodity_code, commodity_barcode, unit_id, sku_code, sku_name, purchase_price, sub_group, commodity_type, warehouse_id, origin, color_id, style_id, model_id, size_id, commodity_name, color, guarantee, profif_ratio, active, long_descriptions, without_checking_warehouse, series_id, parent_id, attributes, parent_attributes, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, rate_bl)
    SELECT userid, 'CD Vierge', '', 0, tax, tax2, 'pcs', 6, 'FB-073', NULL, 5, '', '', NULL, sub_group, commodity_type, 1, origin, color_id, style_id, model_id, size_id, 'CD Vierge', color, guarantee, profif_ratio, 1, NULL, without_checking_warehouse, series_id, 0, NULL, NULL, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, 0 FROM tblitems WHERE id = 233 AND NOT EXISTS (SELECT 1 FROM (SELECT commodity_code FROM tblitems) x WHERE x.commodity_code = 'FB-073');
INSERT INTO tblitems (userid, description, long_description, rate, tax, tax2, unit, group_id, commodity_code, commodity_barcode, unit_id, sku_code, sku_name, purchase_price, sub_group, commodity_type, warehouse_id, origin, color_id, style_id, model_id, size_id, commodity_name, color, guarantee, profif_ratio, active, long_descriptions, without_checking_warehouse, series_id, parent_id, attributes, parent_attributes, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, rate_bl)
    SELECT userid, 'Cahier de matières 5 en 1 / 250 pages', '', 0, tax, tax2, 'pcs', 6, 'FB-074', NULL, 5, '', '', NULL, sub_group, commodity_type, 1, origin, color_id, style_id, model_id, size_id, 'Cahier de matières 5 en 1 / 250 pages', color, guarantee, profif_ratio, 1, NULL, without_checking_warehouse, series_id, 0, NULL, NULL, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, 0 FROM tblitems WHERE id = 233 AND NOT EXISTS (SELECT 1 FROM (SELECT commodity_code FROM tblitems) x WHERE x.commodity_code = 'FB-074');
INSERT INTO tblitems (userid, description, long_description, rate, tax, tax2, unit, group_id, commodity_code, commodity_barcode, unit_id, sku_code, sku_name, purchase_price, sub_group, commodity_type, warehouse_id, origin, color_id, style_id, model_id, size_id, commodity_name, color, guarantee, profif_ratio, active, long_descriptions, without_checking_warehouse, series_id, parent_id, attributes, parent_attributes, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, rate_bl)
    SELECT userid, 'Câble réseau', '', 0, tax, tax2, 'pcs', 6, 'FB-075', NULL, 5, '', '', NULL, sub_group, commodity_type, 1, origin, color_id, style_id, model_id, size_id, 'Câble réseau', color, guarantee, profif_ratio, 1, NULL, without_checking_warehouse, series_id, 0, NULL, NULL, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, 0 FROM tblitems WHERE id = 233 AND NOT EXISTS (SELECT 1 FROM (SELECT commodity_code FROM tblitems) x WHERE x.commodity_code = 'FB-075');
INSERT INTO tblitems (userid, description, long_description, rate, tax, tax2, unit, group_id, commodity_code, commodity_barcode, unit_id, sku_code, sku_name, purchase_price, sub_group, commodity_type, warehouse_id, origin, color_id, style_id, model_id, size_id, commodity_name, color, guarantee, profif_ratio, active, long_descriptions, without_checking_warehouse, series_id, parent_id, attributes, parent_attributes, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, rate_bl)
    SELECT userid, 'Clavier + souris bluetooth', '', 0, tax, tax2, 'pcs', 6, 'FB-076', NULL, 5, '', '', NULL, sub_group, commodity_type, 1, origin, color_id, style_id, model_id, size_id, 'Clavier + souris bluetooth', color, guarantee, profif_ratio, 1, NULL, without_checking_warehouse, series_id, 0, NULL, NULL, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, 0 FROM tblitems WHERE id = 233 AND NOT EXISTS (SELECT 1 FROM (SELECT commodity_code FROM tblitems) x WHERE x.commodity_code = 'FB-076');
INSERT INTO tblitems (userid, description, long_description, rate, tax, tax2, unit, group_id, commodity_code, commodity_barcode, unit_id, sku_code, sku_name, purchase_price, sub_group, commodity_type, warehouse_id, origin, color_id, style_id, model_id, size_id, commodity_name, color, guarantee, profif_ratio, active, long_descriptions, without_checking_warehouse, series_id, parent_id, attributes, parent_attributes, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, rate_bl)
    SELECT userid, 'Parapheur 12 v', '', 0, tax, tax2, 'pcs', 6, 'FB-077', NULL, 5, '', '', NULL, sub_group, commodity_type, 1, origin, color_id, style_id, model_id, size_id, 'Parapheur 12 v', color, guarantee, profif_ratio, 1, NULL, without_checking_warehouse, series_id, 0, NULL, NULL, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, 0 FROM tblitems WHERE id = 233 AND NOT EXISTS (SELECT 1 FROM (SELECT commodity_code FROM tblitems) x WHERE x.commodity_code = 'FB-077');
INSERT INTO tblitems (userid, description, long_description, rate, tax, tax2, unit, group_id, commodity_code, commodity_barcode, unit_id, sku_code, sku_name, purchase_price, sub_group, commodity_type, warehouse_id, origin, color_id, style_id, model_id, size_id, commodity_name, color, guarantee, profif_ratio, active, long_descriptions, without_checking_warehouse, series_id, parent_id, attributes, parent_attributes, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, rate_bl)
    SELECT userid, 'Registre 04 mains hilal', '', 0, tax, tax2, 'pcs', 6, 'FB-078', NULL, 5, '', '', NULL, sub_group, commodity_type, 1, origin, color_id, style_id, model_id, size_id, 'Registre 04 mains hilal', color, guarantee, profif_ratio, 1, NULL, without_checking_warehouse, series_id, 0, NULL, NULL, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, 0 FROM tblitems WHERE id = 233 AND NOT EXISTS (SELECT 1 FROM (SELECT commodity_code FROM tblitems) x WHERE x.commodity_code = 'FB-078');
INSERT INTO tblitems (userid, description, long_description, rate, tax, tax2, unit, group_id, commodity_code, commodity_barcode, unit_id, sku_code, sku_name, purchase_price, sub_group, commodity_type, warehouse_id, origin, color_id, style_id, model_id, size_id, commodity_name, color, guarantee, profif_ratio, active, long_descriptions, without_checking_warehouse, series_id, parent_id, attributes, parent_attributes, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, rate_bl)
    SELECT userid, 'Rubans transfert domino 33x600', '', 0, tax, tax2, 'pcs', 6, 'FB-079', NULL, 5, '', '', NULL, sub_group, commodity_type, 1, origin, color_id, style_id, model_id, size_id, 'Rubans transfert domino 33x600', color, guarantee, profif_ratio, 1, NULL, without_checking_warehouse, series_id, 0, NULL, NULL, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, 0 FROM tblitems WHERE id = 233 AND NOT EXISTS (SELECT 1 FROM (SELECT commodity_code FROM tblitems) x WHERE x.commodity_code = 'FB-079');
INSERT INTO tblitems (userid, description, long_description, rate, tax, tax2, unit, group_id, commodity_code, commodity_barcode, unit_id, sku_code, sku_name, purchase_price, sub_group, commodity_type, warehouse_id, origin, color_id, style_id, model_id, size_id, commodity_name, color, guarantee, profif_ratio, active, long_descriptions, without_checking_warehouse, series_id, parent_id, attributes, parent_attributes, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, rate_bl)
    SELECT userid, 'Tapis souris', '', 0, tax, tax2, 'pcs', 6, 'FB-080', NULL, 5, '', '', NULL, sub_group, commodity_type, 1, origin, color_id, style_id, model_id, size_id, 'Tapis souris', color, guarantee, profif_ratio, 1, NULL, without_checking_warehouse, series_id, 0, NULL, NULL, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, 0 FROM tblitems WHERE id = 233 AND NOT EXISTS (SELECT 1 FROM (SELECT commodity_code FROM tblitems) x WHERE x.commodity_code = 'FB-080');
INSERT INTO tblitems (userid, description, long_description, rate, tax, tax2, unit, group_id, commodity_code, commodity_barcode, unit_id, sku_code, sku_name, purchase_price, sub_group, commodity_type, warehouse_id, origin, color_id, style_id, model_id, size_id, commodity_name, color, guarantee, profif_ratio, active, long_descriptions, without_checking_warehouse, series_id, parent_id, attributes, parent_attributes, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, rate_bl)
    SELECT userid, 'Produit anti souris', '', 0, tax, tax2, 'pcs', 5, 'DRG-052', NULL, 5, '', '', NULL, sub_group, commodity_type, 1, origin, color_id, style_id, model_id, size_id, 'Produit anti souris', color, guarantee, profif_ratio, 1, NULL, without_checking_warehouse, series_id, 0, NULL, NULL, can_be_sold, can_be_purchased, can_be_manufacturing, can_be_inventory, 0 FROM tblitems WHERE id = 170 AND NOT EXISTS (SELECT 1 FROM (SELECT commodity_code FROM tblitems) x WHERE x.commodity_code = 'DRG-052');

-- -----------------------------------------------------------------------------
-- 5. Dépôt unique : Dépot 1
-- -----------------------------------------------------------------------------
UPDATE tblitems SET warehouse_id = @warehouse;
UPDATE tblwarehouse SET display = 0 WHERE warehouse_id <> @warehouse;
UPDATE tblwarehouse SET display = 1 WHERE warehouse_id = @warehouse;
UPDATE tbloptions SET value = @warehouse WHERE name = 'wh_default_warehouse_id';

-- -----------------------------------------------------------------------------
-- 6. Stock final au 30/11/2026 (stock d'ouverture du Dépot 1)
-- -----------------------------------------------------------------------------
DROP TEMPORARY TABLE IF EXISTS voila_stock_20261130;
CREATE TEMPORARY TABLE voila_stock_20261130 (
    commodity_code VARCHAR(100) NOT NULL,
    quantity DECIMAL(15,2) NOT NULL,
    source VARCHAR(10) NOT NULL,
    label VARCHAR(255) NOT NULL
) DEFAULT CHARSET = utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO voila_stock_20261130 (commodity_code, quantity, source, label) VALUES
    ('FB-001', 0.00, 'FB', 'Agrafeuse de bureau'),
    ('FB-002', 0.00, 'FB', 'Anti verus kaspersky'),
    ('FB-003', 3.00, 'FB', 'Album tarif protège document'),
    ('FB-072', 100.00, 'FB', 'Baguette a relier'),
    ('FB-004', 15.00, 'FB', 'Bloc Note A4'),
    ('FB-005', 4.00, 'FB', 'Bloc Note A5'),
    ('FB-006', 9.00, 'FB', 'boite agrafe 24/6'),
    ('FB-007', 0.00, 'FB', 'Boite archive carton / p'),
    ('FB-008', 0.00, 'FB', 'Boite archive carton / G'),
    ('FB-009', 16.00, 'FB', 'Boite archive  en plastique'),
    ('FB-010', 1.00, 'FB', 'ciseau de bureau'),
    ('FB-011', 0.00, 'FB', 'Calculatrice'),
    ('FB-012', 2.00, 'FB', 'Classeur chrono A levier en carton'),
    ('FB-013', 13.00, 'FB', 'Classeur chrono A levier en pvc'),
    ('FB-014', 13.00, 'FB', 'Classeur personalisable blanc A4'),
    ('FB-015', 0.00, 'FB', 'Contacta notes neon 4 couleurs'),
    ('FB-016', 7.00, 'FB', 'Crayons'),
    ('FB-017', 145.00, 'FB', 'Chemise dossier hillal 100f'),
    ('FB-073', 38.00, 'FB', 'CD Vierge'),
    ('FB-018', 0.00, 'FB', 'Pochette CD'),
    ('FB-019', 0.00, 'FB', 'Corbeille a papier'),
    ('FB-020', 1.00, 'FB', 'cable alimentation'),
    ('FB-021', 1.00, 'FB', 'cable vga'),
    ('FB-022', 0.00, 'FB', 'clip board A4'),
    ('FB-023', 0.00, 'FB', 'chargeur'),
    ('FB-024', 0.00, 'FB', 'cle wifi usb'),
    ('FB-074', 0.00, 'FB', 'cahier de matieres 5 en 1 / 250 page'),
    ('FB-075', 3.00, 'FB', 'cable réseau'),
    ('FB-076', 1.00, 'FB', 'clavie + souris bleutouth'),
    ('FB-025', 0.00, 'FB', 'devidoire scotch'),
    ('FB-026', 0.00, 'FB', 'Etiquete magique papillons ailes 3D HERMA 6034'),
    ('FB-027', 50.00, 'FB', 'Envlope A4'),
    ('FB-028', 0.00, 'FB', 'Flach disk 32 g'),
    ('FB-029', 4.00, 'FB', 'Gomme maped mini'),
    ('FB-030', 15.00, 'FB', 'Marqeur tableau blanc Bleu'),
    ('FB-031', 12.00, 'FB', 'Marqeur tableau blanc Noir'),
    ('FB-032', 15.00, 'FB', 'Marqeur tableau vert'),
    ('FB-033', 12.00, 'FB', 'Marqeur tableau rouge'),
    ('FB-034', 0.00, 'FB', 'Notes adhesives 05 couloure stick-it'),
    ('FB-077', 0.00, 'FB', 'parapheur 12 v tah'),
    ('FB-035', 0.00, 'FB', 'pile CR 2032 / 3V lithium'),
    ('FB-036', 0.00, 'FB', 'piles LR44 / 1,5 V'),
    ('FB-037', 10.00, 'FB', 'piles R03 / 1,5 v'),
    ('FB-038', 9.00, 'FB', 'piles R6 / 1,5 v'),
    ('FB-039', 0.00, 'FB', 'Pochette transparente A4'),
    ('FB-040', 0.00, 'FB', 'port stylo metalique'),
    ('FB-041', 0.00, 'FB', 'perforatrice de bureau'),
    ('FB-042', 0.00, 'FB', 'Port bloc croke'),
    ('FB-043', 0.00, 'FB', 'porte trombones'),
    ('FB-044', 0.00, 'FB', 'porte papier couleur en bois'),
    ('FB-045', 0.00, 'FB', 'prise tripelette'),
    ('FB-046', 0.00, 'FB', 'papier couleur - vert'),
    ('FB-047', 0.00, 'FB', 'papier couleur - jaune'),
    ('FB-048', 27.00, 'FB', 'Rame de papier'),
    ('FB-049', 27.00, 'FB', 'Recharge cartouche d''encre noir'),
    ('FB-050', 26.00, 'FB', 'Recharge marqueur tableau Bleu'),
    ('FB-051', 3.00, 'FB', 'Regle 30 cm'),
    ('FB-052', 0.00, 'FB', 'Registre 17*22 excelles'),
    ('FB-078', 0.00, 'FB', 'Registre 04 mains hilal'),
    ('FB-053', 0.00, 'FB', 'Rouleau etiquette adhesive galaxi'),
    ('FB-079', 248.00, 'FB', 'Rubans transfert domino 33x600'),
    ('FB-054', 3.00, 'FB', 'scotch'),
    ('FB-055', 150.00, 'FB', 'sous chemise hilal'),
    ('FB-056', 55.00, 'FB', 'stylo a bille montex  x7 soft bleu'),
    ('FB-057', 43.00, 'FB', 'stylo a bille montex  x7 soft noir'),
    ('FB-058', 24.00, 'FB', 'stylo correcteur bureau'),
    ('FB-059', 12.00, 'FB', 'stylos surligneurs ( fluerosent ) 04 Couleurs'),
    ('FB-060', 40.00, 'FB', 'stylo rouge'),
    ('FB-061', 0.00, 'FB', 'Surligneur pchette de 4 couleurs'),
    ('FB-062', 0.00, 'FB', 'sous chemise pliante'),
    ('FB-063', 1.00, 'FB', 'Souris sans fil'),
    ('FB-064', 0.00, 'FB', 'Toner  Noir'),
    ('FB-065', 0.00, 'FB', 'Toner Couleurs'),
    ('FB-066', 2.00, 'FB', 'tonner brother - DCP 1512'),
    ('FB-067', 3.00, 'FB', 'Trombone'),
    ('FB-068', 0.00, 'FB', 'Trieur metalique 2 etage'),
    ('FB-069', 0.00, 'FB', 'Trieur papier pvc'),
    ('FB-070', 0.00, 'FB', 'Taille crayon metalique'),
    ('FB-080', 0.00, 'FB', 'Tapis souris'),
    ('FB-071', 1.00, 'FB', 'OTE agraf'),
    ('MP-001', 1125.00, 'SF', 'Acide citrique'),
    ('MP-002', 50.00, 'SF', 'Arome caramel'),
    ('MP-079', 25.00, 'SF', 'Arome Banane'),
    ('MP-003', 25.00, 'SF', 'Arome Chocolate'),
    ('MP-004', 0.00, 'SF', 'Arome citron'),
    ('MP-005', 75.00, 'SF', 'Arome fraise'),
    ('MP-006', 0.00, 'SF', 'Arome orange'),
    ('MP-007', 50.00, 'SF', 'Arome noisette'),
    ('MP-008', 100.00, 'SF', 'Arome vanille  ( poudre )'),
    ('MP-009', 75.00, 'SF', 'Arome vanille ( liquide )'),
    ('MP-010', 50.00, 'SF', 'Arome abricot'),
    ('MP-011', 5.00, 'SF', 'Arome fromboise'),
    ('MP-012', 0.00, 'SF', 'Arome grenadine'),
    ('MP-013', 75.00, 'SF', 'Amidon modifie'),
    ('MP-014', 225.00, 'SF', 'Benzoate De Sodium Platforme'),
    ('MP-015', 375.00, 'SF', 'Bicarbonate D’ammonium'),
    ('MP-016', 1075.00, 'SF', 'Bicarbonate De Sodium'),
    ('MP-017', 250.00, 'SF', 'Brix Lacta carginan'),
    ('MP-018', 0.00, 'SF', 'Beta carotene'),
    ('MP-019', 1825.00, 'SF', 'Cacao'),
    ('MP-080', 2800.00, 'SF', 'Cacao Barry Callebaut'),
    ('MP-020', 2000.00, 'SF', 'Cacao naturel'),
    ('MP-021', 200.00, 'SF', 'Cake Gel'),
    ('EMB-001', 12600.00, 'SF', 'Carton choco more Chocolate 36 p'),
    ('EMB-002', 4040.00, 'SF', 'Carton choco more  Caramel 36 p'),
    ('EMB-003', 15110.00, 'SF', 'Carton choco more  Vanille 36 p'),
    ('EMB-004', 0.00, 'SF', 'Carton choco more  Fraise 36 p'),
    ('EMB-005', 20411.00, 'SF', 'Carton choco more  Orange 36 p'),
    ('EMB-006', 44390.00, 'SF', 'Carton choco more Chocolate 24 p'),
    ('EMB-007', 7770.00, 'SF', 'Carton choco more  Caramel 24 p'),
    ('EMB-008', 10004.00, 'SF', 'Carton choco more  Vanille 24 p'),
    ('EMB-009', 18686.00, 'SF', 'Carton choco more  Fraise 24 p'),
    ('EMB-010', 3080.00, 'SF', 'Carton choco more  Orange 24 p'),
    ('EMB-058', 257.00, 'SF', 'Carton DOODIE  kids Noisette'),
    ('EMB-012', 2709.00, 'SF', 'Carton DOODIE  kids MILK'),
    ('EMB-013', 8776.00, 'SF', 'Carton DOODIE kids Banan'),
    ('EMB-014', 306450.00, 'SF', 'Carton Swissly - f  -   Chocolate ( INNER BOX )'),
    ('EMB-015', 14700.00, 'SF', 'Carton Swissly - f  -   Chocolate ( OUTER BOX )'),
    ('EMB_054', 12540.00, 'SF', 'Carton Swissly - f  -   Chocolate ( OUTER BOX ) 10 pcs'),
    ('EMB-016', 62034.00, 'SF', 'Carton Swissly - f  -   fraise ( INNER BOX )'),
    ('EMB-017', 11007.00, 'SF', 'Carton Swissly - f  -   fraise ( OUTER BOX )'),
    ('EMB_055', 6543.00, 'SF', 'Carton Swissly - f  -   fraise  ( OUTER  BOX ) 10 pcs'),
    ('EMB-057', 7778.00, 'SF', 'Carton Swissly - f  -   abricot  ( OUTER  BOX ) 10 pcs'),
    ('EMB_053', 81950.00, 'SF', 'Carton Swissly - f  -   abricot ( INNER  BOX )'),
    ('EMB-018', 337675.00, 'SF', 'Carton Swissly - f  -  multi pack Chocolate ( INNER BOX )'),
    ('EMB-019', 20690.00, 'SF', 'Carton Swissly - f  -  multi pack Chocolate ( OUTER BOX )'),
    ('EMB-020', 183410.00, 'SF', 'Carton Swissly - f  -  multi pack Vanille ( INNER BOX )'),
    ('EMB-021', 11170.00, 'SF', 'Carton Swissly - f  -  multi pack Vanille ( OUTER BOX )'),
    ('EMB-022', 0.00, 'SF', 'Carton Swissly - f  -  Aid mubarek ( INNER BOX )'),
    ('EMB-023', 160.00, 'SF', 'Carton Swissly - f  -  Aid mubarek ( OUTER BOX )'),
    ('EMB-024', 10000.00, 'SF', 'Carton Swissly Chocolate'),
    ('EMB-025', 7000.00, 'SF', 'Carton  Swissly Vanille'),
    ('MP-022', 100.00, 'SF', 'CMC  ( Carboxyl méthyl  cellulose )'),
    ('EMB-026', 1067.00, 'SF', 'Coiffe'),
    ('MP-023', 30.00, 'SF', 'Colorant  caramel'),
    ('MP-024', 10.00, 'SF', 'Colorant  orange poudre'),
    ('MP-025', 5.00, 'SF', 'Colorant  rouge'),
    ('MP-026', 0.00, 'SF', 'Colorant bleu'),
    ('EMB-027', 5241.00, 'SF', 'Cornière'),
    ('MP-027', 690.00, 'SF', 'Concentre jus de citron'),
    ('MP-028', 0.00, 'SF', 'Citrate trisodique'),
    ('MP-029', 0.00, 'SF', 'Créme caramel'),
    ('MP-030', 0.00, 'SF', 'Créme fraise'),
    ('MP-031', 0.00, 'SF', 'Créme chocolate'),
    ('MP-032', 2100.00, 'SF', 'Dextrose'),
    ('MP-033', 16500.00, 'SF', 'Farine el baraka'),
    ('EMB-028', 3300.29, 'SF', 'Film étirable'),
    ('EMB-029', 3336.00, 'SF', 'Film OPP choco more Chocolate ( hot seal )'),
    ('EMB-030', 4623.34, 'SF', 'Film OPP choco more  Vanille ( hot seal )'),
    ('EMB-031', 168.00, 'SF', 'Film OPP choco more  Caramel  ( hot seal )'),
    ('EMB-032', 1329.98, 'SF', 'Film OPP choco more  Orange ( hot seal )'),
    ('EMB-033', 806.74, 'SF', 'Film OPP choco more  Fraise  ( hot seal )'),
    ('EMB-034', 60.35, 'SF', 'Film OPP choco more Chocolate ( cold seal )'),
    ('EMB-035', 614.88, 'SF', 'Film OPP choco more  Vanille  ( cold seal )'),
    ('EMB-036', 822.44, 'SF', 'Film OPP choco more  Caramel  ( cold seal )'),
    ('EMB-037', 1103.76, 'SF', 'Film OPP choco more  Orange  ( cold seal )'),
    ('EMB-038', 2464.90, 'SF', 'Film OPP choco more  Fraise  ( cold seal )'),
    ('EMB-039', 1051.06, 'SF', 'Film opp DOODI Banan'),
    ('EMB-059', 1183.84, 'SF', 'Film opp DOODI Noisette'),
    ('EMB-041', 1270.11, 'SF', 'Film opp DOODI MILK'),
    ('EMB-042', 5362.00, 'SF', 'Film OPP Swissly Chocolate ( Ancienne )'),
    ('EMB-043', 3920.00, 'SF', 'Film OPP Swissly Vanille ( Ancienne )'),
    ('EMB-044', 3176.00, 'SF', 'Film OPP Swissly familly'),
    ('MP_078', 3170.42, 'SF', 'Gelée  Abricot'),
    ('MP-034', 0.00, 'SF', 'Gelée  Caramelle'),
    ('MP-035', 3810.80, 'SF', 'Gelée  Fraise'),
    ('MP-036', 1642.00, 'SF', 'Gelée  Orange'),
    ('MP-037', 1580.00, 'SF', 'Gelée Banane'),
    ('MP-038', 390.00, 'SF', 'Gelée vanille'),
    ('MP-039', 31500.00, 'SF', 'Glucose'),
    ('MP-040', 1960.00, 'SF', 'Gluten'),
    ('MP-041', 2160.00, 'SF', 'Glycérine'),
    ('MP-042', 100.00, 'SF', 'Gomme Xanthane DFOSEN'),
    ('MP-043', 0.00, 'SF', 'Graisse Végétal  24/26'),
    ('MP-044', 2000.00, 'SF', 'Graisse Végétal  35/37'),
    ('MP-045', 21860.00, 'SF', 'Graisse Végétal  38/40'),
    ('MP-046', 0.00, 'SF', 'Graisse végétal (102)'),
    ('MP-047', 380.00, 'SF', 'Graisse végétal (104)'),
    ('MP-048', 3000.00, 'SF', 'Huile de démoulage'),
    ('MP-049', 280.00, 'SF', 'Huile de table ( Elio )'),
    ('EMB-045', 11547.00, 'SF', 'Intercalaire'),
    ('MP-050', 193.20, 'SF', 'Jus de orange'),
    ('MP-051', 92.60, 'SF', 'Jus de pomme'),
    ('MP-052', 0.00, 'SF', 'Lactosérum'),
    ('MP-053', 2000.00, 'SF', 'Lécithine de Soja INTELCOEX'),
    ('EMB-046', 343439.00, 'SF', 'Les Barquette en Plastique'),
    ('MP-054', 80.00, 'SF', 'Miel de dates'),
    ('MP-055', 124.17, 'SF', 'Monoglycerides'),
    ('EMB-047', 139.00, 'SF', 'Palettes en Bois'),
    ('EMB-048', 60.00, 'SF', 'Palettes en plastic'),
    ('EMB-049', 0.00, 'SF', 'Papier sulfurisé 100 mm ( KDA )'),
    ('EMB-050', 70328.87, 'SF', 'Papier sulfurisé 100 mm ( italy )'),
    ('EMB-051', 2111.00, 'SF', 'Papier sulfurisé 120 mm ( Swissly )'),
    ('EMB-052', 2224.88, 'SF', 'papier sulfurisé 100 mm ( DOODIE )'),
    ('MP-056', 42.44, 'SF', 'Pate de noisettes'),
    ('MP-057', 0.00, 'SF', 'Pate de fromboise'),
    ('MP-058', 325.00, 'SF', 'Pectine'),
    ('MP-059', 25.00, 'SF', 'PGPR'),
    ('MP-060', 580.00, 'SF', 'Poudre de Lait 0 %'),
    ('MP-061', 0.00, 'SF', 'Poudre de Lait  1 %'),
    ('MP-062', 0.00, 'SF', 'Poudre de Lait  26 %'),
    ('PF-001', 1886.00, 'SF', 'Produit finis choco more Chocolate 36 p'),
    ('PF-002', 7144.00, 'SF', 'Produit finis choco more Vanille 36 p'),
    ('pf-004', 2248.00, 'SF', 'Produit finis choco more Caramel 36 p'),
    ('pf-005', 486.00, 'SF', 'Produit finis choco more Orange 36 p'),
    ('PF-003', 356.00, 'SF', 'Produit finis choco more fraise 36 p'),
    ('pf-007', 376.00, 'SF', 'Produit finis choco more Chocolate 24 p'),
    ('PF-008', 3368.00, 'SF', 'Produit finis choco more Vanille 24 p'),
    ('PF-010', 5382.00, 'SF', 'Produit finis choco more Caramel 24 p'),
    ('PF-011', 0.00, 'SF', 'Produit finis choco more Orange 24 p'),
    ('PF-009', 0.00, 'SF', 'Produit finis choco more fraise 24 p'),
    ('pf-013', 1533.00, 'SF', 'Produit finis Swissly Family Chocolate'),
    ('PF-014', 2281.00, 'SF', 'Produit finis Swissly Family Fraise'),
    ('PF_016', 5078.00, 'SF', 'Produit finis DOODIE  kids Noisette'),
    ('PF_017', 2704.00, 'SF', 'Produit finis DOODIE  kids MILK'),
    ('PF_018', 656.00, 'SF', 'Produit finis DOODIE kids BANAN'),
    ('PF-020', 2445.00, 'SF', 'Produit finis Swissly Family abricot'),
    ('PF-021', 0.00, 'SF', 'Produit finis Swissly Aid mubarek'),
    ('MP-063', 10750.00, 'SF', 'Propylène Glycol QUIMIDROGA'),
    ('MP-064', 207.00, 'SF', 'Puree de orange ( futs )'),
    ('MP-065', 0.00, 'SF', 'Puree de orange ( sac )'),
    ('MP-066', 70.00, 'SF', 'Puree de fraise'),
    ('MP-067', 134.90, 'SF', 'Puree de pomme'),
    ('MP-068', 18.98, 'SF', 'Puree de frtit de bois'),
    ('MP-069', 756.84, 'SF', 'Puree d’abricot'),
    ('MP-070', 1833.00, 'SF', 'Pulpe de fraise'),
    ('MP-071', 420.00, 'SF', 'Pulpe d’orange'),
    ('MP-072', 2200.00, 'SF', 'SAAP 28 pyrophost de soduime'),
    ('MP-073', 0.00, 'SF', 'Sel'),
    ('EMB-056', 24.00, 'SF', 'Sipore métallique'),
    ('MP-074', 500.00, 'SF', 'Sorbate de potasiume'),
    ('MP-075', 8700.00, 'SF', 'Sorbitol'),
    ('MP-076', 10000.00, 'SF', 'Sucre Cristallisé'),
    ('MP-077', 46.20, 'SF', 'Triple conventré orange'),
    ('DRG-001', 93.00, 'DPE', 'balais'),
    ('DRG-002', 12.00, 'DPE', 'balais " cantonnier "'),
    ('DRG-003', 33.00, 'DPE', 'blouse blanche - litmed -'),
    ('DRG-004', 4.00, 'DPE', 'blouse bleue - litmed -'),
    ('DRG-005', 4.00, 'DPE', 'brosse a dents'),
    ('DRG-006', 1800.00, 'DPE', 'charlotte Blue 20g  - litmed -'),
    ('DRG-007', 224.00, 'DPE', 'chiffons a table " viscose "'),
    ('DRG-008', 21.00, 'DPE', 'chifone microfibre ( 40x30)'),
    ('DRG-009', 18.00, 'DPE', 'chifone microfibre ( 40x60)'),
    ('DRG-010', 16.00, 'DPE', 'Chiffon de miroir'),
    ('DRG-011', 241.00, 'DPE', 'colles  p / mouches'),
    ('DRG-012', 10.00, 'DPE', 'colles  p / rats'),
    ('DRG-013', 38.00, 'DPE', 'déboucher " nassah "'),
    ('DRG-014', 27.00, 'DPE', 'décape  fourre " fors expresse "'),
    ('DRG-015', 16.00, 'DPE', 'dépoussiérant  " brilex "'),
    ('DRG-016', 15.00, 'DPE', 'désodorisants " ambi sens "'),
    ('DRG-017', 25.00, 'DPE', 'désodorisants " l''orage"'),
    ('DRG-018', 0.00, 'DPE', 'désodorisants " odorise "'),
    ('DRG-019', 53.00, 'DPE', 'esprit de sel " nasah "'),
    ('DRG-020', 7.00, 'DPE', 'flit " stop "'),
    ('DRG-021', 60.00, 'DPE', 'frottoirs'),
    ('DRG-022', 30.00, 'DPE', 'frottoirs 55 cm'),
    ('DRG-023', 5.00, 'DPE', 'gant  niviniyl  bleu /  L'),
    ('DRG-024', 139.00, 'DPE', 'gant d’examen latex / l - top gloves'),
    ('DRG-025', 113.00, 'DPE', 'gant d’examen latex / m - top gloves'),
    ('DRG-026', 12.00, 'DPE', 'gel main hydro alcoolique 1 l - microbiolab -'),
    ('DRG-027', 4.00, 'DPE', 'grattoir en plastique'),
    ('DRG-028', 170.00, 'DPE', 'isis vaisselle / en vrac ( local )'),
    ('DRG-029', 174.00, 'DPE', 'javel en vrac ( local )'),
    ('DRG-030', 12.00, 'DPE', 'javel Amir " gel "'),
    ('DRG-031', 0.00, 'DPE', 'javel Amir normal'),
    ('DRG-032', 3.00, 'DPE', 'jv  power'),
    ('DRG-033', 24.00, 'DPE', 'lave glace Amir'),
    ('DRG-034', 185.00, 'DPE', 'lavette carres " royal "'),
    ('DRG-035', 673.00, 'DPE', 'lavette métallique " fahla "'),
    ('DRG-036', 0.00, 'DPE', 'les spots  LED 36 w'),
    ('DRG-037', 0.00, 'DPE', 'liquid anti Fourmies'),
    ('DRG-038', 24.00, 'DPE', 'liquide anti cafard'),
    ('DRG-039', 64.00, 'DPE', 'manches'),
    ('DRG-040', 2300.00, 'DPE', 'masque medical ( bavete )'),
    ('DRG-041', 38.00, 'DPE', 'nadaf  " nasah "'),
    ('DRG-042', 10.00, 'DPE', 'pelle en plastique +  brosse'),
    ('DRG-043', 20.00, 'DPE', 'poudre anti insecte'),
    ('DRG-052', 35.00, 'DPE', 'produit anti souri'),
    ('DRG-044', 577.00, 'DPE', 'sac  poubelles'),
    ('DRG-045', 190.00, 'DPE', 'sanibon en vrac ( local )'),
    ('DRG-046', 53.00, 'DPE', 'sanibon Amir'),
    ('DRG-047', 111.00, 'DPE', 'scotch d''emballage'),
    ('DRG-048', 139.00, 'DPE', 'serpiere de parterre " Bejaia "'),
    ('DRG-049', 48.00, 'DPE', 'Stick parfumé avec support .'),
    ('DRG-050', 193.00, 'DPE', 'toile série  joutable'),
    ('DRG-051', 0.00, 'DPE', 'tube Néaut LED');

-- quantités en stock (les articles absents des inventaires restent à 0)
INSERT INTO tblinventory_manage (warehouse_id, commodity_id, inventory_number, date_manufacture, expiry_date, lot_number)
SELECT @warehouse, i.id, TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM CAST(s.quantity AS CHAR))), NULL, NULL, ''
FROM voila_stock_20261130 s
INNER JOIN tblitems i ON i.commodity_code = s.commodity_code COLLATE utf8mb4_unicode_ci
WHERE s.quantity > 0;

-- historique : une ligne « stock d'ouverture » par article (visible dans l'historique et les rapports)
INSERT INTO tblgoods_transaction_detail (goods_receipt_id, goods_id, old_quantity, quantity, date_add, commodity_id, warehouse_id, note, status, purchase_price, price, expiry_date, lot_number, from_stock_name, to_stock_name)
SELECT 0, 0, 0, TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM CAST(s.quantity AS CHAR))), @stock_date, i.id, @warehouse, 'Stock final au 30/11/2026', 1, IFNULL(i.purchase_price, 0), i.rate, NULL, '', NULL, NULL
FROM voila_stock_20261130 s
INNER JOIN tblitems i ON i.commodity_code = s.commodity_code COLLATE utf8mb4_unicode_ci
WHERE s.quantity > 0;

COMMIT;

-- identifiants internes repartant de 1 (tables vidées)
ALTER TABLE tblgoods_receipt AUTO_INCREMENT = 1;
ALTER TABLE tblgoods_receipt_detail AUTO_INCREMENT = 1;
ALTER TABLE tblgoods_delivery AUTO_INCREMENT = 1;
ALTER TABLE tblgoods_delivery_detail AUTO_INCREMENT = 1;
ALTER TABLE tblinternal_delivery_note AUTO_INCREMENT = 1;
ALTER TABLE tblinternal_delivery_note_detail AUTO_INCREMENT = 1;
ALTER TABLE tblwh_loss_adjustment AUTO_INCREMENT = 1;
ALTER TABLE tblwh_loss_adjustment_detail AUTO_INCREMENT = 1;
ALTER TABLE tblwh_activity_log AUTO_INCREMENT = 1;
ALTER TABLE tblwh_goods_delivery_activity_log AUTO_INCREMENT = 1;

-- -----------------------------------------------------------------------------
-- Contrôles (doivent renvoyer : 0 ligne non trouvée, puis le total par groupe)
-- -----------------------------------------------------------------------------
SELECT s.source, s.commodity_code, s.label AS 'ligne non rattachée à un article'
FROM voila_stock_20261130 s
LEFT JOIN tblitems i ON i.commodity_code = s.commodity_code COLLATE utf8mb4_unicode_ci
WHERE i.id IS NULL;

SELECT g.name AS groupe, COUNT(m.id) AS articles_en_stock, SUM(m.inventory_number) AS quantite_totale
FROM tblinventory_manage m
INNER JOIN tblitems i ON i.id = m.commodity_id
LEFT JOIN tblitems_groups g ON g.id = i.group_id
GROUP BY g.name ORDER BY g.name;

DROP TEMPORARY TABLE IF EXISTS voila_stock_20261130;
