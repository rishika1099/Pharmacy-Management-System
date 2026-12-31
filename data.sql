-- Sample data. Every person, company and login here is made up.
-- Demo logins (username / password):
--   admin       asha / demo-admin-1   vikram / demo-admin-2
--   manager     neha / demo-mgr-1     arjun / demo-mgr-2
--   pharmacist  meera / demo-ph-1     kabir / demo-ph-2
--   cashier     ravi / demo-cash-1    divya / demo-cash-2

INSERT INTO staff VALUES
(1, 'Asha', 'Rao', 'asha', '$2y$10$8PWxkCebmdbHwDBgePBvo.BHjvvpuU/uuAE4lJhLQSQ4PODasNaam', '5 River Road', '9000000001', 'asha@example.com', '2020-01-06', NULL),
(2, 'Vikram', 'Shah', 'vikram', '$2y$10$v3/ReN5ewaTyQuIqI6OIiuzUNHlweS6J/YR.IrqIyMPpq4NinJLJW', '9 Garden Street', '9000000002', 'vikram@example.com', '2020-02-10', NULL),
(3, 'Neha', 'Iyer', 'neha', '$2y$10$fwXHQrNQpSq03PjEOIIKyuP48OR/G8qxVH2jl.lHojEdi6BQO/axO', '12 Lake Road', '9000000011', 'neha@example.com', '2021-03-01', NULL),
(4, 'Arjun', 'Das', 'arjun', '$2y$10$zaqFlDvWpdn3sl7kMN8ACempq2EQ8wW7YL4htSWWc2zhyLkKJA902', '4 Hill Street', '9000000012', 'arjun@example.com', '2021-05-17', NULL),
(5, 'Meera', 'Nair', 'meera', '$2y$10$o2fV.RyUtuh6kNhFPp0qs.V7oF8DEyCCknnOZ2YUSb8D9gxN0Rs9m', '8 Temple Road', '9000000021', 'meera@example.com', '2022-01-10', NULL),
(6, 'Kabir', 'Sen', 'kabir', '$2y$10$MjRhy3EHM8NTKbli1ZWOduJzj1Px3Gvi.EffP9HpFzazNAkB1muxm', '21 Park Lane', '9000000022', 'kabir@example.com', '2022-06-20', NULL),
(7, 'Ravi', 'Kumar', 'ravi', '$2y$10$M.SPcSJTasI9G9DcMlzjJOL1BBoBLcwsqxX778SoGc1kmTKANHnLu', '3 Market Road', '9000000031', 'ravi@example.com', '2023-02-01', NULL),
(8, 'Divya', 'Menon', 'divya', '$2y$10$RHnM.tnJ5KX5DpWN63Px0unWlSJ6YqOnCPRZKB3kdHLy8wCnmtVuq', '17 Station Road', '9000000032', 'divya@example.com', '2023-04-12', NULL);

INSERT INTO admin VALUES (1), (2);
INSERT INTO manager VALUES (3), (4);
INSERT INTO handles VALUES (1, 3), (1, 4), (2, 4);
INSERT INTO pharmacist VALUES (5, 3), (6, 4);
INSERT INTO cashier VALUES (7, 3), (8, 4);

INSERT INTO customer VALUES
(1, 'Rohan', 'Gupta', '9000000041'),
(2, 'Sara', 'Khan', '9000000042'),
(3, 'Anil', 'Bose', '9000000043'),
(4, 'Tara', 'Joshi', '9000000044');

INSERT INTO company VALUES
(1, 'Sample Pharma', '2010-04-01'),
(2, 'Demo Labs', '2012-08-15'),
(3, 'Example Health', '2015-11-20');

INSERT INTO supplier VALUES
(1, 'City Supplies', '9000000051', 'orders@citysupplies.example.com'),
(2, 'Metro Traders', '9000000052', 'orders@metrotraders.example.com');

INSERT INTO drug VALUES
(1, 'Paracetamol', '500 mg', 'Tablet', 200),
(2, 'Amoxicillin', '250 mg', 'Capsule', 100),
(3, 'Cetirizine', '10 mg', 'Tablet', 50),
(4, 'Ibuprofen', '400 mg', 'Tablet', 100);

INSERT INTO medicines VALUES
(101, 1, 1, 1, 5, 500, 2.50, 'Available', '2026-06-01', '2026-05-01', '2028-05-01'),
(102, 2, 2, 1, 5, 200, 8.00, 'Available', '2026-06-10', '2026-05-15', '2027-12-01'),
(103, 3, 1, 2, 6, 30, 3.00, 'Available', '2026-07-01', '2026-06-01', '2028-06-01'),
(104, 4, 3, 2, 6, 150, 4.50, 'Available', '2026-07-05', '2026-03-01', '2028-03-01'),
(105, 1, 1, 1, 5, 100, 2.75, 'Available', '2026-08-01', '2026-07-01', '2028-07-01');

INSERT INTO stock_change VALUES
(1, 104, 6, -5, 'Damaged in delivery', '2026-07-06');

INSERT INTO prescription VALUES
(1001, 1, 5, 'Dr. Leela Pillai', '2026-09-01'),
(1002, 2, 5, 'Dr. Omar Aziz', '2026-09-12'),
(1003, 3, 6, 'Dr. Leela Pillai', '2026-09-15'),
(1004, 4, 6, 'Dr. Omar Aziz', '2026-09-20');

INSERT INTO prescription_item VALUES
(1001, 1, '1x2', 10),
(1002, 2, '1x3', 15),
(1002, 1, '1x2', 10),
(1003, 3, '1x1', 7),
(1004, 3, '1x1', 30),
(1004, 4, '1x2', 10);

-- 1004 has not been billed yet: queries.sql bills it.
INSERT INTO invoice VALUES
(1, 1001, 7, '2026-09-01'),
(2, 1002, 7, '2026-09-12'),
(3, 1003, 8, '2026-09-15');

INSERT INTO invoice_item VALUES
(1, 101, 10, 2.50),
(2, 102, 15, 8.00),
(2, 101, 10, 2.50),
(3, 103, 7, 3.00);

INSERT INTO payment VALUES
(1, 1, 7, 'Cash', 25.00, 'Rohan', 'Gupta', '2026-09-01'),
(2, 2, 7, 'Card', 100.00, 'Sara', 'Khan', '2026-09-12');
