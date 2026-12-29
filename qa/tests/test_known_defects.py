"""Test cases that fail because of a defect that is still open.

Each one describes the correct behaviour and is marked as an expected failure with its defect ID.
When a defect is fixed, its test passes, the run turns red, and the mark must be removed.
"""
import pytest
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait

from helpers import BASE, days_from_now, login, login_company, login_student, main_text, message, set_date


@pytest.mark.xfail(reason="BUG-01: names with a hyphen are refused", raises=AssertionError)
def test_tc15_name_with_hyphen_is_accepted(driver, site, unique):
    site.emails.append(unique["email"])
    driver.get(f"{BASE}/register.php")
    for field, value in {"name": "Noura Al-Harbi", "student_number": unique["number"], "email": unique["email"],
                         "major": "Computer Science", "gpa": "4", "password": "Student123",
                         "confirm": "Student123"}.items():
        driver.find_element(By.ID, field).send_keys(value)
    driver.find_element(By.CSS_SELECTOR, "form button.btn").click()
    WebDriverWait(driver, 10).until(lambda d: "/login.php" in d.current_url or "must contain letters" in main_text(d))
    errors = [e.text for e in driver.find_elements(By.CSS_SELECTOR, ".field-error") if e.text]
    assert errors == []


@pytest.mark.xfail(reason="BUG-02: + and # are refused in a position title", raises=AssertionError)
def test_tc16_position_with_plus_sign_is_accepted(driver, site, unique):
    login_company(driver)
    driver.get(f"{BASE}/company.php?tab=new")
    driver.find_element(By.ID, "position").send_keys(f"C++ Developer {unique['tag']}")
    driver.find_element(By.ID, "city").send_keys("Riyadh")
    driver.find_element(By.ID, "min_gpa").send_keys("3")
    set_date(driver, "deadline", days_from_now(30))
    driver.find_element(By.XPATH, "//button[text()='Publish']").click()
    # wait for the answer of the server: the green message or an error under a field
    WebDriverWait(driver, 10).until(lambda d: "Opportunity published." in d.page_source
                                    or "invalid characters" in d.page_source)
    assert "invalid characters" not in driver.page_source


@pytest.mark.xfail(reason="BUG-03: a GPA of 3.999 is rounded up to 4.00", raises=AssertionError)
def test_tc17_gpa_is_not_rounded_up_to_the_minimum(driver, site, unique):
    student = site.add_student(unique["email"], unique["number"], gpa="3.999")
    opportunity = site.add_opportunity(unique["tag"], min_gpa="4.00")
    login_student(driver, student)
    driver.get(f"{BASE}/apply.php?id={opportunity}")
    assert not driver.find_elements(By.ID, "cv")


@pytest.mark.xfail(reason="BUG-04: a deleted student stays logged in", raises=AssertionError)
def test_tc18_deleted_student_is_logged_out(driver, site, unique):
    student = site.add_student(unique["email"], unique["number"])
    login_student(driver, student)
    site.delete_user(student[0])
    driver.refresh()
    assert "/login.php" in driver.current_url


@pytest.mark.xfail(reason="BUG-05: no limit on wrong passwords", raises=AssertionError)
def test_tc19_login_is_locked_after_many_wrong_passwords(driver, site, unique):
    student = site.add_student(unique["email"], unique["number"])
    for _ in range(10):
        login(driver, (student[0], "Wrong12345"))
        message(driver)
    login(driver, student)
    WebDriverWait(driver, 10).until(lambda d: "Welcome, Test Student" in d.page_source
                                    or d.find_elements(By.CSS_SELECTOR, "main .alert.err"))
    assert "/student.php" not in driver.current_url
