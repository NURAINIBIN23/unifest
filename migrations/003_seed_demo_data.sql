-- =====================================================================
-- UniFest migration 003 – demo accounts, campus activities and posters
-- Branch : refactor-db-security (demo/test data)
-- Run AFTER 001 and 002, with database UniFest_db.
--
-- * Safe to run again: it first deletes every *@unifest.test account,
--   which (through ON DELETE CASCADE from migration 001) also removes the
--   demo events, registrations, feedback and notifications, then re-creates
--   them. Your own accounts and events are not touched.
-- * Event dates are relative to the day you run it (CURDATE() ± n days),
--   so "upcoming", "closed", "full" and "past" stay correct.
-- * Poster images are in assets/uploads/ (demo-*.jpg, event-*.jpg).
-- * Test password for all demo accounts: see CHANGES.txt.
-- =====================================================================

USE `UniFest_db`;

-- ---------------------------------------------------------------------
-- STEP 1  Add the Academic, Cultural and Volunteering categories
-- ---------------------------------------------------------------------
-- Existing values keep their order; new ones are appended (no data change).
-- includes/functions.php EVENT_TYPES lists the same values.
ALTER TABLE `events`
  MODIFY `type` ENUM('Workshop', 'Seminar', 'Competition', 'Festival', 'Sport', 'Course', 'Academic', 'Cultural', 'Volunteering') NOT NULL;

-- ---------------------------------------------------------------------
-- STEP 2  Remove previous demo data (makes the script re-runnable)
-- ---------------------------------------------------------------------
DELETE FROM `login_attempts` WHERE email LIKE '%@unifest.test';
DELETE FROM `users` WHERE email LIKE '%@unifest.test';

-- ---------------------------------------------------------------------
-- STEP 3  Demo accounts (bcrypt hashes from PHP password_hash())
--   admin@unifest.test      admin   -> sign in at admin_login.php
--   organizer@unifest.test  staff   (organises events)
--   student@unifest.test    student
--   public@unifest.test     public
--   amir / grace / ravi / daniel / aminah @unifest.test: extra participants
-- ---------------------------------------------------------------------
INSERT INTO users (category, name, email, phone, organization, interested_categories, password, role, status) VALUES
  ('Admin', 'Demo Admin', 'admin@unifest.test', '011-1000001', 'UniFest Secretariat', 'Workshop,Seminar,Academic', '$2y$10$azgnKPa6/GZwk0iGYjN.8.6isafXmIPctr5Gk4/w8f7oFDD5aAiOO', 'admin', 'active'),
  ('Staff', 'Demo Organizer', 'organizer@unifest.test', '011-1000002', 'Faculty of Computing & Informatics', 'Academic,Workshop,Course', '$2y$10$wDWF9Ufep8QHcwX49ij1t.EtOgCUuW1WLmCMo2WcM8PVecMvzm3My', 'staff', 'active'),
  ('Student', 'Demo Student', 'student@unifest.test', '011-1000003', 'Faculty of Computing & Informatics', 'Sport,Workshop,Cultural,Volunteering', '$2y$10$GUPcAWFv9s602kxE1xAFY.wUue9kD8ufpOt8LQjdqizU24o7L9JHu', 'student', 'active'),
  ('Public', 'Demo Public Visitor', 'public@unifest.test', '011-1000004', 'Kota Kinabalu Community', 'Cultural,Course,Sport', '$2y$10$Z0BpI5tnMAKVNQQRKGTzIeaHtdF3Pf04Machwe63DVkQSqw8vsnce', 'public', 'active'),
  ('Student', 'Amir Hakim bin Rosli', 'amir@unifest.test', '011-1000005', 'Faculty of Computing & Informatics', 'Academic,Sport,Workshop', '$2y$10$ztKx51UL3iP7Ca1VZKUXCeXAkHBHfHFM0DT8F11qBzblNn3aDgNdS', 'student', 'active'),
  ('Student', 'Grace Lim Mei Ling', 'grace@unifest.test', '011-1000006', 'Faculty of Business, Economics & Accountancy', 'Cultural,Workshop,Sport', '$2y$10$H1IDt092gBAeS1dWaRjQZe4FaNayzQtg0VuMMryU2YNOrQO9.DYtu', 'student', 'active'),
  ('Student', 'Ravi Kumar a/l Suresh', 'ravi@unifest.test', '011-1000007', 'Faculty of Engineering', 'Sport,Workshop,Competition', '$2y$10$/ECWUY2gQ9.U4DK0aswTMe5O6lSfKs9qkoHjwKLsEnhhTpE6tUzEy', 'student', 'active'),
  ('Staff', 'Daniel Jukim', 'daniel@unifest.test', '011-1000008', 'Sports & Recreation Centre', 'Sport,Volunteering,Course', '$2y$10$CbFaySFCY3MyE6ki/ln5seh.2zLES9wWSrm/KZE3U/7lgkHGy/2ya', 'staff', 'active'),
  ('Public', 'Siti Aminah Jaafar', 'aminah@unifest.test', '011-1000009', 'Persatuan Belia Sepanggar', 'Volunteering,Cultural,Seminar', '$2y$10$294pAbHjzvqB2B7uzG/RAeNOxH98e.wVR50Rrum0ZRHI//1U3xKc2', 'public', 'active');

-- ---------------------------------------------------------------------
-- STEP 4  Campus activities (dates relative to today)
-- ---------------------------------------------------------------------
-- FCI Final Year Project Showcase  [Academic]  Upcoming – open
INSERT INTO events (event_name, description, organizer_id, contact_person, contact_no, type, venue,
                    event_date, event_time, mode, registration_close_date, max_participants, fee,
                    remarks, poster, status, visibility)
SELECT 'FCI Final Year Project Showcase', 'Final-year Software Engineering, Network and Multimedia students present their projects to industry panels, lecturers and the public. Walk the poster gallery, try live demos and vote for the People''s Choice award.', u.id, 'Demo Organizer', '011-1000002', 'Academic', 'Dewan Kuliah Utama, Faculty of Computing & Informatics, UMS',
       (CURDATE() + INTERVAL 21 DAY), '09:00:00', 'Physical', (CURDATE() + INTERVAL 14 DAY), 150, 0.00,
       'Smart casual. Certificates for registered visitors.', 'demo-fyp-showcase.jpg', 'approved', 'public'
  FROM users u WHERE u.email = 'organizer@unifest.test';

-- Inter-Faculty Futsal Championship  [Sport]  Upcoming – FULL (4/4)
INSERT INTO events (event_name, description, organizer_id, contact_person, contact_no, type, venue,
                    event_date, event_time, mode, registration_close_date, max_participants, fee,
                    remarks, poster, status, visibility)
SELECT 'Inter-Faculty Futsal Championship', 'Knock-out futsal tournament between faculty teams. Registration is per team captain (max 4 teams for the group stage). Referees and first-aid team on site.', u.id, 'Daniel Jukim', '011-1000008', 'Sport', 'Futsal Court, UMS Sports Complex',
       (CURDATE() + INTERVAL 10 DAY), '16:00:00', 'Physical', (CURDATE() + INTERVAL 7 DAY), 4, 20.00,
       'Fee is per team. Bring your own jerseys.', 'demo-futsal-championship.jpg', 'approved', 'university'
  FROM users u WHERE u.email = 'daniel@unifest.test';

-- Borneo Cultural Night  [Cultural]  Upcoming – open (student-organised)
INSERT INTO events (event_name, description, organizer_id, contact_person, contact_no, type, venue,
                    event_date, event_time, mode, registration_close_date, max_participants, fee,
                    remarks, poster, status, visibility)
SELECT 'Borneo Cultural Night', 'An evening celebrating the cultures of Sabah and Sarawak: traditional dance, sompoton and sape music, a traditional costume parade and local food stalls run by student clubs.', u.id, 'Demo Student', '011-1000003', 'Cultural', 'Dewan Canselor, UMS',
       (CURDATE() + INTERVAL 28 DAY), '19:30:00', 'Physical', (CURDATE() + INTERVAL 21 DAY), 300, 10.00,
       'Organised by the student cultural club.', 'demo-borneo-cultural-night.jpg', 'approved', 'public'
  FROM users u WHERE u.email = 'student@unifest.test';

-- Tanjung Lipat Beach Clean-Up  [Volunteering]  Upcoming – open, closes soon
INSERT INTO events (event_name, description, organizer_id, contact_person, contact_no, type, venue,
                    event_date, event_time, mode, registration_close_date, max_participants, fee,
                    remarks, poster, status, visibility)
SELECT 'Tanjung Lipat Beach Clean-Up', 'Join volunteers from UMS and the community to clean up the shoreline. Gloves, bags and breakfast provided. Volunteer hours are recorded for the co-curriculum transcript.', u.id, 'Daniel Jukim', '011-1000008', 'Volunteering', 'Tanjung Lipat Beach, Kota Kinabalu',
       (CURDATE() + INTERVAL 6 DAY), '07:30:00', 'Physical', (CURDATE() + INTERVAL 4 DAY), 60, 0.00,
       'Wear covered shoes and a hat.', 'demo-beach-cleanup.jpg', 'approved', 'public'
  FROM users u WHERE u.email = 'daniel@unifest.test';

-- UI/UX Design Sprint Workshop  [Workshop]  Upcoming – registration CLOSED
INSERT INTO events (event_name, description, organizer_id, contact_person, contact_no, type, venue,
                    event_date, event_time, mode, registration_close_date, max_participants, fee,
                    remarks, poster, status, visibility)
SELECT 'UI/UX Design Sprint Workshop', 'A one-day design sprint: user interviews, wireframing and rapid prototyping in Figma, ending with usability testing of each team''s prototype.', u.id, 'Demo Organizer', '011-1000002', 'Workshop', 'Computer Lab 3, Faculty of Computing & Informatics',
       (CURDATE() + INTERVAL 5 DAY), '09:00:00', 'Hybrid', (CURDATE() - INTERVAL 1 DAY), 40, 0.00,
       'Bring a laptop. Online participants receive a meeting link.', 'demo-uiux-design-sprint.jpg', 'approved', 'university'
  FROM users u WHERE u.email = 'organizer@unifest.test';

-- Python for Data Analysis (Online Short Course)  [Course]  Upcoming – open, unlimited slots, paid
INSERT INTO events (event_name, description, organizer_id, contact_person, contact_no, type, venue,
                    event_date, event_time, mode, registration_close_date, max_participants, fee,
                    remarks, poster, status, visibility)
SELECT 'Python for Data Analysis (Online Short Course)', 'Four weekly evening sessions covering pandas, data cleaning and charts with matplotlib. Includes exercises with real campus datasets and a certificate of completion.', u.id, 'Demo Organizer', '011-1000002', 'Course', 'Online (Google Meet)',
       (CURDATE() + INTERVAL 35 DAY), '20:00:00', 'Online', (CURDATE() + INTERVAL 30 DAY), NULL, 50.00,
       'Sessions are recorded for registered participants.', 'demo-python-data-course.jpg', 'approved', 'public'
  FROM users u WHERE u.email = 'organizer@unifest.test';

-- Public Lecture: Ethics of Artificial Intelligence  [Seminar]  Past – completed, with feedback
INSERT INTO events (event_name, description, organizer_id, contact_person, contact_no, type, venue,
                    event_date, event_time, mode, registration_close_date, max_participants, fee,
                    remarks, poster, status, visibility)
SELECT 'Public Lecture: Ethics of Artificial Intelligence', 'A public lecture and panel discussion on fairness, privacy and accountability in AI systems, followed by an open Q&A session.', u.id, 'Demo Organizer', '011-1000002', 'Seminar', 'Library Auditorium, UMS',
       (CURDATE() - INTERVAL 14 DAY), '10:00:00', 'Physical', (CURDATE() - INTERVAL 16 DAY), 200, 0.00,
       '', 'demo-ai-ethics-lecture.jpg', 'approved', 'public'
  FROM users u WHERE u.email = 'organizer@unifest.test';

-- UMS Campus Fun Run 5K  [Sport]  Past – completed, with feedback
INSERT INTO events (event_name, description, organizer_id, contact_person, contact_no, type, venue,
                    event_date, event_time, mode, registration_close_date, max_participants, fee,
                    remarks, poster, status, visibility)
SELECT 'UMS Campus Fun Run 5K', 'A 5 km fun run around the UMS campus open to students, staff and the public. Finisher medals for all participants.', u.id, 'Daniel Jukim', '011-1000008', 'Sport', 'UMS Main Campus (start at Dataran Canselor)',
       (CURDATE() - INTERVAL 30 DAY), '06:30:00', 'Physical', (CURDATE() - INTERVAL 35 DAY), 500, 15.00,
       '', 'demo-campus-fun-run.jpg', 'approved', 'public'
  FROM users u WHERE u.email = 'daniel@unifest.test';

-- Hands-on Arduino IoT Workshop  [Workshop]  Past – completed, with feedback
INSERT INTO events (event_name, description, organizer_id, contact_person, contact_no, type, venue,
                    event_date, event_time, mode, registration_close_date, max_participants, fee,
                    remarks, poster, status, visibility)
SELECT 'Hands-on Arduino IoT Workshop', 'Build a small sensor node with an Arduino board: read temperature and humidity, then send the readings to an online dashboard.', u.id, 'Demo Organizer', '011-1000002', 'Workshop', 'IoT Lab, Faculty of Computing & Informatics',
       (CURDATE() - INTERVAL 7 DAY), '14:00:00', 'Physical', (CURDATE() - INTERVAL 10 DAY), 30, 0.00,
       'Kits provided; shared between two participants.', 'demo-arduino-iot-workshop.jpg', 'approved', 'university'
  FROM users u WHERE u.email = 'organizer@unifest.test';

-- Smart Campus Hackathon  [Competition]  PENDING approval (test Approve/Reject)
INSERT INTO events (event_name, description, organizer_id, contact_person, contact_no, type, venue,
                    event_date, event_time, mode, registration_close_date, max_participants, fee,
                    remarks, poster, status, visibility)
SELECT 'Smart Campus Hackathon', 'A 24-hour hackathon to build solutions for a smarter campus: parking, energy use, accessibility and student services. Teams of 3–5.', u.id, 'Demo Organizer', '011-1000002', 'Competition', 'Innovation Hub, Faculty of Computing & Informatics',
       (CURDATE() + INTERVAL 45 DAY), '08:00:00', 'Hybrid', (CURDATE() + INTERVAL 38 DAY), 100, 0.00,
       'Awaiting admin approval.', 'demo-smart-campus-hackathon.jpg', 'pending', 'university'
  FROM users u WHERE u.email = 'organizer@unifest.test';

-- ---------------------------------------------------------------------
-- STEP 5  Registrations (confirmed / attended / cancelled)
-- ---------------------------------------------------------------------
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 3 DAY), 'confirmed' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'student@unifest.test' AND e.event_name = 'FCI Final Year Project Showcase';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 2 DAY), 'confirmed' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'amir@unifest.test' AND e.event_name = 'FCI Final Year Project Showcase';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 1 DAY), 'confirmed' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'public@unifest.test' AND e.event_name = 'FCI Final Year Project Showcase';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 5 DAY), 'confirmed' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'student@unifest.test' AND e.event_name = 'Inter-Faculty Futsal Championship';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 5 DAY), 'confirmed' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'amir@unifest.test' AND e.event_name = 'Inter-Faculty Futsal Championship';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 4 DAY), 'confirmed' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'grace@unifest.test' AND e.event_name = 'Inter-Faculty Futsal Championship';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 3 DAY), 'confirmed' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'ravi@unifest.test' AND e.event_name = 'Inter-Faculty Futsal Championship';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 2 DAY), 'confirmed' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'grace@unifest.test' AND e.event_name = 'Borneo Cultural Night';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 2 DAY), 'confirmed' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'aminah@unifest.test' AND e.event_name = 'Borneo Cultural Night';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 1 DAY), 'confirmed' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'daniel@unifest.test' AND e.event_name = 'Borneo Cultural Night';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 2 DAY), 'confirmed' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'student@unifest.test' AND e.event_name = 'Tanjung Lipat Beach Clean-Up';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 1 DAY), 'confirmed' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'aminah@unifest.test' AND e.event_name = 'Tanjung Lipat Beach Clean-Up';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 6 DAY), 'confirmed' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'grace@unifest.test' AND e.event_name = 'UI/UX Design Sprint Workshop';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 5 DAY), 'confirmed' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'ravi@unifest.test' AND e.event_name = 'UI/UX Design Sprint Workshop';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 1 DAY), 'confirmed' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'public@unifest.test' AND e.event_name = 'Python for Data Analysis (Online Short Course)';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 1 DAY), 'confirmed' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'daniel@unifest.test' AND e.event_name = 'Python for Data Analysis (Online Short Course)';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 20 DAY), 'attended' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'student@unifest.test' AND e.event_name = 'Public Lecture: Ethics of Artificial Intelligence';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 19 DAY), 'attended' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'amir@unifest.test' AND e.event_name = 'Public Lecture: Ethics of Artificial Intelligence';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 18 DAY), 'attended' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'aminah@unifest.test' AND e.event_name = 'Public Lecture: Ethics of Artificial Intelligence';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 18 DAY), 'confirmed' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'grace@unifest.test' AND e.event_name = 'Public Lecture: Ethics of Artificial Intelligence';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 40 DAY), 'attended' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'student@unifest.test' AND e.event_name = 'UMS Campus Fun Run 5K';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 39 DAY), 'attended' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'ravi@unifest.test' AND e.event_name = 'UMS Campus Fun Run 5K';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 38 DAY), 'attended' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'public@unifest.test' AND e.event_name = 'UMS Campus Fun Run 5K';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 38 DAY), 'attended' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'daniel@unifest.test' AND e.event_name = 'UMS Campus Fun Run 5K';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 12 DAY), 'attended' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'amir@unifest.test' AND e.event_name = 'Hands-on Arduino IoT Workshop';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 12 DAY), 'attended' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'grace@unifest.test' AND e.event_name = 'Hands-on Arduino IoT Workshop';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 11 DAY), 'attended' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'ravi@unifest.test' AND e.event_name = 'Hands-on Arduino IoT Workshop';
INSERT INTO registrations (user_id, event_id, registration_date, status)
SELECT u.id, e.id, (NOW() - INTERVAL 2 DAY), 'cancelled' FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'aminah@unifest.test' AND e.event_name = 'Python for Data Analysis (Online Short Course)';

-- ---------------------------------------------------------------------
-- STEP 6  Feedback for the completed events (ratings 1–5)
-- ---------------------------------------------------------------------
INSERT INTO feedback (event_id, user_id, rating, comment, created_at)
SELECT e.id, u.id, 5, 'Very eye-opening panel. The Q&A was the best part.', (NOW() - INTERVAL 13 DAY) FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'student@unifest.test' AND e.event_name = 'Public Lecture: Ethics of Artificial Intelligence';
INSERT INTO feedback (event_id, user_id, rating, comment, created_at)
SELECT e.id, u.id, 4, 'Good examples, but the session ran 20 minutes over time.', (NOW() - INTERVAL 13 DAY) FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'amir@unifest.test' AND e.event_name = 'Public Lecture: Ethics of Artificial Intelligence';
INSERT INTO feedback (event_id, user_id, rating, comment, created_at)
SELECT e.id, u.id, 5, 'Clear explanations even for non-IT people. Please do more of these!', (NOW() - INTERVAL 12 DAY) FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'aminah@unifest.test' AND e.event_name = 'Public Lecture: Ethics of Artificial Intelligence';
INSERT INTO feedback (event_id, user_id, rating, comment, created_at)
SELECT e.id, u.id, 4, 'Fun route and well marshalled.', (NOW() - INTERVAL 29 DAY) FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'student@unifest.test' AND e.event_name = 'UMS Campus Fun Run 5K';
INSERT INTO feedback (event_id, user_id, rating, comment, created_at)
SELECT e.id, u.id, 3, 'Nice event but the start was delayed.', (NOW() - INTERVAL 29 DAY) FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'ravi@unifest.test' AND e.event_name = 'UMS Campus Fun Run 5K';
INSERT INTO feedback (event_id, user_id, rating, comment, created_at)
SELECT e.id, u.id, 5, 'Great turnout from staff and the community.', (NOW() - INTERVAL 28 DAY) FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'daniel@unifest.test' AND e.event_name = 'UMS Campus Fun Run 5K';
INSERT INTO feedback (event_id, user_id, rating, comment, created_at)
SELECT e.id, u.id, 2, 'The water station ran out before the 3 km mark.', (NOW() - INTERVAL 28 DAY) FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'public@unifest.test' AND e.event_name = 'UMS Campus Fun Run 5K';
INSERT INTO feedback (event_id, user_id, rating, comment, created_at)
SELECT e.id, u.id, 5, 'Finally got my sensor talking to a dashboard!', (NOW() - INTERVAL 6 DAY) FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'amir@unifest.test' AND e.event_name = 'Hands-on Arduino IoT Workshop';
INSERT INTO feedback (event_id, user_id, rating, comment, created_at)
SELECT e.id, u.id, 4, 'Well organised. Would love an advanced session.', (NOW() - INTERVAL 6 DAY) FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'grace@unifest.test' AND e.event_name = 'Hands-on Arduino IoT Workshop';
INSERT INTO feedback (event_id, user_id, rating, comment, created_at)
SELECT e.id, u.id, 1, 'Too many people per kit, I barely got hands-on time.', (NOW() - INTERVAL 6 DAY) FROM users u, events e JOIN users o ON o.id = e.organizer_id AND o.email LIKE '%@unifest.test'
 WHERE u.email = 'ravi@unifest.test' AND e.event_name = 'Hands-on Arduino IoT Workshop';

-- ---------------------------------------------------------------------
-- STEP 7  A few notifications so the bell badge has something to show
-- ---------------------------------------------------------------------
INSERT INTO notifications (user_id, message, is_read, created_at) SELECT id, 'Good news! Your event ''FCI Final Year Project Showcase'' has been APPROVED by Admin.', 1, (NOW() - INTERVAL 4 DAY) FROM users WHERE email = 'organizer@unifest.test';
INSERT INTO notifications (user_id, message, is_read, created_at) SELECT id, 'New Participant: Demo Student joined your event ''FCI Final Year Project Showcase''.', 0, (NOW() - INTERVAL 3 DAY) FROM users WHERE email = 'organizer@unifest.test';
INSERT INTO notifications (user_id, message, is_read, created_at) SELECT id, 'New Participant: Demo Public Visitor joined your event ''FCI Final Year Project Showcase''.', 0, (NOW() - INTERVAL 1 DAY) FROM users WHERE email = 'organizer@unifest.test';
INSERT INTO notifications (user_id, message, is_read, created_at) SELECT id, 'Registration Confirmed: You have successfully joined ''Inter-Faculty Futsal Championship''.', 1, (NOW() - INTERVAL 5 DAY) FROM users WHERE email = 'student@unifest.test';
INSERT INTO notifications (user_id, message, is_read, created_at) SELECT id, 'Registration Confirmed: You have successfully joined ''FCI Final Year Project Showcase''.', 0, (NOW() - INTERVAL 3 DAY) FROM users WHERE email = 'student@unifest.test';
INSERT INTO notifications (user_id, message, is_read, created_at) SELECT id, 'Update for ''Tanjung Lipat Beach Clean-Up'': Meet at the main car park at 7.15 am. Breakfast is provided.', 0, (NOW() - INTERVAL 1 DAY) FROM users WHERE email = 'student@unifest.test';
INSERT INTO notifications (user_id, message, is_read, created_at) SELECT id, 'Registration Confirmed: You have successfully joined ''Python for Data Analysis (Online Short Course)''.', 0, (NOW() - INTERVAL 1 DAY) FROM users WHERE email = 'public@unifest.test';

-- ---------------------------------------------------------------------
-- STEP 8  Generated posters for the two original v1.0.0 events
-- ---------------------------------------------------------------------
UPDATE events SET poster = 'event-apex-ar-exhibition.jpg' WHERE event_name LIKE 'Apex AR Exhibition%';
UPDATE events SET poster = 'event-unifest-creative-workshop.jpg' WHERE event_name LIKE 'UniFest Creative Workshop%';

-- =====================================================================
-- VERIFY (optional)
-- =====================================================================
-- SELECT event_name, type, status, event_date, registration_close_date, max_participants
--   FROM events ORDER BY event_date;
--   -> 10 demo events + your existing ones
-- SELECT e.event_name, COUNT(r.id) AS active_regs, e.max_participants
--   FROM events e LEFT JOIN registrations r
--     ON r.event_id = e.id AND r.status IN ('confirmed','attended')
--  GROUP BY e.id;   -> 'Inter-Faculty Futsal Championship' shows 4 / 4 (full)
-- =====================================================================
