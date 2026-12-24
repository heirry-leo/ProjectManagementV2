CREATE DATABASE IF NOT EXISTS project_management_v2;
USE project_management_v2;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS audit_logs, task_dependencies, project_tasks, deadline_rules, task_templates, workflow_stages, projects, project_statuses, project_types, brands, clients, users, role_permissions, permissions, roles, departments;
SET FOREIGN_KEY_CHECKS = 1;

-- SYSTEM & AUTH
CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    department_id INT NULL,
    FOREIGN KEY (department_id) REFERENCES departments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    department_id INT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id),
    FOREIGN KEY (department_id) REFERENCES departments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CORE ENTITIES
CREATE TABLE clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    contact_person VARCHAR(255) NULL,
    email VARCHAR(150) NULL,
    phone VARCHAR(50) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE brands (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WORKFLOW ENGINE
CREATE TABLE project_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE project_statuses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    sequence_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    project_type_id INT NOT NULL,
    status_id INT NOT NULL,
    client_id INT NULL,
    brand_id INT NULL,
    region ENUM('Sabah', 'Sarawak', 'WM') NULL,
    location VARCHAR(255) NULL,
    proposal_submission_date DATE NULL,
    event_start_date DATE NULL,
    event_end_date DATE NULL,
    rental_start_date DATE NULL,
    rental_end_date DATE NULL,
    delivery_date DATE NULL,
    pallet_size VARCHAR(100) NULL,
    number_of_pallet INT NULL,
    onedrive_link VARCHAR(255) NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_type_id) REFERENCES project_types(id),
    FOREIGN KEY (status_id) REFERENCES project_statuses(id),
    FOREIGN KEY (client_id) REFERENCES clients(id),
    FOREIGN KEY (brand_id) REFERENCES brands(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE workflow_stages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_type_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    sequence_order INT NOT NULL DEFAULT 0,
    FOREIGN KEY (project_type_id) REFERENCES project_types(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE task_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    workflow_stage_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    department_id INT NULL,
    default_role_id INT NULL,
    is_mandatory TINYINT(1) DEFAULT 1,
    FOREIGN KEY (workflow_stage_id) REFERENCES workflow_stages(id) ON DELETE CASCADE,
    FOREIGN KEY (department_id) REFERENCES departments(id),
    FOREIGN KEY (default_role_id) REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE deadline_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task_template_id INT NOT NULL,
    base_date_field ENUM('proposal_submission_date', 'event_start_date', 'event_end_date', 'rental_start_date', 'rental_end_date', 'delivery_date') NOT NULL,
    offset_days INT NOT NULL,
    offset_direction ENUM('before', 'after') NOT NULL DEFAULT 'before',
    FOREIGN KEY (task_template_id) REFERENCES task_templates(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE project_tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    task_template_id INT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    department_id INT NULL,
    assigned_to INT NULL,
    status ENUM('NOT_STARTED', 'IN_PROGRESS', 'PENDING_APPROVAL', 'BLOCKED', 'COMPLETED', 'OVERDUE', 'CANCELLED') DEFAULT 'NOT_STARTED',
    start_date DATE NULL,
    due_date DATE NULL,
    actual_completion_date DATE NULL,
    approval_status ENUM('pending', 'approved', 'rejected') NULL,
    remarks TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (task_template_id) REFERENCES task_templates(id),
    FOREIGN KEY (department_id) REFERENCES departments(id),
    FOREIGN KEY (assigned_to) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE task_dependencies (
    task_id INT NOT NULL,
    depends_on_task_id INT NOT NULL,
    PRIMARY KEY (task_id, depends_on_task_id),
    FOREIGN KEY (task_id) REFERENCES project_tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (depends_on_task_id) REFERENCES project_tasks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(255) NOT NULL,
    entity_type VARCHAR(50) NOT NULL,
    entity_id INT NOT NULL,
    details TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- INSERT BASIC DATA
INSERT INTO departments (id, name) VALUES 
(1, 'Management'), (2, 'Business Development'), (3, 'Planning'), 
(4, 'Production'), (5, 'Design'), (6, 'Procurement'), 
(7, 'HR'), (8, 'IT'), (9, 'Finance'), (10, 'Data');

INSERT INTO roles (id, name, department_id) VALUES 
(1, 'Admin', 8), (2, 'General Director', 1), (3, 'BD Manager', 2), 
(4, 'Project Manager', 3), (5, 'Planner', 3), (6, 'Production Manager', 4), 
(7, 'Designer', 5), (8, 'Procurement Exec', 6), (9, 'HR Exec', 7), 
(10, 'Finance Exec', 9);

INSERT INTO users (role_id, department_id, full_name, email, password_hash) VALUES 
(1, 8, 'Super Admin', 'admin@example.com', 'admin'); -- Will be hashed by app if needed

INSERT INTO project_types (id, name, description) VALUES 
(1, 'Event', 'Full event pipeline'), 
(2, 'Outlet Campaign', 'Outlet specific workflow'),
(3, 'Warehouse', 'Warehouse rental pipeline'), 
(4, 'Printing / Branding', 'Printing and branding pipeline'),
(5, 'Roving', 'Roving project pipeline'), 
(6, 'Roadshow', 'Roadshow project pipeline');

INSERT INTO project_statuses (id, name, sequence_order) VALUES 
(1, 'DRAFT', 1), (2, 'NEW PROJECT', 2), (3, 'PREPARATION', 3), (4, 'PROPOSAL', 4),
(5, 'QUOTATION', 5), (6, 'PENDING_APPROVAL', 6), (7, 'SENT_TO_CLIENT', 7),
(8, 'QUOTATION_SIGNED', 8), (9, 'PO_RECEIVED', 9), (10, 'SETUP', 10),
(11, 'EXECUTION', 11), (12, 'COMPLETED', 12), (13, 'FAILED', 13);
USE project_management_v2;

-- Insert Workflow Stages for Event (project_type_id = 1)
INSERT INTO workflow_stages (project_type_id, name, sequence_order) VALUES
(1, 'Pre-sales', 1),
(1, 'Preparation', 2),
(1, 'Execution', 3),
(1, 'Post-Event', 4);

-- Insert Task Templates for Event
INSERT INTO task_templates (workflow_stage_id, title, description, department_id, default_role_id) VALUES
(1, 'Internal Meeting', 'Internal meeting before proposal', 3, 5), -- Planner
(1, 'Prepare Proposal', 'Prepare proposal', 2, 3), -- BD
(1, 'Design & Sketchup', 'Provide design input and sketchup', 5, 7), -- Designer
(1, 'Procurement', 'List 3 options for procurement', 6, 8), -- Procurement
(1, 'Quotation', 'Generate and review quotation', 1, 2), -- GD
(1, 'Send to Client', 'Send finalized quotation to client', 2, 3), 
(2, 'Project Checklist', 'SO VS PLAN, Activation forms, tools', 3, 5),
(2, 'Setup & Fabrication Review', 'Monitor setup vendor and actual cost', 4, 6),
(2, 'Rehearsal', 'Client rehearsal', 4, 6),
(3, 'Event Day Execution', 'Promoter and crew monitoring', 4, 6),
(4, 'Postmortem', 'Internal postmortem', 3, 5),
(4, 'Closure Report', 'Final closure report', 3, 5),
(4, 'Invoice & Payment Tracking', 'Issue invoice and track payment', 9, 10);

-- Insert Deadline Rules for Event Tasks
-- internal meeting: -14 days from proposal sub
INSERT INTO deadline_rules (task_template_id, base_date_field, offset_days, offset_direction)
VALUES (1, 'proposal_submission_date', 14, 'before');

-- prepare proposal: -13 days
INSERT INTO deadline_rules (task_template_id, base_date_field, offset_days, offset_direction)
VALUES (2, 'proposal_submission_date', 13, 'before');

-- design: -11 days
INSERT INTO deadline_rules (task_template_id, base_date_field, offset_days, offset_direction)
VALUES (3, 'proposal_submission_date', 11, 'before');

-- procurement: -8 days
INSERT INTO deadline_rules (task_template_id, base_date_field, offset_days, offset_direction)
VALUES (4, 'proposal_submission_date', 8, 'before');

-- quotation: -4 days
INSERT INTO deadline_rules (task_template_id, base_date_field, offset_days, offset_direction)
VALUES (5, 'proposal_submission_date', 4, 'before');

-- Send to client: -1 day
INSERT INTO deadline_rules (task_template_id, base_date_field, offset_days, offset_direction)
VALUES (6, 'proposal_submission_date', 1, 'before');

-- Project checklist: -45 days from event start
INSERT INTO deadline_rules (task_template_id, base_date_field, offset_days, offset_direction)
VALUES (7, 'event_start_date', 45, 'before');

-- Rehearsal: -14 days from event start
INSERT INTO deadline_rules (task_template_id, base_date_field, offset_days, offset_direction)
VALUES (9, 'event_start_date', 14, 'before');

-- Event Day: 0 days from event start
INSERT INTO deadline_rules (task_template_id, base_date_field, offset_days, offset_direction)
VALUES (10, 'event_start_date', 0, 'before');

-- Postmortem: +3 days from event end
INSERT INTO deadline_rules (task_template_id, base_date_field, offset_days, offset_direction)
VALUES (11, 'event_end_date', 3, 'after');

-- Closure report: +4 days from event end
INSERT INTO deadline_rules (task_template_id, base_date_field, offset_days, offset_direction)
VALUES (12, 'event_end_date', 4, 'after');

-- PHASE 2 TABLES: Pre-Sales, Design, Procurement, Quotations, Financials

CREATE TABLE meetings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    meeting_type ENUM('internal', 'client') DEFAULT 'internal',
    meeting_date DATE NOT NULL,
    meeting_time TIME NULL,
    pic_id INT NULL,
    agenda TEXT NULL,
    minutes TEXT NULL,
    status ENUM('scheduled', 'completed', 'cancelled') DEFAULT 'scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (pic_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE proposals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    proposal_link VARCHAR(255) NULL,
    status ENUM('draft', 'submitted', 'approved', 'rejected') DEFAULT 'draft',
    pic_id INT NULL,
    follow_up_date DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (pic_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE designs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    design_requirement TEXT NULL,
    version_number INT DEFAULT 1,
    sketchup_link VARCHAR(255) NULL,
    working_file_link VARCHAR(255) NULL,
    client_feedback TEXT NULL,
    status ENUM('draft', 'review', 'approved', 'rejected') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE procurement_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    item_name VARCHAR(255) NOT NULL,
    quantity INT DEFAULT 1,
    unit VARCHAR(50) NULL,
    option1_vendor VARCHAR(255) NULL,
    option1_cost DECIMAL(12,2) NULL,
    option2_vendor VARCHAR(255) NULL,
    option2_cost DECIMAL(12,2) NULL,
    option3_vendor VARCHAR(255) NULL,
    option3_cost DECIMAL(12,2) NULL,
    recommended_option INT NULL COMMENT '1, 2, or 3',
    recommendation_reason TEXT NULL,
    remarks TEXT NULL,
    approval_status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    approved_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quotations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    quotation_number VARCHAR(100) NULL,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    version_number INT DEFAULT 1,
    status ENUM('draft', 'pending_gd_approval', 'approved', 'sent_to_client', 'signed', 'rejected') DEFAULT 'draft',
    gd_approval_by INT NULL,
    signed_date DATE NULL,
    revision_reason TEXT NULL,
    pic_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (gd_approval_by) REFERENCES users(id),
    FOREIGN KEY (pic_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE financials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    po_number VARCHAR(100) NULL,
    po_amount DECIMAL(12,2) NULL,
    po_date DATE NULL,
    po_received_date DATE NULL,
    po_attachment VARCHAR(255) NULL,
    so_onedrive_link VARCHAR(255) NULL,
    planned_budget DECIMAL(12,2) DEFAULT 0.00,
    actual_spend DECIMAL(12,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- PHASE 3 TABLES: Campaigns, Outlets, Promoters, Execution Monitoring

CREATE TABLE campaign_weeks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    week_number INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status ENUM('planning', 'active', 'completed') DEFAULT 'planning',
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE outlets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    location VARCHAR(255) NULL,
    contact_person VARCHAR(100) NULL,
    contact_number VARCHAR(50) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activation_forms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    campaign_week_id INT NOT NULL,
    outlet_id INT NOT NULL,
    approval_status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    booth_installation_date DATE NULL,
    activation_status ENUM('upcoming', 'pending_approval', 'approved', 'ready', 'activated', 'completed', 'overdue') DEFAULT 'upcoming',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (campaign_week_id) REFERENCES campaign_weeks(id) ON DELETE CASCADE,
    FOREIGN KEY (outlet_id) REFERENCES outlets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE jobs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    activation_form_id INT NOT NULL,
    job_code VARCHAR(100) NOT NULL UNIQUE COMMENT 'Format: CAMPAIGN_OUTLET_WEEK',
    status ENUM('pending', 'in_progress', 'completed', 'issues') DEFAULT 'pending',
    sales_amount DECIMAL(12,2) DEFAULT 0.00,
    stock_count INT DEFAULT 0,
    issues_reported TEXT NULL,
    photos_link VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (activation_form_id) REFERENCES activation_forms(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE workers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    type ENUM('promoter', 'crew') NOT NULL,
    phone VARCHAR(50) NULL,
    status ENUM('active', 'inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE job_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id INT NOT NULL,
    worker_id INT NOT NULL,
    assigned_date DATE NOT NULL,
    attendance_status ENUM('present', 'absent', 'late') NULL,
    working_hours DECIMAL(5,2) DEFAULT 0.00,
    ot_hours DECIMAL(5,2) DEFAULT 0.00,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE trainings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    training_date DATE NOT NULL,
    training_time TIME NOT NULL,
    location VARCHAR(255) NULL,
    pic_id INT NULL,
    status ENUM('scheduled', 'completed', 'cancelled') DEFAULT 'scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (pic_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE training_participants (
    training_id INT NOT NULL,
    worker_id INT NOT NULL,
    attendance_status ENUM('present', 'absent') NULL,
    PRIMARY KEY (training_id, worker_id),
    FOREIGN KEY (training_id) REFERENCES trainings(id) ON DELETE CASCADE,
    FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- PHASES 4 & 5 TABLES: Execution, Inventory, Reports, Invoicing

CREATE TABLE quality_checks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    check_category ENUM('audio', 'structure', 'wiring', 'safety', 'equipment', 'fabrication') NOT NULL,
    pic_id INT NULL,
    inspection_datetime DATETIME NOT NULL,
    result ENUM('pass', 'fail', 'rework') NOT NULL,
    remarks TEXT NULL,
    photo_link VARCHAR(255) NULL,
    corrective_action TEXT NULL,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (pic_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rehearsals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL UNIQUE,
    rehearsal_datetime DATETIME NULL,
    venue VARCHAR(255) NULL,
    issues_found TEXT NULL,
    action_items TEXT NULL,
    approval_status ENUM('pending', 'approved') DEFAULT 'pending',
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE dismantling_inventory (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    dismantle_datetime DATETIME NULL,
    headcount INT DEFAULT 0,
    packing_status ENUM('pending', 'in_progress', 'completed') DEFAULT 'pending',
    loading_status ENUM('pending', 'in_progress', 'completed') DEFAULT 'pending',
    returned_to_warehouse TINYINT(1) DEFAULT 0,
    condition_notes TEXT NULL,
    needs_refabrication TINYINT(1) DEFAULT 0,
    pic_signature VARCHAR(100) NULL,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    report_type ENUM('weekly_wip', 'activation', 'closure', 'postmortem') NOT NULL,
    report_link VARCHAR(255) NOT NULL,
    submitted_date DATE NOT NULL,
    submitted_by INT NOT NULL,
    status ENUM('draft', 'submitted', 'approved') DEFAULT 'submitted',
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (submitted_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    invoice_number VARCHAR(100) NOT NULL UNIQUE,
    amount DECIMAL(12,2) NOT NULL,
    invoice_date DATE NOT NULL,
    payment_term INT NOT NULL COMMENT '30, 60, or 90 days',
    due_date DATE NOT NULL,
    payment_status ENUM('pending', 'paid', 'overdue') DEFAULT 'pending',
    payment_date DATE NULL,
    outstanding_amount DECIMAL(12,2) NOT NULL,
    late_charge DECIMAL(12,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- PHASE 7 TABLES: Risk, Notifications, Escalations, Automation

ALTER TABLE projects ADD COLUMN current_risk_level ENUM('LOW', 'MEDIUM', 'HIGH', 'CRITICAL') DEFAULT 'LOW';
ALTER TABLE projects ADD COLUMN risk_reasons TEXT NULL;

CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    action_link VARCHAR(255) NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notification_preferences (
    user_id INT PRIMARY KEY,
    email_enabled TINYINT(1) DEFAULT 1,
    in_app_enabled TINYINT(1) DEFAULT 1,
    daily_summary TINYINT(1) DEFAULT 1,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE escalations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    trigger_type VARCHAR(100) NOT NULL,
    escalated_from_role INT NULL,
    escalated_to_role INT NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('active', 'resolved') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE automation_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_name VARCHAR(100) NOT NULL,
    status ENUM('success', 'failed') NOT NULL,
    records_processed INT DEFAULT 0,
    error_message TEXT NULL,
    executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
