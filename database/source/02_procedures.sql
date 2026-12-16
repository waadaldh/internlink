-- =============================================================
-- InternLink - 2) Stored procedures
-- The Data Access Layer calls ONLY these procedures (no raw SQL).
-- =============================================================
USE internlink;
DELIMITER $$

-- ---------------------------------------------------------------
-- USERS / STUDENTS
-- ---------------------------------------------------------------

-- CREATE: company or admin account
CREATE PROCEDURE sp_user_create(IN p_name VARCHAR(100), IN p_email VARCHAR(120),
                                IN p_hash VARCHAR(255), IN p_role VARCHAR(10))
BEGIN
  INSERT INTO users (name, email, password_hash, role) VALUES (p_name, p_email, p_hash, p_role);
  SELECT LAST_INSERT_ID() AS id;
END$$

-- CREATE: student account (users + students in one transaction)
CREATE PROCEDURE sp_student_create(IN p_name VARCHAR(100), IN p_email VARCHAR(120),
                                   IN p_hash VARCHAR(255), IN p_number VARCHAR(20),
                                   IN p_major VARCHAR(60), IN p_gpa DECIMAL(3,2))
BEGIN
  DECLARE new_id INT;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;
  START TRANSACTION;
    INSERT INTO users (name, email, password_hash, role) VALUES (p_name, p_email, p_hash, 'student');
    SET new_id = LAST_INSERT_ID();
    INSERT INTO students (user_id, student_number, major, gpa) VALUES (new_id, p_number, p_major, p_gpa);
  COMMIT;
  SELECT new_id AS id;
END$$

-- READ: account by e-mail (login)
CREATE PROCEDURE sp_user_get_by_email(IN p_email VARCHAR(120))
BEGIN
  SELECT user_id, name, email, password_hash, role FROM users WHERE email = p_email;
END$$

-- READ: account by id
CREATE PROCEDURE sp_user_get_by_id(IN p_id INT)
BEGIN
  SELECT user_id, name, email, password_hash, role FROM users WHERE user_id = p_id;
END$$

-- READ: one student with student data
CREATE PROCEDURE sp_student_get(IN p_id INT)
BEGIN
  SELECT u.user_id, u.name, u.email, u.password_hash, s.student_number, s.major, s.gpa
  FROM users u JOIN students s ON s.user_id = u.user_id
  WHERE u.user_id = p_id;
END$$

-- READ: all students
CREATE PROCEDURE sp_students_get_all()
BEGIN
  SELECT u.user_id, u.name, u.email, u.password_hash, s.student_number, s.major, s.gpa
  FROM users u JOIN students s ON s.user_id = u.user_id
  ORDER BY u.name;
END$$

-- READ: all companies
CREATE PROCEDURE sp_companies_get_all()
BEGIN
  SELECT user_id, name, email, password_hash, role FROM users
  WHERE role = 'company' ORDER BY name;
END$$

-- READ: is this e-mail already used? (unique check)
CREATE PROCEDURE sp_user_email_exists(IN p_email VARCHAR(120))
BEGIN
  SELECT COUNT(*) AS total FROM users WHERE email = p_email;
END$$

-- READ: is this student number already used? (unique check)
CREATE PROCEDURE sp_student_number_exists(IN p_number VARCHAR(20))
BEGIN
  SELECT COUNT(*) AS total FROM students WHERE student_number = p_number;
END$$

-- DELETE: account (related rows are removed by ON DELETE CASCADE)
CREATE PROCEDURE sp_user_delete(IN p_id INT)
BEGIN
  DELETE FROM users WHERE user_id = p_id AND role <> 'admin';
  SELECT ROW_COUNT() AS affected;
END$$

-- ---------------------------------------------------------------
-- OPPORTUNITIES (main entity - full CRUD)
-- ---------------------------------------------------------------

-- CREATE
CREATE PROCEDURE sp_opportunity_create(IN p_company INT, IN p_position VARCHAR(100),
                                       IN p_city VARCHAR(60), IN p_min_gpa DECIMAL(3,2),
                                       IN p_deadline DATE)
BEGIN
  INSERT INTO opportunities (company_id, position, city, min_gpa, deadline)
  VALUES (p_company, p_position, p_city, p_min_gpa, p_deadline);
  SELECT LAST_INSERT_ID() AS id;
END$$

-- READ: all opportunities with company name
CREATE PROCEDURE sp_opportunities_get_all()
BEGIN
  SELECT o.*, u.name AS company_name,
         (SELECT COUNT(*) FROM applications a WHERE a.opportunity_id = o.opportunity_id) AS applications_count
  FROM opportunities o JOIN users u ON u.user_id = o.company_id
  ORDER BY o.deadline;
END$$

-- READ: one opportunity
CREATE PROCEDURE sp_opportunity_get(IN p_id INT)
BEGIN
  SELECT o.*, u.name AS company_name,
         (SELECT COUNT(*) FROM applications a WHERE a.opportunity_id = o.opportunity_id) AS applications_count
  FROM opportunities o JOIN users u ON u.user_id = o.company_id
  WHERE o.opportunity_id = p_id;
END$$

-- READ: opportunities of one company
CREATE PROCEDURE sp_opportunities_get_by_company(IN p_company INT)
BEGIN
  SELECT o.*, u.name AS company_name,
         (SELECT COUNT(*) FROM applications a WHERE a.opportunity_id = o.opportunity_id) AS applications_count
  FROM opportunities o JOIN users u ON u.user_id = o.company_id
  WHERE o.company_id = p_company
  ORDER BY o.deadline;
END$$

-- UPDATE (only the company that owns the opportunity)
CREATE PROCEDURE sp_opportunity_update(IN p_id INT, IN p_company INT, IN p_position VARCHAR(100),
                                       IN p_city VARCHAR(60), IN p_min_gpa DECIMAL(3,2),
                                       IN p_deadline DATE)
BEGIN
  UPDATE opportunities
  SET position = p_position, city = p_city, min_gpa = p_min_gpa, deadline = p_deadline
  WHERE opportunity_id = p_id AND company_id = p_company;
  SELECT ROW_COUNT() AS affected;
END$$

-- DELETE (only the company that owns the opportunity)
CREATE PROCEDURE sp_opportunity_delete(IN p_id INT, IN p_company INT)
BEGIN
  DELETE FROM opportunities WHERE opportunity_id = p_id AND company_id = p_company;
  SELECT ROW_COUNT() AS affected;
END$$

-- ---------------------------------------------------------------
-- APPLICATIONS
-- ---------------------------------------------------------------

-- CREATE
CREATE PROCEDURE sp_application_create(IN p_opportunity INT, IN p_student INT,
                                       IN p_cv VARCHAR(255), IN p_note TEXT)
BEGIN
  INSERT INTO applications (opportunity_id, student_id, cv_file, note)
  VALUES (p_opportunity, p_student, p_cv, p_note);
  SELECT LAST_INSERT_ID() AS id;
END$$

-- READ: one application with details
CREATE PROCEDURE sp_application_get(IN p_id INT)
BEGIN
  SELECT a.*, o.position, o.company_id, c.name AS company_name, su.name AS student_name, s.major, s.gpa
  FROM applications a
  JOIN opportunities o ON o.opportunity_id = a.opportunity_id
  JOIN users c         ON c.user_id = o.company_id
  JOIN students s      ON s.user_id = a.student_id
  JOIN users su        ON su.user_id = a.student_id
  WHERE a.application_id = p_id;
END$$

-- READ: applications of one student
CREATE PROCEDURE sp_applications_get_by_student(IN p_student INT)
BEGIN
  SELECT a.*, o.position, o.company_id, c.name AS company_name, su.name AS student_name, s.major, s.gpa
  FROM applications a
  JOIN opportunities o ON o.opportunity_id = a.opportunity_id
  JOIN users c         ON c.user_id = o.company_id
  JOIN students s      ON s.user_id = a.student_id
  JOIN users su        ON su.user_id = a.student_id
  WHERE a.student_id = p_student
  ORDER BY a.applied_at DESC;
END$$

-- READ: applications on the opportunities of one company
CREATE PROCEDURE sp_applications_get_by_company(IN p_company INT)
BEGIN
  SELECT a.*, o.position, o.company_id, c.name AS company_name, su.name AS student_name, s.major, s.gpa
  FROM applications a
  JOIN opportunities o ON o.opportunity_id = a.opportunity_id
  JOIN users c         ON c.user_id = o.company_id
  JOIN students s      ON s.user_id = a.student_id
  JOIN users su        ON su.user_id = a.student_id
  WHERE o.company_id = p_company
  ORDER BY a.applied_at DESC;
END$$

-- READ: did the student already apply to this opportunity?
CREATE PROCEDURE sp_application_exists(IN p_opportunity INT, IN p_student INT)
BEGIN
  SELECT COUNT(*) AS total FROM applications
  WHERE opportunity_id = p_opportunity AND student_id = p_student;
END$$

-- READ: number of open applications (Submitted / Under Review) of a student
CREATE PROCEDURE sp_applications_count_open(IN p_student INT)
BEGIN
  SELECT COUNT(*) AS total FROM applications
  WHERE student_id = p_student AND status IN ('Submitted', 'Under Review');
END$$

-- UPDATE: status
CREATE PROCEDURE sp_application_update_status(IN p_id INT, IN p_status VARCHAR(20))
BEGIN
  UPDATE applications SET status = p_status WHERE application_id = p_id;
  SELECT ROW_COUNT() AS affected;
END$$

-- UPDATE: company decision (Accepted / Rejected) and note
CREATE PROCEDURE sp_application_save_decision(IN p_id INT, IN p_status VARCHAR(20), IN p_note TEXT)
BEGIN
  UPDATE applications SET status = p_status, company_note = p_note WHERE application_id = p_id;
  SELECT ROW_COUNT() AS affected;
END$$

DELIMITER ;
