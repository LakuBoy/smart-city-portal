-- ===================================================
-- SAMPLE DATA FOR TESTING
-- ===================================================

USE `smartcity_portal`;

-- Insert more test users
INSERT INTO `users` (`full_name`, `email`, `password_hash`, `user_role`, `phone_number`) VALUES
('Peter Lado', 'peter.lado@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'citizen', '+211912345681'),
('Sarah Michael', 'sarah.m@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'citizen', '+211912345682');

-- Insert sample service requests
INSERT INTO `service_requests` 
(`user_id`, `category_id`, `title`, `description`, `location`, `latitude`, `longitude`, `status`, `priority`, `submission_date`) VALUES
(2, 1, 'Large pothole on Airport Road', 
 'Very deep pothole near roundabout causing traffic and vehicle damage',
 'Airport Road near Roundabout', 4.859363, 31.571250, 'resolved', 'high', '2023-10-10 08:15:00'),
(3, 2, 'Streetlight not working near market', 
 'Streetlight pole #45 not working for 2 weeks, very dark and unsafe',
 'Konyo Konyo Market Street 5', 4.847462, 31.582891, 'pending', 'medium', '2023-10-11 19:30:00'),
(4, 3, 'Garbage pile for 3 days', 
 'Garbage collection missed for 3 days, attracting flies and bad smell',
 'Munuki Block B', 4.836150, 31.593472, 'in_progress', 'medium', '2023-10-12 10:45:00'),
(2, 4, 'Water pipe leaking', 
 'Broken water pipe near house #15, water wasting for 2 days',
 'Gudele House 15 Area', 4.872514, 31.604189, 'resolved', 'high', '2023-10-13 14:20:00'),
(3, 5, 'Drainage blocked causing flood', 
 'Main drainage blocked, causing flooding during rain',
 'Custom Market Area', 4.851234, 31.587654, 'pending', 'high', '2023-10-14 09:30:00'),
(4, 6, 'Electricity pole leaning dangerously', 
 'Electricity pole about to fall, dangerous for pedestrians',
 'Juba Town Main Street', 4.849876, 31.599876, 'in_progress', 'high', '2023-10-15 11:00:00');

-- Update resolution dates for resolved requests
UPDATE `service_requests` 
SET `resolution_date` = '2023-10-12 14:30:00', 
    `assigned_to` = 1,
    `resolution_notes` = 'Pothole filled with asphalt, road surface smoothed'
WHERE `request_id` = 1;

UPDATE `service_requests` 
SET `resolution_date` = '2023-10-14 10:15:00', 
    `assigned_to` = 1,
    `resolution_notes` = 'Pipe replaced, leakage stopped, area cleaned'
WHERE `request_id` = 4;

-- Insert status update history
INSERT INTO `status_updates` 
(`request_id`, `updated_by`, `old_status`, `new_status`, `update_notes`, `update_time`) VALUES
(1, 1, NULL, 'pending', 'Request received and logged', '2023-10-10 08:30:00'),
(1, 1, 'pending', 'in_progress', 'Assigned to road maintenance team', '2023-10-11 09:15:00'),
(1, 1, 'in_progress', 'resolved', 'Pothole filled and road repaired', '2023-10-12 14:30:00'),
(4, 1, NULL, 'pending', 'Water department notified', '2023-10-13 15:00:00'),
(4, 1, 'pending', 'in_progress', 'Repair team dispatched to location', '2023-10-14 08:30:00'),
(4, 1, 'in_progress', 'resolved', 'Pipe repaired and leakage stopped', '2023-10-14 10:15:00'),
(3, 1, NULL, 'pending', 'Request logged', '2023-10-12 11:00:00'),
(3, 1, 'pending', 'in_progress', 'Garbage collection team assigned', '2023-10-13 08:00:00'),
(6, 1, NULL, 'pending', 'Report received', '2023-10-15 11:30:00'),
(6, 1, 'pending', 'in_progress', 'Utility company notified, safety barriers installed', '2023-10-16 09:00:00');

-- Insert sample comments
INSERT INTO `request_comments` 
(`request_id`, `user_id`, `comment_text`, `comment_date`) VALUES
(1, 2, 'Thank you for fixing this quickly! The road is much better now.', '2023-10-12 16:00:00'),
(1, 1, 'You''re welcome. Please report any other issues.', '2023-10-12 16:30:00'),
(3, 3, 'The garbage is still here after 4 days. Can this be prioritized?', '2023-10-14 10:00:00'),
(3, 1, 'Apologies for the delay. The team will be there tomorrow morning.', '2023-10-14 14:00:00');

-- Insert sample notifications
INSERT INTO `notifications` 
(`user_id`, `notification_type`, `title`, `message`, `related_request_id`, `is_read`) VALUES
(2, 'status_update', 'Request Resolved', 'Your pothole request has been resolved', 1, TRUE),
(2, 'new_comment', 'New Comment', 'Admin replied to your request', 1, TRUE),
(3, 'status_update', 'Request In Progress', 'Your streetlight request is being worked on', 2, FALSE),
(4, 'status_update', 'Request Updated', 'Your garbage request status changed', 3, FALSE);

-- Insert daily statistics
INSERT INTO `statistics_daily` 
(`stat_date`, `total_requests`, `pending_requests`, `resolved_requests`, `avg_resolution_hours`, `popular_category`, `unique_users`) VALUES
('2023-10-10', 1, 0, 1, 50.5, 'pothole', 1),
('2023-10-11', 2, 1, 1, 48.2, 'streetlight', 2),
('2023-10-12', 3, 1, 2, 45.7, 'garbage', 3),
('2023-10-13', 4, 1, 3, 42.3, 'water', 3),
('2023-10-14', 5, 2, 3, 40.1, 'drainage', 4),
('2023-10-15', 6, 3, 3, 38.5, 'electricity', 4);

-- ===================================================
-- VERIFICATION QUERIES
-- ===================================================

-- Verify data counts
SELECT 'Users' as Table_Name, COUNT(*) as Count FROM users
UNION ALL
SELECT 'Categories', COUNT(*) FROM service_categories
UNION ALL
SELECT 'Service Requests', COUNT(*) FROM service_requests
UNION ALL
SELECT 'Status Updates', COUNT(*) FROM status_updates
UNION ALL
SELECT 'Comments', COUNT(*) FROM request_comments;

-- View sample data
SELECT 
    r.request_id,
    r.title,
    c.category_name,
    r.status,
    r.priority,
    r.submission_date,
    u.full_name as submitted_by
FROM service_requests r
JOIN users u ON r.user_id = u.user_id
JOIN service_categories c ON r.category_id = c.category_id
ORDER BY r.submission_date DESC; 
