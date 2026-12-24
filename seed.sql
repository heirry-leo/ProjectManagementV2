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
