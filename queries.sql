-- The functional requirements, then some everyday questions a pharmacy asks.
-- Run once, after schema.sql and data.sql.

-- Requirement 4a: is a certain drug in stock?
SELECT drug_name, strength, form, in_stock FROM drug_stock WHERE drug_name = 'Paracetamol';

-- Requirement 4b: employees with the manager who manages them
SELECT 'Pharmacist' AS job, s.staff_id, s.f_name, s.l_name, p.mgr_id, m.f_name AS manager
FROM pharmacist p JOIN staff s ON s.staff_id = p.pharmacist_id JOIN staff m ON m.staff_id = p.mgr_id
WHERE s.left_on IS NULL
UNION ALL
SELECT 'Cashier', s.staff_id, s.f_name, s.l_name, c.mgr_id, m.f_name
FROM cashier c JOIN staff s ON s.staff_id = c.cashier_id JOIN staff m ON m.staff_id = c.mgr_id
WHERE s.left_on IS NULL
ORDER BY mgr_id, job;

-- Requirement 4c: everything on a given prescription
SELECT p.prescription_id, c.f_name, c.l_name, p.doctor_name, d.drug_name, d.strength, i.dose, i.quantity
FROM prescription p
JOIN customer c ON c.customer_id = p.customer_id
JOIN prescription_item i ON i.prescription_id = p.prescription_id
JOIN drug d ON d.drug_id = i.drug_id
WHERE p.prescription_id = 1002
ORDER BY d.drug_name;

-- Requirement 4d: drugs sold by one cashier in a period
SELECT i.invoice_id, i.issued_on, d.drug_name, d.strength, x.batch_no, x.quantity, x.quantity * x.unit_price AS cost
FROM invoice i
JOIN invoice_item x ON x.invoice_id = i.invoice_id
JOIN medicines m ON m.batch_no = x.batch_no
JOIN drug d ON d.drug_id = m.drug_id
WHERE i.cashier_id = 7 AND i.issued_on BETWEEN '2026-09-01' AND '2026-09-30'
ORDER BY i.invoice_id, d.drug_name;

-- Requirement 5: availability, remaining stock and cost of every batch
SELECT d.drug_name, d.strength, m.batch_no, m.quantity, m.cost_per_unit, m.status, m.exp_date
FROM medicines m JOIN drug d ON d.drug_id = m.drug_id
WHERE m.quantity > 0
ORDER BY d.drug_name, m.exp_date;

-- Requirement 2: more stock arrives, and the reason is recorded
START TRANSACTION;
UPDATE medicines SET quantity = quantity + 50 WHERE batch_no = 104;
INSERT INTO stock_change VALUES (2, 104, 6, 50, 'Extra delivery', '2026-09-18');
COMMIT;

-- Requirement 2: a sale uses up stock. Prescription 1004 takes all of batch 103,
-- which leaves the shelf list above but stays on record.
START TRANSACTION;
INSERT INTO invoice VALUES (4, 1004, 8, '2026-09-20');
INSERT INTO invoice_item SELECT 4, batch_no, 30, cost_per_unit FROM medicines WHERE batch_no = 103;
INSERT INTO invoice_item SELECT 4, batch_no, 10, cost_per_unit FROM medicines WHERE batch_no = 104;
UPDATE medicines SET quantity = quantity - 30 WHERE batch_no = 103;
UPDATE medicines SET quantity = quantity - 10 WHERE batch_no = 104;
INSERT INTO payment VALUES (3, 4, 8, 'UPI', 135.00, 'Tara', 'Joshi', '2026-09-20');
COMMIT;

-- Requirement 3: change a forgotten username or password (stored as a hash)
UPDATE staff SET username = 'divya.m', password = '$2y$10$4JwaX1f2E1hr9DD483AzlOioW82Pi9gvjmSQwI3Z9oVndy0frx/Ve' WHERE staff_id = 8;

-- Requirement 1: a pharmacist leaves. Their stock goes to someone else, and their history stays.
UPDATE medicines SET phar_id = 5 WHERE phar_id = 6 AND quantity > 0;
UPDATE staff SET left_on = '2026-12-31' WHERE staff_id = 6;

-- Which drugs need ordering?
SELECT drug_name, strength, in_stock, reorder_level FROM drug_stock WHERE in_stock <= reorder_level;

-- Which bills are not fully paid?
SELECT i.invoice_id, c.f_name, c.l_name, c.phone, t.total, t.paid, t.due, t.status
FROM invoice i
JOIN invoice_total t ON t.invoice_id = i.invoice_id
JOIN prescription p ON p.prescription_id = i.prescription_id
JOIN customer c ON c.customer_id = p.customer_id
WHERE t.due > 0
ORDER BY i.invoice_id;

-- Batch 101 is recalled: who bought it?
SELECT c.f_name, c.l_name, c.phone, i.invoice_id, i.issued_on, x.quantity
FROM invoice_item x
JOIN invoice i ON i.invoice_id = x.invoice_id
JOIN prescription p ON p.prescription_id = i.prescription_id
JOIN customer c ON c.customer_id = p.customer_id
WHERE x.batch_no = 101
ORDER BY i.invoice_id;

-- What is the stock from each company worth?
SELECT c.company_name, SUM(m.quantity * m.cost_per_unit) AS stock_value
FROM company c JOIN medicines m ON m.company_id = c.company_id
GROUP BY c.company_id, c.company_name
ORDER BY stock_value DESC;
