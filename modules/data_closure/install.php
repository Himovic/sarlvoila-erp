<?php

defined('BASEPATH') or exit('No direct script access allowed');

if (!$CI->db->table_exists(db_prefix() . 'data_closures')) {
    $CI->db->query('CREATE TABLE `' . db_prefix() . "data_closures` (
      `id` int(11) NOT NULL,
      `name` varchar(191) NOT NULL,
      `closure_type` varchar(50) NOT NULL,
      `rel_type` varchar(50) DEFAULT NULL,
      `rel_id` int(11) DEFAULT NULL,
      `date_from` date DEFAULT NULL,
      `date_to` date DEFAULT NULL,
      `start_at` datetime NOT NULL,
      `end_at` datetime NOT NULL,
      `reason` text DEFAULT NULL,
      `active` tinyint(1) NOT NULL DEFAULT '1',
      `created_by` int(11) NOT NULL,
      `created_at` datetime NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ';');

    $CI->db->query('ALTER TABLE `' . db_prefix() . 'data_closures`
      ADD PRIMARY KEY (`id`),
      ADD KEY `closure_lookup` (`active`, `closure_type`, `rel_type`, `rel_id`),
      ADD KEY `closure_dates` (`date_from`, `date_to`, `start_at`, `end_at`);');

    $CI->db->query('ALTER TABLE `' . db_prefix() . 'data_closures`
      MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;');
}
