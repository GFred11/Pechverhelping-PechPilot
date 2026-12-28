USE `pechverhelping`;

-- Hashes gegenereerd met PHP password_hash(..., PASSWORD_DEFAULT).
INSERT INTO `users`
  (`id`, `email`, `password_hash`, `role`, `first_name`, `last_name`, `phone`, `is_active`, `created_at`)
VALUES
  (1, 'admin@admin.com', '$2y$10$YGQJbS49kYMAztbgPMzjauV6PcYvMor5V3zPje5YKKkk8e2JprTvG', 'admin', 'Admin', 'PechPilot', '0470000001', 1, NOW()),
  (2, 'user@user.com', '$2y$10$uVmW3Nax3nnpRAUQ4tqOGeMQaMCYS5z47ygH.ZBkw4/zBE7NsdOuO', 'customer', 'Sam', 'Starter', '0470000002', 1, NOW()),
  (3, 'depanneur1@pechpilot.test', '$2y$10$6IQmg49NubhWTUuII9Uk4u/lK/aTlmE8ZSJ29p0c9DsVQ8G3XtAhC', 'employee', 'Daan', 'Depanneur', '0470000003', 1, NOW()),
  (4, 'depanneur2@pechpilot.test', '$2y$10$9UGOM2PVmCYKe2iMCQVXV..OexyukKi26mXq0k3ZmZlrs9qKf5MeS', 'employee', 'Emma', 'Depanneur', '0470000004', 1, NOW()),
  (5, 'klant1@pechpilot.test', '$2y$10$D3MQDeMV6B8pZ3ROcz3c6.LMS7sUA05RHQfjLG0TCmpjRX.SWgugy', 'customer', 'Noor', 'Eenoproep', '0470000005', 1, NOW()),
  (6, 'klant3@pechpilot.test', '$2y$10$8jJn5wsSSmbh23fUXuHAQ.B2I75rd1XR5wbXkioruXDj/hN8q2nJ.', 'customer', 'Milan', 'Drieoproepen', '0470000006', 1, NOW()),
  (7, 'klant4@pechpilot.test', '$2y$10$OH3.cwWOolTwljxP.jm2v.OD2byo1tFfbpquh5ATdbuAOVO1FBk5e', 'customer', 'Lou', 'Vieroproepen', '0470000007', 1, NOW()),
  (8, 'inactief@pechpilot.test', '$2y$10$WHq9WTMfAkZNf0y0a8NFw.b3oHPl2.YNkYX8zYmiZYla.fuc7xAEu', 'customer', 'Alex', 'Nietgeactiveerd', '0470000008', 0, NOW());

INSERT INTO `customer`
  (`id`, `fk_user_id`, `customer_no`, `street`, `house_no`, `city`, `postal_code`)
VALUES
  (1, 2, 'PP-0001', 'Kerkstraat', '10', 'Antwerpen', '2000'),
  (2, 5, 'PP-0002', 'Stationsstraat', '21', 'Mechelen', '2800'),
  (3, 6, 'PP-0003', 'Schoolstraat', '8', 'Leuven', '3000'),
  (4, 7, 'PP-0004', 'Parklaan', '14', 'Gent', '9000'),
  (5, 8, 'PP-0005', 'Dorpstraat', '3', 'Brugge', '8000');

INSERT INTO `employee`
  (`id`, `fk_user_id`, `employee_no`, `is_available`)
VALUES
  (1, 3, 'DP-001', 1),
  (2, 4, 'DP-002', 0);

INSERT INTO `vehicle`
  (`id`, `fk_customer_id`, `licence_plate`, `brand`, `model`, `year`, `fuel_type`, `vehicle_type`)
VALUES
  (1, 1, '1-ABC-101', 'Volvo', 'V40', 2019, 'diesel', 'hatchback'),
  (2, 2, '1-ABC-102', 'Volkswagen', 'Golf', 2020, 'gasoline', 'hatchback'),
  (3, 3, '1-ABC-103', 'Toyota', 'Corolla', 2021, 'gasoline', 'sedan'),
  (4, 4, '1-ABC-104', 'Renault', 'Clio', 2018, 'gasoline', 'hatchback');

INSERT INTO `subscription`
  (`id`, `fk_customer_id`, `status`, `start_date`, `end_date`, `paid_at`, `vat_rate`, `included_calls`)
VALUES
  (1, 1, 'active', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 335 DAY), NOW(), 21.00, 3),
  (2, 2, 'active', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 335 DAY), NOW(), 21.00, 3),
  (3, 3, 'active', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 335 DAY), NOW(), 21.00, 3),
  (4, 4, 'active', DATE_SUB(CURDATE(), INTERVAL 30 DAY), DATE_ADD(CURDATE(), INTERVAL 335 DAY), NOW(), 21.00, 3);

INSERT INTO `subscription_vehicle`
  (`id`, `fk_vehicle_id`, `fk_subscription_id`, `discount_rate`, `annual_price_excl_vat`)
VALUES
  (1, 1, 1, 0.00, 200.00),
  (2, 2, 2, 0.00, 200.00),
  (3, 3, 3, 0.00, 200.00),
  (4, 4, 4, 0.00, 200.00);

SET @year_start = STR_TO_DATE(
  CONCAT(YEAR(CURDATE()), '-01-01 09:00:00'),
  '%Y-%m-%d %H:%i:%s'
);

INSERT IGNORE INTO `assistance_call`
  (`id`, `fk_subscription_vehicle_id`, `fk_employee_id`, `status`, `requested_at`, `accepted_at`, `completed_at`,
   `breakdown_address`, `problem_description`, `call_no_in_year`, `extra_fee_incl_vat`, `resolution_type`)
VALUES
  (1, 2, 1, 'solved', DATE_ADD(@year_start, INTERVAL 0 DAY), DATE_ADD(@year_start, INTERVAL 1 HOUR), DATE_ADD(@year_start, INTERVAL 2 HOUR),
   'Stationsstraat 21, Mechelen', 'Lege batterij', 1, 0.00, 'repaired'),
  (2, 3, 1, 'solved', DATE_ADD(@year_start, INTERVAL 1 DAY), DATE_ADD(@year_start, INTERVAL 1 DAY) + INTERVAL 1 HOUR, DATE_ADD(@year_start, INTERVAL 1 DAY) + INTERVAL 2 HOUR,
   'Schoolstraat 8, Leuven', 'Lekke band', 1, 0.00, 'repaired'),
  (3, 3, 1, 'solved', DATE_ADD(@year_start, INTERVAL 2 DAY), DATE_ADD(@year_start, INTERVAL 2 DAY) + INTERVAL 1 HOUR, DATE_ADD(@year_start, INTERVAL 2 DAY) + INTERVAL 2 HOUR,
   'Schoolstraat 8, Leuven', 'Motor start niet', 2, 0.00, 'repaired'),
  (4, 3, 1, 'solved', DATE_ADD(@year_start, INTERVAL 3 DAY), DATE_ADD(@year_start, INTERVAL 3 DAY) + INTERVAL 1 HOUR, DATE_ADD(@year_start, INTERVAL 3 DAY) + INTERVAL 2 HOUR,
   'Schoolstraat 8, Leuven', 'Probleem met koppeling', 3, 0.00, 'repaired'),
  (5, 4, 1, 'solved', DATE_ADD(@year_start, INTERVAL 4 DAY), DATE_ADD(@year_start, INTERVAL 4 DAY) + INTERVAL 1 HOUR, DATE_ADD(@year_start, INTERVAL 4 DAY) + INTERVAL 2 HOUR,
   'Parklaan 14, Gent', 'Lege batterij', 1, 0.00, 'repaired'),
  (6, 4, 1, 'solved', DATE_ADD(@year_start, INTERVAL 5 DAY), DATE_ADD(@year_start, INTERVAL 5 DAY) + INTERVAL 1 HOUR, DATE_ADD(@year_start, INTERVAL 5 DAY) + INTERVAL 2 HOUR,
   'Parklaan 14, Gent', 'Lekke band', 2, 0.00, 'repaired'),
  (7, 4, 1, 'solved', DATE_ADD(@year_start, INTERVAL 6 DAY), DATE_ADD(@year_start, INTERVAL 6 DAY) + INTERVAL 1 HOUR, DATE_ADD(@year_start, INTERVAL 6 DAY) + INTERVAL 2 HOUR,
   'Parklaan 14, Gent', 'Motor start niet', 3, 0.00, 'repaired'),
  (8, 4, NULL, 'open', DATE_ADD(@year_start, INTERVAL 7 DAY), NULL, NULL,
   'Parklaan 14, Gent', 'Pech met de versnellingsbak', 4, 80.00, 'none'),
  (9, 2, 1, 'assigned', DATE_SUB(NOW(), INTERVAL 42 MINUTE), NULL, NULL,
   'Stationsstraat 21, Mechelen', 'Lege batterij', 1, 0.00, 'none'),
  (10, 3, 1, 'assigned', DATE_SUB(NOW(), INTERVAL 95 MINUTE), NULL, NULL,
   'Schoolstraat 8, Leuven', 'Lekke band', 2, 0.00, 'none');

-- Werknemer-accounts voor elk teamlid (wachtwoord voor allemaal: 123456).
-- Heb je de database al geïmporteerd? Voer dan enkel dit blok uit in phpMyAdmin (tabblad SQL).
INSERT INTO `users`
  (`id`, `email`, `password_hash`, `role`, `first_name`, `last_name`, `phone`, `is_active`, `created_at`)
VALUES
  (9, 'gfred11@gmail.com', '$2y$10$zEzGYS0i6lJThQG1Yp3I9ObQGI6yXIfF4ERQCZwX94Y9Wpa4S5uqO', 'employee', 'Godfred', 'PechPilot', '0470000009', 1, NOW()),
  (10, 'jaspxr07@gmail.com', '$2y$10$00qKpUw9.KVsXri2BwtA4O1iUHBHzV8vgKmWGSXCu/mynSnHwP8Ju', 'employee', 'Jasper', 'PechPilot', '0470000010', 1, NOW()),
  (11, 'victorcoremans@gmail.com', '$2y$10$h.P1cLOHPQTyowCNwdFo7.3RdS6sZHjkYlmHgsDYGwGPHUZqSCiM.', 'employee', 'Victor', 'PechPilot', '0470000011', 1, NOW()),
  (12, 'angelocrvll@gmail.com', '$2y$10$Rmqp..HYw2PTlPHRAUT4XuNhkjOb/p.j3HL8rLx.T7mb/AC/o3qQK', 'employee', 'Angelo', 'PechPilot', '0470000012', 1, NOW());

INSERT INTO `employee`
  (`id`, `fk_user_id`, `employee_no`, `is_available`)
VALUES
  (3, 9, 'DP-003', 1),
  (4, 10, 'DP-004', 1),
  (5, 11, 'DP-005', 1),
  (6, 12, 'DP-006', 1);
