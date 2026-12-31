# Pharmacy Management System

**This was a project for my DBMS (Database Management Systems) course.**

It is a relational database and website for running a pharmacy: billing medicines, adding and removing staff, and tracking stock. I designed the first version by hand, from the description through the ER diagram, relational mapping and normalisation. I no longer had the original code, so I rebuilt it from those notes, redesigned the tables to work like a real pharmacy, and added a PHP website with a Windows XP look.

![Admin dashboard](images/dashboard.png)

## Live demo

https://pharmacy-database-management-system.onrender.com

Pick a login on the first page. Each visitor gets their own temporary copy of the sample data. The site sleeps when nobody is using it, so the first visit can take about a minute.

It runs from the `Dockerfile`, which sets `DEMO=1`. Without that setting there is one database, and it keeps your changes.

## Files

| File | What it does |
|---|---|
| `schema.sql` | Creates the 17 tables and 2 views, with their keys and constraints |
| `data.sql` | Adds made-up sample data |
| `queries.sql` | Runs each functional requirement and some everyday questions |
| `web/` | The website pages |
| `app/` | Shared PHP code, kept outside the public folder |
| `Dockerfile` | Runs the website online |

## Run the website

You need PHP 8 (on a Mac: `brew install php`). From this folder:

```bash
php -S localhost:8000 -t web
```

Open http://localhost:8000. The first visit creates `pharmacy.sqlite` from `schema.sql` and `data.sql`. Delete that file to start over. Demo logins are listed at the top of `data.sql`.

### Positions

Everyone who logs in has one of four positions, and it decides what they can see and change. The website finds your position from your username, so there is nothing to pick when you log in.

| Position | Job | Can do |
|---|---|---|
| Admin | Runs the whole system | Add, remove and reset logins for all staff, see stock and invoices, browse every table and the ER diagrams |
| Manager | Runs a team | The same staff tasks for their own pharmacists and cashiers, and see stock and invoices |
| Pharmacist | Looks after the medicine | Add drugs, companies, suppliers and batches, correct stock, put a batch on hold, verify prescriptions |
| Cashier | Looks after the money | Issue invoices, collect full or part payments, see their own invoices |

The jobs are split on purpose. A cashier cannot change stock to hide missing medicine, and a pharmacist cannot take payments. Every sale needs both: a pharmacist verifies the prescription, then a cashier bills it.

An invoice takes stock from the batch that expires first, moving to the next batch if one runs out. Expired batches and batches on hold are never sold. Each batch has a page showing who bought it, for a recall.

![Database page](images/database.png)

## Run only the SQL

Run the files in order on an empty database. With PostgreSQL:

```bash
createdb pharmacy
psql -d pharmacy -f schema.sql -f data.sql -f queries.sql
```

With MySQL 8 or later, create a `pharmacy` database, then:

```bash
cat schema.sql data.sql queries.sql | mysql -u root -p -t pharmacy
```

The website was tested on PHP 8.4 with SQLite, and the SQL files on PostgreSQL 15. They have not been run on MySQL.

## ER diagrams

### People

![ER diagram of staff, admins, managers, pharmacists and cashiers](images/er-people.svg)

### Stock and sales

![ER diagram of medicines, prescriptions, invoices and payments](images/er-stock-and-sales.svg)

The 14 entities and the three M:N relationships (handles, prescription_item and invoice_item) give 17 tables. Foreign keys are left out of the diagrams, because the relationships show them. They are listed below.

## Tables

### STAFF

Everyone who works here, with their login and dates.

| Attribute | Type | Key / constraint |
|---|---|---|
| staff_id | INTEGER | Primary key |
| f_name | VARCHAR(40) | NOT NULL |
| l_name | VARCHAR(40) | NOT NULL |
| username | VARCHAR(20) | UNIQUE, NOT NULL |
| password | VARCHAR(255) | NOT NULL |
| address | VARCHAR(100) |  |
| phone | VARCHAR(15) |  |
| email | VARCHAR(100) |  |
| joined_on | DATE | NOT NULL |
| left_on | DATE |  |

### ADMIN

A type of staff. Handles managers.

| Attribute | Type | Key / constraint |
|---|---|---|
| admin_id | INTEGER | Primary key, Foreign key to staff |

### MANAGER

A type of staff. Manages pharmacists and cashiers.

| Attribute | Type | Key / constraint |
|---|---|---|
| manager_id | INTEGER | Primary key, Foreign key to staff |

### PHARMACIST

A type of staff. Manages batches and verifies prescriptions.

| Attribute | Type | Key / constraint |
|---|---|---|
| pharmacist_id | INTEGER | Primary key, Foreign key to staff |
| mgr_id | INTEGER | Foreign key to manager, NOT NULL |

### CASHIER

A type of staff. Issues invoices and collects payments.

| Attribute | Type | Key / constraint |
|---|---|---|
| cashier_id | INTEGER | Primary key, Foreign key to staff |
| mgr_id | INTEGER | Foreign key to manager, NOT NULL |

### HANDLES

M:N link between admin and manager.

| Attribute | Type | Key / constraint |
|---|---|---|
| admin_id | INTEGER | Primary key (part), Foreign key to admin |
| mgr_id | INTEGER | Primary key (part), Foreign key to manager |

### CUSTOMER

Who the medicine is for.

| Attribute | Type | Key / constraint |
|---|---|---|
| customer_id | INTEGER | Primary key |
| f_name | VARCHAR(40) | NOT NULL |
| l_name | VARCHAR(40) | NOT NULL |
| phone | VARCHAR(15) |  |

### COMPANY

Makes medicines.

| Attribute | Type | Key / constraint |
|---|---|---|
| company_id | INTEGER | Primary key |
| company_name | VARCHAR(60) | UNIQUE, NOT NULL |
| reg_date | DATE | NOT NULL |

### SUPPLIER

Delivers medicines.

| Attribute | Type | Key / constraint |
|---|---|---|
| supplier_id | INTEGER | Primary key |
| supplier_name | VARCHAR(60) | UNIQUE, NOT NULL |
| phone | VARCHAR(15) |  |
| email | VARCHAR(100) |  |

### DRUG

What can be prescribed: a name, strength and form.

| Attribute | Type | Key / constraint |
|---|---|---|
| drug_id | INTEGER | Primary key |
| drug_name | VARCHAR(60) | NOT NULL |
| strength | VARCHAR(20) | NOT NULL |
| form | VARCHAR(20) | NOT NULL |
| reorder_level | INTEGER | NOT NULL |

drug_name, strength, form are UNIQUE together.

### MEDICINES

One row per batch of a drug.

| Attribute | Type | Key / constraint |
|---|---|---|
| batch_no | INTEGER | Primary key |
| drug_id | INTEGER | Foreign key to drug, NOT NULL |
| company_id | INTEGER | Foreign key to company, NOT NULL |
| supplier_id | INTEGER | Foreign key to supplier, NOT NULL |
| phar_id | INTEGER | Foreign key to pharmacist, NOT NULL |
| quantity | INTEGER | NOT NULL |
| cost_per_unit | NUMERIC(10,2) | NOT NULL |
| status | VARCHAR(10) | NOT NULL |
| date_supplied | DATE | NOT NULL |
| man_date | DATE | NOT NULL |
| exp_date | DATE | NOT NULL |

### STOCK_CHANGE

Every change to a batch made by hand, with the reason.

| Attribute | Type | Key / constraint |
|---|---|---|
| change_id | INTEGER | Primary key |
| batch_no | INTEGER | Foreign key to medicines, NOT NULL |
| phar_id | INTEGER | Foreign key to pharmacist, NOT NULL |
| quantity_change | INTEGER | NOT NULL |
| reason | VARCHAR(60) | NOT NULL |
| changed_on | DATE | NOT NULL |

### PRESCRIPTION

Verified by a pharmacist.

| Attribute | Type | Key / constraint |
|---|---|---|
| prescription_id | INTEGER | Primary key |
| customer_id | INTEGER | Foreign key to customer, NOT NULL |
| phar_id | INTEGER | Foreign key to pharmacist, NOT NULL |
| doctor_name | VARCHAR(60) | NOT NULL |
| verified_on | DATE | NOT NULL |

### PRESCRIPTION_ITEM

M:N link: the drugs on a prescription.

| Attribute | Type | Key / constraint |
|---|---|---|
| prescription_id | INTEGER | Primary key (part), Foreign key to prescription |
| drug_id | INTEGER | Primary key (part), Foreign key to drug |
| dose | VARCHAR(30) | NOT NULL |
| quantity | INTEGER | NOT NULL |

### INVOICE

The bill for one prescription.

| Attribute | Type | Key / constraint |
|---|---|---|
| invoice_id | INTEGER | Primary key |
| prescription_id | INTEGER | Foreign key to prescription, UNIQUE, NOT NULL |
| cashier_id | INTEGER | Foreign key to cashier, NOT NULL |
| issued_on | DATE | NOT NULL |

### INVOICE_ITEM

M:N link: the exact batches sold on an invoice.

| Attribute | Type | Key / constraint |
|---|---|---|
| invoice_id | INTEGER | Primary key (part), Foreign key to invoice |
| batch_no | INTEGER | Primary key (part), Foreign key to medicines |
| quantity | INTEGER | NOT NULL |
| unit_price | NUMERIC(10,2) | NOT NULL |

### PAYMENT

Money collected for an invoice. One invoice can have several.

| Attribute | Type | Key / constraint |
|---|---|---|
| payment_id | INTEGER | Primary key |
| invoice_id | INTEGER | Foreign key to invoice, NOT NULL |
| cashier_id | INTEGER | Foreign key to cashier, NOT NULL |
| payment_mode | VARCHAR(10) | NOT NULL |
| amount | NUMERIC(12,2) | NOT NULL |
| f_name | VARCHAR(40) | NOT NULL |
| l_name | VARCHAR(40) | NOT NULL |
| paid_on | DATE | NOT NULL |

### Views

These are calculated when you ask, so they can never disagree with the tables.

| View | Shows |
|---|---|
| drug_stock | Units of each drug that can be sold today, next to its reorder level |
| invoice_total | Total, paid, due and status of each invoice |

## Functional requirements

1. Remove pharmacists, cashiers and managers who leave. They can no longer log in, and their past work keeps their name.
2. Increase or decrease stock. A batch at 0 leaves the shelf list but stays on record, so it can still be traced.
3. Change a forgotten username or password.
4. Check whether a drug is in stock, list employees with their manager, look up a prescription by ID, and list what a cashier sold in a given period.
5. Show the availability, remaining stock and cost of every drug.

## What changed from the handwritten design

| In the notes | Here | Why |
|---|---|---|
| Names, logins and contact details repeated in four staff tables | One STAFF table, with the four positions as types of staff | One place to change a login, and usernames are unique across everyone |
| Staff who leave are deleted | `left_on` date | Old sales and checks still show who did them |
| `costumer_id` on some pages, `costumer_name` on others | CUSTOMER table | Their history and phone number are there for a recall |
| Drug names typed in both MEDICINES and PRESCRIPTION | DRUG table | A spelling mistake cannot block a sale, and 250 mg is never mixed up with 500 mg |
| `supplier` is a name on each batch | SUPPLIER table | Contact details are kept once |
| One drug per prescription | PRESCRIPTION_ITEM | Real prescriptions list several |
| Invoice does not say which batch was sold | INVOICE_ITEM | A recalled batch can be traced to its buyers, and old bills keep their price |
| Invoice is a weak entity | It has its own primary key, and `prescription_id` is UNIQUE | A bill needs a number that is unique by itself. There is still one per prescription |
| Invoice stores cost, quantity and status | Calculated by `invoice_total` | Stored copies can go out of date |
| Payment has no link to an invoice | `invoice_id` | Shows which bill was paid, and allows part payments |
| No stock quantity | `quantity`, plus STOCK_CHANGE for corrections | Requirements 2, 4 and 5 need it, and every correction has a name and a reason |
| Passwords stored as typed | bcrypt hashes | Nobody can read them from the database |
| Amounts and phone numbers too short | Two decimals, more digits, phones as text | Nothing is rounded, and a leading 0 or + is kept |

## Limits

The database refuses bad links, negative stock, wrong dates and double billing. Three rules span several tables, so the website checks them instead: selling only the prescribed drugs, not selling expired stock, and not collecting more than is owed.

The logins in `data.sql` are public, so change them before using this anywhere but your own computer. It has not been reviewed for use with real patient data.
