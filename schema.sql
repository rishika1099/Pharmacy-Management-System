-- Pharmacy Management System
-- Written for PostgreSQL, SQLite and MySQL 8+.
-- Started from a handwritten ER diagram. README.md explains what changed and why.

-- PEOPLE

-- Everyone who works here. Leavers keep their row, so old records still name them.
-- password holds a bcrypt hash, never the password itself.
CREATE TABLE staff (
  staff_id  INTEGER PRIMARY KEY,
  f_name    VARCHAR(40) NOT NULL,
  l_name    VARCHAR(40) NOT NULL,
  username  VARCHAR(20) NOT NULL UNIQUE,
  password  VARCHAR(255) NOT NULL,
  address   VARCHAR(100),
  phone     VARCHAR(15),
  email     VARCHAR(100),
  joined_on DATE NOT NULL,
  left_on   DATE,
  CHECK (left_on IS NULL OR left_on >= joined_on)
);

-- The four types of staff. Each id is also a staff_id.
CREATE TABLE admin (
  admin_id INTEGER PRIMARY KEY,
  FOREIGN KEY (admin_id) REFERENCES staff (staff_id)
);

CREATE TABLE manager (
  manager_id INTEGER PRIMARY KEY,
  FOREIGN KEY (manager_id) REFERENCES staff (staff_id)
);

CREATE TABLE pharmacist (
  pharmacist_id INTEGER PRIMARY KEY,
  mgr_id        INTEGER NOT NULL,
  FOREIGN KEY (pharmacist_id) REFERENCES staff (staff_id),
  FOREIGN KEY (mgr_id) REFERENCES manager (manager_id)
);

CREATE TABLE cashier (
  cashier_id INTEGER PRIMARY KEY,
  mgr_id     INTEGER NOT NULL,
  FOREIGN KEY (cashier_id) REFERENCES staff (staff_id),
  FOREIGN KEY (mgr_id) REFERENCES manager (manager_id)
);

CREATE TABLE handles (
  admin_id INTEGER NOT NULL,
  mgr_id   INTEGER NOT NULL,
  PRIMARY KEY (admin_id, mgr_id),
  FOREIGN KEY (admin_id) REFERENCES admin (admin_id),
  FOREIGN KEY (mgr_id) REFERENCES manager (manager_id)
);

CREATE TABLE customer (
  customer_id INTEGER PRIMARY KEY,
  f_name      VARCHAR(40) NOT NULL,
  l_name      VARCHAR(40) NOT NULL,
  phone       VARCHAR(15)
);

-- STOCK

CREATE TABLE company (
  company_id   INTEGER PRIMARY KEY,
  company_name VARCHAR(60) NOT NULL UNIQUE,
  reg_date     DATE NOT NULL
);

CREATE TABLE supplier (
  supplier_id   INTEGER PRIMARY KEY,
  supplier_name VARCHAR(60) NOT NULL UNIQUE,
  phone         VARCHAR(15),
  email         VARCHAR(100)
);

-- What can be prescribed. Stock at or below reorder_level needs ordering.
CREATE TABLE drug (
  drug_id       INTEGER PRIMARY KEY,
  drug_name     VARCHAR(60) NOT NULL,
  strength      VARCHAR(20) NOT NULL,
  form          VARCHAR(20) NOT NULL,
  reorder_level INTEGER NOT NULL,
  UNIQUE (drug_name, strength, form),
  CHECK (reorder_level >= 0)
);

-- One row per batch. A finished batch stays with quantity 0, so it can still be traced.
CREATE TABLE medicines (
  batch_no      INTEGER PRIMARY KEY,
  drug_id       INTEGER NOT NULL,
  company_id    INTEGER NOT NULL,
  supplier_id   INTEGER NOT NULL,
  phar_id       INTEGER NOT NULL,
  quantity      INTEGER NOT NULL,
  cost_per_unit NUMERIC(10,2) NOT NULL,
  status        VARCHAR(10) NOT NULL,
  date_supplied DATE NOT NULL,
  man_date      DATE NOT NULL,
  exp_date      DATE NOT NULL,
  FOREIGN KEY (drug_id) REFERENCES drug (drug_id),
  FOREIGN KEY (company_id) REFERENCES company (company_id),
  FOREIGN KEY (supplier_id) REFERENCES supplier (supplier_id),
  FOREIGN KEY (phar_id) REFERENCES pharmacist (pharmacist_id),
  CHECK (quantity >= 0),
  CHECK (cost_per_unit > 0),
  CHECK (status IN ('Available', 'On hold')),
  CHECK (man_date <= date_supplied),
  CHECK (exp_date > man_date)
);

-- Every change made by hand, with who did it and why. Sales are in invoice_item.
CREATE TABLE stock_change (
  change_id       INTEGER PRIMARY KEY,
  batch_no        INTEGER NOT NULL,
  phar_id         INTEGER NOT NULL,
  quantity_change INTEGER NOT NULL,
  reason          VARCHAR(60) NOT NULL,
  changed_on      DATE NOT NULL,
  FOREIGN KEY (batch_no) REFERENCES medicines (batch_no),
  FOREIGN KEY (phar_id) REFERENCES pharmacist (pharmacist_id),
  CHECK (quantity_change <> 0)
);

-- SALES

-- phar_id is the pharmacist who verified it.
CREATE TABLE prescription (
  prescription_id INTEGER PRIMARY KEY,
  customer_id     INTEGER NOT NULL,
  phar_id         INTEGER NOT NULL,
  doctor_name     VARCHAR(60) NOT NULL,
  verified_on     DATE NOT NULL,
  FOREIGN KEY (customer_id) REFERENCES customer (customer_id),
  FOREIGN KEY (phar_id) REFERENCES pharmacist (pharmacist_id)
);

CREATE TABLE prescription_item (
  prescription_id INTEGER NOT NULL,
  drug_id         INTEGER NOT NULL,
  dose            VARCHAR(30) NOT NULL,
  quantity        INTEGER NOT NULL,
  PRIMARY KEY (prescription_id, drug_id),
  FOREIGN KEY (prescription_id) REFERENCES prescription (prescription_id),
  FOREIGN KEY (drug_id) REFERENCES drug (drug_id),
  CHECK (quantity > 0)
);

-- UNIQUE prescription_id: a prescription is billed once.
CREATE TABLE invoice (
  invoice_id      INTEGER PRIMARY KEY,
  prescription_id INTEGER NOT NULL UNIQUE,
  cashier_id      INTEGER NOT NULL,
  issued_on       DATE NOT NULL,
  FOREIGN KEY (prescription_id) REFERENCES prescription (prescription_id),
  FOREIGN KEY (cashier_id) REFERENCES cashier (cashier_id)
);

-- The exact batch sold. unit_price is the price that day, so later price changes do not alter old bills.
CREATE TABLE invoice_item (
  invoice_id INTEGER NOT NULL,
  batch_no   INTEGER NOT NULL,
  quantity   INTEGER NOT NULL,
  unit_price NUMERIC(10,2) NOT NULL,
  PRIMARY KEY (invoice_id, batch_no),
  FOREIGN KEY (invoice_id) REFERENCES invoice (invoice_id),
  FOREIGN KEY (batch_no) REFERENCES medicines (batch_no),
  CHECK (quantity > 0),
  CHECK (unit_price > 0)
);

-- A bill can be paid in parts. f_name and l_name are the person who paid.
CREATE TABLE payment (
  payment_id   INTEGER PRIMARY KEY,
  invoice_id   INTEGER NOT NULL,
  cashier_id   INTEGER NOT NULL,
  payment_mode VARCHAR(10) NOT NULL,
  amount       NUMERIC(12,2) NOT NULL,
  f_name       VARCHAR(40) NOT NULL,
  l_name       VARCHAR(40) NOT NULL,
  paid_on      DATE NOT NULL,
  FOREIGN KEY (invoice_id) REFERENCES invoice (invoice_id),
  FOREIGN KEY (cashier_id) REFERENCES cashier (cashier_id),
  CHECK (amount > 0),
  CHECK (payment_mode IN ('Cash', 'Card', 'UPI', 'Cheque'))
);

CREATE INDEX medicines_by_drug ON medicines (drug_id, exp_date);
CREATE INDEX stock_change_by_batch ON stock_change (batch_no);
CREATE INDEX prescription_by_customer ON prescription (customer_id);
CREATE INDEX invoice_by_cashier ON invoice (cashier_id, issued_on);
CREATE INDEX invoice_item_by_batch ON invoice_item (batch_no);
CREATE INDEX payment_by_invoice ON payment (invoice_id);

-- CALCULATED, NOT STORED

-- Units of each drug that can be sold today: not on hold and not expired.
CREATE VIEW drug_stock AS
SELECT d.drug_id, d.drug_name, d.strength, d.form, d.reorder_level,
       COALESCE(SUM(m.quantity), 0) AS in_stock
FROM drug d
LEFT JOIN medicines m ON m.drug_id = d.drug_id AND m.status = 'Available' AND m.exp_date > CURRENT_DATE
GROUP BY d.drug_id, d.drug_name, d.strength, d.form, d.reorder_level;

CREATE VIEW invoice_total AS
SELECT t.invoice_id, t.total, t.paid, ROUND(t.total - t.paid, 2) AS due,
       CASE WHEN t.total <= t.paid THEN 'Paid' WHEN t.paid > 0 THEN 'Part paid' ELSE 'Unpaid' END AS status
FROM (
  SELECT i.invoice_id,
         ROUND(COALESCE((SELECT SUM(x.quantity * x.unit_price) FROM invoice_item x WHERE x.invoice_id = i.invoice_id), 0), 2) AS total,
         ROUND(COALESCE((SELECT SUM(p.amount) FROM payment p WHERE p.invoice_id = i.invoice_id), 0), 2) AS paid
  FROM invoice i
) t;
