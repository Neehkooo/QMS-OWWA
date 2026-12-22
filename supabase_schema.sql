-- supabase_schema.sql
-- OWWA Region 1 PACD & Migrant's Brew QMS - PostgreSQL Schema for Supabase
-- Run this in Supabase Dashboard -> SQL Editor if you want to pre-create tables manually.

CREATE TABLE IF NOT EXISTS queues (
    id SERIAL PRIMARY KEY,
    ticket_num INT NOT NULL,
    queue_date DATE NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    full_name VARCHAR(255) NULL,
    contact_num VARCHAR(50) NULL,
    gender VARCHAR(10) NOT NULL DEFAULT 'Male' CHECK (gender IN ('Male', 'Female')),
    ofw_category VARCHAR(20) NOT NULL DEFAULT 'Land-Based' CHECK (ofw_category IN ('Land-Based', 'Sea-Based')),
    service_type VARCHAR(10) NOT NULL DEFAULT 'PA' CHECK (service_type IN ('PA', 'CASH')),
    is_priority SMALLINT NOT NULL DEFAULT 0,
    priority_type VARCHAR(30) NULL,
    priority_note VARCHAR(100) NULL,
    companion_count INT NOT NULL DEFAULT 0,
    counter_id INT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'waiting' CHECK (status IN ('waiting', 'serving', 'completed', 'cancelled')),
    called_count INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    called_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL
);

CREATE INDEX IF NOT EXISTS idx_queues_date_status ON queues (queue_date, status);
CREATE INDEX IF NOT EXISTS idx_queues_counter ON queues (counter_id);

CREATE TABLE IF NOT EXISTS pacd_service_catalog (
    id SERIAL PRIMARY KEY,
    category VARCHAR(100) NOT NULL,
    service_name VARCHAR(255) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active SMALLINT NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS pacd_client_services (
    id SERIAL PRIMARY KEY,
    queue_id INT NOT NULL,
    service_id INT NULL,
    service_category VARCHAR(100) NOT NULL,
    service_name VARCHAR(255) NOT NULL,
    action_type VARCHAR(20) NOT NULL DEFAULT 'Inquired' CHECK (action_type IN ('Inquired', 'Offered', 'Availed')),
    gender VARCHAR(10) NOT NULL DEFAULT 'Male' CHECK (gender IN ('Male', 'Female')),
    ofw_category VARCHAR(20) NOT NULL DEFAULT 'Land-Based' CHECK (ofw_category IN ('Land-Based', 'Sea-Based')),
    companion_count INT NOT NULL DEFAULT 0,
    counter_id INT NULL,
    duty_officer VARCHAR(100) NULL,
    remarks TEXT NULL,
    service_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_pcs_date_cat ON pacd_client_services (service_date, service_category);
CREATE INDEX IF NOT EXISTS idx_pcs_queue ON pacd_client_services (queue_id);

CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS counters (
    id INT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    duty_officer VARCHAR(150) NULL,
    current_queue_id INT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS system_events (
    id SERIAL PRIMARY KEY,
    counter_id INT NOT NULL,
    ticket_num INT NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    event_type VARCHAR(20) NOT NULL CHECK (event_type IN ('called', 'recalled', 'reset')),
    service_type VARCHAR(10) NOT NULL DEFAULT 'PA' CHECK (service_type IN ('PA', 'CASH')),
    is_priority SMALLINT NOT NULL DEFAULT 0,
    priority_type VARCHAR(30) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_sysev_created ON system_events (created_at);

CREATE TABLE IF NOT EXISTS duty_officers (
    id SERIAL PRIMARY KEY,
    name VARCHAR(150) NOT NULL UNIQUE,
    designation VARCHAR(150) NULL,
    is_active SMALLINT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS admin_users (
    id SERIAL PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL
);

-- Seed counters
INSERT INTO counters (id, name, current_queue_id) VALUES
    (1, 'Counter 1', NULL),
    (2, 'Counter 2', NULL),
    (3, 'Cash Counter', NULL)
ON CONFLICT (id) DO NOTHING;

-- Seed default settings
INSERT INTO settings (setting_key, setting_value, updated_at) VALUES
    ('auto_reset_enabled', '1', NOW()),
    ('auto_reset_time', '08:00', NOW())
ON CONFLICT (setting_key) DO NOTHING;

-- Seed default duty officers
INSERT INTO duty_officers (name, designation) VALUES
    ('VIRNA AGBAYANI', 'OWWO II'),
    ('DOLLY CAMACHO', 'OWWO III'),
    ('RACQUEL CAOILE', 'AO V'),
    ('DONNA KAE AGSAULIO', 'CLERK II'),
    ('GLENA AGUDERA', 'CLERK II'),
    ('GENALYN CAMPOS', 'CLERK II'),
    ('AARON PAUL ADVIENTO', 'CLERK II'),
    ('PRINCESS BASCO', 'CLERK II')
ON CONFLICT (name) DO NOTHING;

-- Seed service catalog if empty
INSERT INTO pacd_service_catalog (category, service_name, sort_order)
SELECT v.category, v.service_name, v.sort_order
FROM (VALUES
    ('EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM', 'Skills for Employment Scholarship Program (SESP)', 1),
    ('EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM', 'Seafarer''s Upgrading Program (SUP)', 2),
    ('EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM', 'Information Technology Training Program (ITTP)', 3),
    ('EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM', 'Education for Development Scholarship Program (EDSP)', 4),
    ('EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM', 'OFW Dependents Scholarship Program (ODSP)', 5),
    ('EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM', 'Education and Livelihood Assistance Program (ELAP) - Educ', 6),
    ('EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM', 'Congressional Migrant Workers Scholarship Program (CMWSP)', 7),
    ('EDUCATIONAL AND TRAINING & SCHOLARSHIPS PROGRAM', 'Tuloy Aral Program (TAP)', 8),
    ('SOCIAL PROTECTION AND WELFARE SERVICES', 'Welfare Case (RFA)', 9),
    ('SOCIAL PROTECTION AND WELFARE SERVICES', 'Pre-Departure Orientation Seminar (PDOS)', 10),
    ('SOCIAL PROTECTION AND WELFARE SERVICES', 'Balik-Pinas, Balik-Hanapbuhay', 11),
    ('SOCIAL PROTECTION AND WELFARE SERVICES', 'Education and Livelihood Assistance Program (ELAP) - Livelihood', 12),
    ('SOCIAL PROTECTION AND WELFARE SERVICES', 'SLP', 13),
    ('SOCIAL PROTECTION AND WELFARE SERVICES', 'Death and Burial Benefits', 14),
    ('SOCIAL PROTECTION AND WELFARE SERVICES', 'Supplemental Medical Assistance for OFWs (Medplus)', 15),
    ('SOCIAL PROTECTION AND WELFARE SERVICES', 'Regular Disability', 16),
    ('SOCIAL PROTECTION AND WELFARE SERVICES', 'WAP-Illness', 17),
    ('SOCIAL PROTECTION AND WELFARE SERVICES', 'WAP-Disability', 18),
    ('SOCIAL PROTECTION AND WELFARE SERVICES', 'WAP-Bereavement', 19),
    ('SOCIAL PROTECTION AND WELFARE SERVICES', 'WAP-Calamity', 20),
    ('SOCIAL PROTECTION AND WELFARE SERVICES', 'OWWA Rebate Program', 21),
    ('REPATRIATION RELATED SERVICES', 'Airport Assistance (RWO)', 22),
    ('REPATRIATION RELATED SERVICES', 'Halfway Home Accomodation', 23),
    ('REPATRIATION RELATED SERVICES', 'Medical Assistance / Ambulance Transpo', 24),
    ('REPATRIATION RELATED SERVICES', 'Domestic Transport of NOK', 25),
    ('REPATRIATION RELATED SERVICES', 'Funeral Transport', 26),
    ('REPATRIATION RELATED SERVICES', 'Special Financial Assistance (SFA) MU001 s 2026', 27),
    ('REPATRIATION RELATED SERVICES', 'Psycho-Social Counselling', 28),
    ('REPATRIATION RELATED SERVICES', 'Other SFA (Special Cases)', 29),
    ('MEMBERSHIP PROMOTION', 'COLLECTION', 30),
    ('MEMBERSHIP PROMOTION', 'ECARD', 31),
    ('MEMBERSHIP PROMOTION', '*CHECK RELEASES', 32),
    ('OTHERS', 'General Inquiry / Assistance', 33),
    ('OTHERS', 'Document Verification / Authentication', 34)
) AS v(category, service_name, sort_order)
WHERE NOT EXISTS (SELECT 1 FROM pacd_service_catalog LIMIT 1);

-- Enable Row-Level Security on all tables to block direct anon/publishable PostgREST access
-- (PHP connects as postgres via PDO, which bypasses RLS)
ALTER TABLE queues ENABLE ROW LEVEL SECURITY;
ALTER TABLE pacd_service_catalog ENABLE ROW LEVEL SECURITY;
ALTER TABLE pacd_client_services ENABLE ROW LEVEL SECURITY;
ALTER TABLE settings ENABLE ROW LEVEL SECURITY;
ALTER TABLE counters ENABLE ROW LEVEL SECURITY;
ALTER TABLE system_events ENABLE ROW LEVEL SECURITY;
ALTER TABLE duty_officers ENABLE ROW LEVEL SECURITY;
ALTER TABLE admin_users ENABLE ROW LEVEL SECURITY;
