-- Run on the database server after importing internlink.sql.
-- Creates the only account the Business tier uses to connect over the network.
-- Least privilege: it can only EXECUTE the stored procedures, it cannot read or change tables directly.
-- Replace CHANGE_ME with a strong password and use the same value for DB_PASS.
CREATE USER 'remote_user'@'%' IDENTIFIED BY 'CHANGE_ME';
GRANT EXECUTE ON internlink.* TO 'remote_user'@'%';
FLUSH PRIVILEGES;
