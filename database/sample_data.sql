-- RIMA Integrated Order and Inventory Management System
-- Sample/demo data for prototype viewing.
-- Load this AFTER importing database/schema.sql.
-- Demo password for all sample users: Rima@2026Demo

USE rima_management;
SET FOREIGN_KEY_CHECKS = 0;

-- Clear existing demo records (safe for a fresh prototype database)
DELETE FROM audit_logs;
DELETE FROM stock_movements;
DELETE FROM deliveries;
DELETE FROM purchase_items;
DELETE FROM purchase_orders;
DELETE FROM order_items;
DELETE FROM orders;
DELETE FROM products;
DELETE FROM suppliers;
DELETE FROM customers;
DELETE FROM users;
DELETE FROM settings;

ALTER TABLE audit_logs AUTO_INCREMENT = 1;
ALTER TABLE stock_movements AUTO_INCREMENT = 1;
ALTER TABLE deliveries AUTO_INCREMENT = 1;
ALTER TABLE purchase_items AUTO_INCREMENT = 1;
ALTER TABLE purchase_orders AUTO_INCREMENT = 1;
ALTER TABLE order_items AUTO_INCREMENT = 1;
ALTER TABLE orders AUTO_INCREMENT = 1;
ALTER TABLE products AUTO_INCREMENT = 1;
ALTER TABLE suppliers AUTO_INCREMENT = 1;
ALTER TABLE customers AUTO_INCREMENT = 1;
ALTER TABLE users AUTO_INCREMENT = 1;

-- Users (password for all: Rima@2026Demo)
INSERT INTO users (id, full_name, email, password, role, active, created_at) VALUES
(1, 'RIMA System Administrator', 'admin@rimaeastafrica.com', '$2y$10$PUT2IyNWbWES8S9FXb16UeZ.brFNHi75Mablyxb9/klE05NzJMCE6', 'admin', 1, '2026-01-05 09:00:00'),
(2, 'Grace Nansubuga', 'manager@rimaeastafrica.com', '$2y$10$PUT2IyNWbWES8S9FXb16UeZ.brFNHi75Mablyxb9/klE05NzJMCE6', 'manager', 1, '2026-01-05 09:10:00'),
(3, 'Daniel Okello', 'sales@rimaeastafrica.com', '$2y$10$PUT2IyNWbWES8S9FXb16UeZ.brFNHi75Mablyxb9/klE05NzJMCE6', 'sales', 1, '2026-01-05 09:20:00'),
(4, 'Patricia Achieng', 'procurement@rimaeastafrica.com', '$2y$10$PUT2IyNWbWES8S9FXb16UeZ.brFNHi75Mablyxb9/klE05NzJMCE6', 'procurement', 1, '2026-01-05 09:30:00'),
(5, 'Brian Ssemanda', 'store@rimaeastafrica.com', '$2y$10$PUT2IyNWbWES8S9FXb16UeZ.brFNHi75Mablyxb9/klE05NzJMCE6', 'storekeeper', 1, '2026-01-05 09:40:00'),
(6, 'Miriam Katusiime', 'logistics@rimaeastafrica.com', '$2y$10$PUT2IyNWbWES8S9FXb16UeZ.brFNHi75Mablyxb9/klE05NzJMCE6', 'logistics', 1, '2026-01-05 09:50:00');

-- Customers (healthcare institutions)
INSERT INTO customers (id, name, contact_person, email, phone, address, created_at) VALUES
(1, 'Mulago National Referral Hospital', 'Dr. Sarah Namutebi', 'procurement@mulago.go.ug', '+256 414 554 000', 'Mulago Hill, Kampala, Uganda', '2026-01-10 10:00:00'),
(2, 'St. Francis Hospital Nsambya', 'Mr. Joseph Kato', 'supplies@nsambya.or.ug', '+256 414 267 012', 'Nsambya Road, Kampala, Uganda', '2026-01-11 11:15:00'),
(3, 'International Hospital Kampala', 'Ms. Linda Atuhaire', 'purchasing@ihk.ug', '+256 312 200 400', 'Plot 4686, Namuwongo, Kampala, Uganda', '2026-01-12 14:30:00'),
(4, 'Mbarara Regional Referral Hospital', 'Dr. Peter Tumwine', 'stores@mbarararrh.go.ug', '+256 485 421 188', 'Mbarara City, Uganda', '2026-01-13 09:45:00'),
(5, 'Uganda Red Cross Society', 'Ms. Aisha Nakato', 'logistics@redcrossug.org', '+256 414 258 701', 'Plot 551/555 Rubaga Road, Kampala, Uganda', '2026-01-14 16:00:00');

-- Suppliers
INSERT INTO suppliers (id, name, contact_person, email, phone, address, created_at) VALUES
(1, 'MedTech Global Supplies', 'James Mwangi', 'sales@medtechglobal.com', '+254 700 123 456', 'Nairobi, Kenya', '2026-01-08 08:30:00'),
(2, 'EastMed Diagnostics Ltd', 'Helen Park', 'orders@eastmeddiagnostics.com', '+971 4 555 0199', 'Dubai, UAE', '2026-01-08 09:00:00'),
(3, 'CarePlus Hospital Furniture', 'Samuel Ouma', 'info@careplusfurniture.co.ke', '+254 711 987 654', 'Mombasa Road, Nairobi, Kenya', '2026-01-09 10:20:00'),
(4, 'LabSource International', 'Dr. Anita Rao', 'exports@labsourceintl.in', '+91 80 4567 8900', 'Bengaluru, India', '2026-01-09 13:40:00');

-- Products (medical equipment/supplies)
-- Quantities reflect final balances after the sample movements below.
INSERT INTO products (id, sku, name, category_id, description, unit, cost_price, selling_price, quantity, reorder_level, serial_tracking, created_at) VALUES
(1, 'RIMA-OX-001', 'Oxygen Concentrator 5L', 1, '5-litre medical oxygen concentrator for ward and ICU support.', 'Unit', 2800000.00, 3500000.00, 12, 5, 1, '2026-01-15 09:00:00'),
(2, 'RIMA-PM-002', 'Patient Monitor Multi-Parameter', 1, 'ICU patient monitor for SpO2, NIBP, ECG, temperature and pulse rate.', 'Unit', 4500000.00, 5800000.00, 4, 3, 1, '2026-01-15 09:10:00'),
(3, 'RIMA-BP-003', 'Digital Blood Pressure Monitor', 2, 'Automatic digital BP monitor suitable for clinics and wards.', 'Unit', 180000.00, 260000.00, 25, 10, 0, '2026-01-15 09:20:00'),
(4, 'RIMA-LR-004', 'Laboratory Refrigerator', 6, 'Medical laboratory refrigerator for reagents and samples.', 'Unit', 6200000.00, 7900000.00, 2, 2, 1, '2026-01-15 09:30:00'),
(5, 'RIMA-MS-005', 'Binocular Microscope', 6, 'Laboratory binocular microscope for diagnostic use.', 'Unit', 1500000.00, 2100000.00, 6, 3, 1, '2026-01-15 09:40:00'),
(6, 'RIMA-DT-006', 'Electronic Delivery Table', 4, 'Adjustable electronic delivery table for maternity/theatre use.', 'Unit', 8500000.00, 11000000.00, 1, 2, 1, '2026-01-15 09:50:00'),
(7, 'RIMA-DC-007', 'Dental Chair Unit', 4, 'Complete dental chair unit with integrated accessories.', 'Unit', 12500000.00, 15800000.00, 3, 2, 1, '2026-01-15 10:00:00'),
(8, 'RIMA-SI-008', 'Surgical Instrument Set', 3, 'General surgical instrument set, stainless steel.', 'Set', 950000.00, 1350000.00, 15, 8, 0, '2026-01-15 10:10:00'),
(9, 'RIMA-IT-009', 'Instrument Trolley Stainless Steel', 4, 'Stainless steel instrument trolley with castor wheels.', 'Unit', 650000.00, 900000.00, 8, 4, 0, '2026-01-15 10:20:00'),
(10, 'RIMA-HB-010', 'Haemoglobin Meter', 2, 'Portable haemoglobin testing meter for point-of-care diagnosis.', 'Unit', 420000.00, 600000.00, 2, 5, 0, '2026-01-15 10:30:00');

-- Customer orders
INSERT INTO orders (id, order_no, customer_id, order_date, status, notes, total, created_by, created_at) VALUES
(1, 'RIMA-SO-20260120-A101', 1, '2026-01-20', 'Delivered', 'Urgent supply for ICU expansion.', 15100000.00, 3, '2026-01-20 10:05:00'),
(2, 'RIMA-SO-20260125-B204', 2, '2026-01-25', 'Ready for Delivery', 'Delivery to Nsambya stores; confirm receiving officer.', 2360000.00, 3, '2026-01-25 11:40:00'),
(3, 'RIMA-SO-20260202-C330', 3, '2026-02-02', 'Approved', 'IHK theatre equipment request.', 11000000.00, 3, '2026-02-02 15:10:00'),
(4, 'RIMA-SO-20260210-D118', 4, '2026-02-10', 'Pending', 'Quotation accepted; awaiting internal approval.', 4200000.00, 3, '2026-02-10 09:30:00'),
(5, 'RIMA-SO-20260214-E552', 5, '2026-02-14', 'Partially Fulfilled', 'Emergency outreach order. Haemoglobin meters pending procurement.', 1800000.00, 3, '2026-02-14 13:20:00');

INSERT INTO order_items (id, order_id, product_id, quantity, unit_price, line_total) VALUES
(1, 1, 1, 2, 3500000.00, 7000000.00),
(2, 1, 2, 1, 5800000.00, 5800000.00),
(3, 1, 3, 5, 260000.00, 1300000.00),
(4, 1, 9, 1, 900000.00, 900000.00),
(5, 2, 5, 1, 2100000.00, 2100000.00),
(6, 2, 3, 1, 260000.00, 260000.00),
(7, 3, 6, 1, 11000000.00, 11000000.00),
(8, 4, 5, 2, 2100000.00, 4200000.00),
(9, 5, 10, 3, 600000.00, 1800000.00);

-- Purchase orders
INSERT INTO purchase_orders (id, po_no, supplier_id, po_date, status, total, notes, created_by, created_at) VALUES
(1, 'RIMA-PO-20260112-K901', 1, '2026-01-12', 'Received', 19100000.00, 'Stock replenishment for oxygen concentrators and patient monitors.', 4, '2026-01-12 10:00:00'),
(2, 'RIMA-PO-20260118-L222', 4, '2026-01-18', 'Received', 9000000.00, 'Laboratory equipment restock.', 4, '2026-01-18 12:00:00'),
(3, 'RIMA-PO-20260205-M045', 2, '2026-02-05', 'Partially Received', 4200000.00, 'Diagnostic devices for outreach and clinic orders.', 4, '2026-02-05 09:15:00'),
(4, 'RIMA-PO-20260215-N778', 3, '2026-02-15', 'Ordered', 17000000.00, 'Replacement delivery table and dental chair stock.', 4, '2026-02-15 16:45:00');

INSERT INTO purchase_items (id, purchase_id, product_id, quantity, received_quantity, unit_cost, line_total) VALUES
(1, 1, 1, 5, 5, 2800000.00, 14000000.00),
(2, 1, 2, 1, 1, 4500000.00, 4500000.00),
(3, 1, 9, 2, 2, 650000.00, 1300000.00),
(4, 2, 5, 4, 4, 1500000.00, 6000000.00),
(5, 2, 4, 1, 1, 6200000.00, 6200000.00),
(6, 3, 3, 10, 10, 180000.00, 1800000.00),
(7, 3, 10, 5, 2, 420000.00, 2100000.00),
(8, 4, 6, 1, 0, 8500000.00, 8500000.00),
(9, 4, 7, 1, 0, 12500000.00, 12500000.00);

-- Stock movements (reflecting receiving and one dispatched order)
INSERT INTO stock_movements (id, product_id, movement_type, quantity, reference_type, reference_id, notes, user_id, created_at) VALUES
(1, 1, 'IN', 5, 'PURCHASE', 1, 'Goods received', 5, '2026-01-16 09:00:00'),
(2, 2, 'IN', 1, 'PURCHASE', 1, 'Goods received', 5, '2026-01-16 09:05:00'),
(3, 9, 'IN', 2, 'PURCHASE', 1, 'Goods received', 5, '2026-01-16 09:10:00'),
(4, 5, 'IN', 4, 'PURCHASE', 2, 'Goods received', 5, '2026-01-22 14:00:00'),
(5, 4, 'IN', 1, 'PURCHASE', 2, 'Goods received', 5, '2026-01-22 14:10:00'),
(6, 3, 'IN', 10, 'PURCHASE', 3, 'Goods received', 5, '2026-02-08 10:30:00'),
(7, 10, 'IN', 2, 'PURCHASE', 3, 'Goods received (partial)', 5, '2026-02-08 10:35:00'),
(8, 1, 'OUT', 2, 'ORDER', 1, 'Order dispatched', 6, '2026-01-21 08:30:00'),
(9, 2, 'OUT', 1, 'ORDER', 1, 'Order dispatched', 6, '2026-01-21 08:30:00'),
(10, 3, 'OUT', 5, 'ORDER', 1, 'Order dispatched', 6, '2026-01-21 08:30:00'),
(11, 9, 'OUT', 1, 'ORDER', 1, 'Order dispatched', 6, '2026-01-21 08:30:00'),
(12, 8, 'ADJUSTMENT', -1, 'MANUAL', NULL, 'Damaged packaging during inspection; item removed from sellable stock.', 5, '2026-02-12 11:00:00');

-- Deliveries
INSERT INTO deliveries (id, order_id, delivery_date, recipient, delivery_address, status, tracking_reference, notes, created_at) VALUES
(1, 1, '2026-01-21', 'Mr. John Mugisha (Stores)', 'Mulago National Referral Hospital, Kampala', 'Delivered', 'RIMA-DEL-20260121-01', 'Delivered and signed by hospital stores.', '2026-01-20 16:00:00'),
(2, 2, '2026-02-18', 'Sr. Agnes Nambooze', 'St. Francis Hospital Nsambya, Kampala', 'Pending', 'RIMA-DEL-20260218-02', 'Dispatch scheduled after customer confirmation.', '2026-02-16 09:00:00'),
(3, 5, '2026-02-16', 'Red Cross Field Coordinator', 'Uganda Red Cross Society, Rubaga Road, Kampala', 'Pending', 'RIMA-DEL-20260216-03', 'Partial dispatch planned; awaiting haemoglobin meter stock.', '2026-02-15 10:00:00');

-- Audit log sample
INSERT INTO audit_logs (id, user_id, action, details, ip_address, created_at) VALUES
(1, 1, 'SEED DEMO DATA', 'Loaded prototype sample data for RIMA system demonstration.', '127.0.0.1', '2026-02-20 08:00:00'),
(2, 3, 'CREATE ORDER', 'RIMA-SO-20260120-A101', '127.0.0.1', '2026-01-20 10:05:00'),
(3, 4, 'CREATE PURCHASE ORDER', 'RIMA-PO-20260112-K901', '127.0.0.1', '2026-01-12 10:00:00'),
(4, 5, 'RECEIVE GOODS', 'PO ID 1, quantity 5', '127.0.0.1', '2026-01-16 09:00:00'),
(5, 6, 'UPDATE DELIVERY', 'Delivery 1: Delivered', '127.0.0.1', '2026-01-21 08:35:00');

INSERT INTO settings (setting_key, setting_value) VALUES
('company_name', 'RIMA East Africa Limited'),
('company_location', 'Plot 247 (Access Building), 2nd Floor, Lubaga Road, Kampala, Uganda'),
('currency', 'UGX'),
('demo_password_note', 'Demo password for seeded users is Rima@2026Demo (change before any real use).');

SET FOREIGN_KEY_CHECKS = 1;
