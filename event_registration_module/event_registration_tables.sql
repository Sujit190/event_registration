-- Event Registration Module Database Tables
-- 
-- This file contains the SQL statements to create the custom database tables
-- for the Event Registration module.
--
-- Table: event_configuration
-- Stores event configuration details including registration dates, event dates,
-- event names, and categories.
--

CREATE TABLE IF NOT EXISTS `event_configuration` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `registration_start_date` varchar(20) NOT NULL COMMENT 'Event registration start date',
  `registration_end_date` varchar(20) NOT NULL COMMENT 'Event registration end date',
  `event_date` varchar(20) NOT NULL COMMENT 'Actual event date',
  `event_name` varchar(255) NOT NULL COMMENT 'Name of the event',
  `category` varchar(100) NOT NULL COMMENT 'Category of the event',
  `created` int(11) NOT NULL DEFAULT 0 COMMENT 'Timestamp when the event was created',
  PRIMARY KEY (`id`),
  KEY `category` (`category`),
  KEY `event_date` (`event_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Stores event configuration details';

--
-- Table: event_registration
-- Stores event registration details submitted by users including personal
-- information and event selections.
--

CREATE TABLE IF NOT EXISTS `event_registration` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(255) NOT NULL COMMENT 'Full name of the registrant',
  `email` varchar(255) NOT NULL COMMENT 'Email address of the registrant',
  `college_name` varchar(255) NOT NULL COMMENT 'College name of the registrant',
  `department` varchar(255) NOT NULL COMMENT 'Department of the registrant',
  `category` varchar(100) NOT NULL COMMENT 'Category of the event',
  `event_date` varchar(20) NOT NULL COMMENT 'Event date selected by registrant',
  `event_config_id` int(11) NOT NULL COMMENT 'Foreign key to event_configuration table',
  `created` int(11) NOT NULL DEFAULT 0 COMMENT 'Timestamp when the registration was created',
  PRIMARY KEY (`id`),
  UNIQUE KEY `email_event_date` (`email`, `event_date`),
  KEY `email` (`email`),
  KEY `event_date` (`event_date`),
  KEY `event_config_id` (`event_config_id`),
  CONSTRAINT `event_registration_ibfk_1` FOREIGN KEY (`event_config_id`) REFERENCES `event_configuration` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Stores event registration details';

--
-- Sample data for testing (optional)
-- Uncomment the following lines to insert sample data
--

-- INSERT INTO `event_configuration` (`registration_start_date`, `registration_end_date`, `event_date`, `event_name`, `category`, `created`) VALUES
-- ('2026-02-01', '2026-02-28', '2026-03-15', 'Introduction to AI', 'Online Workshop', UNIX_TIMESTAMP()),
-- ('2026-02-01', '2026-02-28', '2026-03-20', 'Web Development Bootcamp', 'One-day Workshop', UNIX_TIMESTAMP()),
-- ('2026-02-05', '2026-03-05', '2026-03-25', 'Tech Innovation Hackathon', 'Hackathon', UNIX_TIMESTAMP()),
-- ('2026-02-10', '2026-03-10', '2026-04-05', 'Cloud Computing Conference', 'Conference', UNIX_TIMESTAMP());
