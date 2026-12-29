"""Login, registration and access by role (FR1, FR2, FR3, FR10, BR1)."""
from selenium.webdriver.common.by import By

from helpers import BASE, STUDENT, field_error, login, login_company, login_student, main_text, message, wait_url


def test_tc01_student_login_valid(driver):
    login_student(driver, STUDENT)
    assert "Welcome, Sara Ahmed" in main_text(driver)


def test_tc02_student_login_wrong_password(driver):
    login(driver, (STUDENT[0], "Wrong12345"))
    assert message(driver) == "Invalid email or password."
    assert "/login.php" in driver.current_url


def test_tc04_login_empty_fields(driver):
    driver.get(f"{BASE}/login.php")
    driver.find_element(By.CSS_SELECTOR, "form button.btn").click()
    assert field_error(driver, "email") == "This field is required."
    assert field_error(driver, "password") == "This field is required."


def test_tc05_company_login_valid(driver):
    login_company(driver)
    assert "Tech Solutions Co." in main_text(driver)


def test_tc06_guest_cannot_open_student_page(driver):
    driver.get(f"{BASE}/student.php")
    wait_url(driver, "/login.php")


def test_tc07_student_cannot_open_admin_page(driver):
    login_student(driver, STUDENT)
    driver.get(f"{BASE}/admin.php")
    wait_url(driver, "/staff-login.php")


def test_tc10_student_id_must_be_9_digits(driver):
    driver.get(f"{BASE}/register.php")
    driver.find_element(By.ID, "student_number").send_keys("12345")
    driver.find_element(By.CSS_SELECTOR, "form button.btn").click()
    assert field_error(driver, "student_number") == "Student ID must be exactly 9 digits."
