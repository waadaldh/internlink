"""Shared settings and helpers for the UI tests."""
import os
import re
from datetime import date, timedelta

import requests
from selenium.common.exceptions import NoSuchElementException, StaleElementReferenceException
from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.ui import WebDriverWait

BASE = os.environ.get("BASE_URL", "http://localhost/internlink/PL").rstrip("/")

STUDENT = ("sara@sm.imamu.edu.sa", "Student123")      # GPA 3.80
COMPANY = ("hr@techsolutions.sa", "Company123")
ADMIN = ("admin@internlink.sa", "Admin1234")


def days_from_now(days):
    return (date.today() + timedelta(days=days)).isoformat()


# ---------- browser ----------
def login(driver, user, page="login.php"):
    driver.get(f"{BASE}/{page}")
    driver.find_element(By.ID, "email").send_keys(user[0])
    driver.find_element(By.ID, "password").send_keys(user[1])
    driver.find_element(By.CSS_SELECTOR, "form button.btn").click()


def login_student(driver, user):
    login(driver, user)
    wait_url(driver, "/student.php")


def login_company(driver, user=COMPANY):
    login(driver, user, "staff-login.php")
    wait_url(driver, "/company.php")


def wait_url(driver, part):
    WebDriverWait(driver, 10).until(EC.url_contains(part))


def main_text(driver):
    return driver.find_element(By.TAG_NAME, "main").text


def message(driver, kind="err"):
    """Text of the message at the top of the page: 'err' (red) or 'ok' (green)."""
    wait = WebDriverWait(driver, 10, ignored_exceptions=[NoSuchElementException, StaleElementReferenceException])
    return wait.until(lambda d: d.find_element(By.CSS_SELECTOR, f"main .alert.{kind}").text)


def field_error(driver, field_id):
    """Text of the message under one field."""
    path = f"//*[@id='{field_id}']/following::div[contains(@class,'field-error')][1]"
    wait = WebDriverWait(driver, 10, ignored_exceptions=[NoSuchElementException, StaleElementReferenceException])
    return wait.until(lambda d: d.find_element(By.XPATH, path).text)      # waits until the text is not empty


def confirm_yes(driver):
    button = (By.XPATH, "//div[@id='modal']//button[text()='Yes']")
    WebDriverWait(driver, 10).until(EC.element_to_be_clickable(button)).click()


def set_date(driver, field_id, value):
    """Date boxes expect a different typing order in each language, so set the value directly."""
    driver.execute_script("document.getElementById(arguments[0]).value = arguments[1]", field_id, value)


def open_cv_step(driver, opportunity_id):
    driver.get(f"{BASE}/apply.php?id={opportunity_id}")
    driver.find_element(By.CSS_SELECTOR, ".step[data-step='1'] button").click()


def next_from_cv_step(driver):
    driver.find_element(By.XPATH, "//div[@data-step='2']//button[text()='Next']").click()


def submit_application(driver, opportunity_id, cv_path, note=""):
    open_cv_step(driver, opportunity_id)
    driver.find_element(By.ID, "cv").send_keys(str(cv_path))
    driver.find_element(By.ID, "note").send_keys(note)
    next_from_cv_step(driver)
    driver.find_element(By.NAME, "agree").click()
    driver.find_element(By.CSS_SELECTOR, ".step[data-step='3'] button.btn:not(.light)").click()


# ---------- test data, prepared through the site's own forms ----------
class Site:
    """Creates test data before a test and removes it afterwards."""

    def __init__(self):
        self.admin = self._session(ADMIN)
        self.company = self._session(COMPANY)
        self.emails, self.opportunities = [], []

    @staticmethod
    def _session(user, page="staff-login.php"):
        s = requests.Session()
        s.post(f"{BASE}/{page}", data={"email": user[0], "password": user[1]}, timeout=15)
        return s

    def add_opportunity(self, position, min_gpa="3.00", deadline=None):
        self.company.post(f"{BASE}/company.php", timeout=15, data={
            "action": "add", "position": position, "city": "Riyadh",
            "min_gpa": min_gpa, "deadline": deadline or days_from_now(30)})
        page = self.company.get(f"{BASE}/company.php?tab=opps", timeout=15).text
        found = re.search(r'data-id="(\d+)" data-position="' + re.escape(position) + '"', page)
        assert found, f"Test data was not created: {position}"
        self.opportunities.append(found.group(1))
        return found.group(1)

    def add_student(self, email, number, gpa="4.50", name="Test Student"):
        self.emails.append(email)
        requests.post(f"{BASE}/register.php", timeout=15, data={
            "name": name, "student_number": number, "email": email, "major": "Information Technology",
            "gpa": gpa, "password": "Student123", "confirm": "Student123"})
        assert self.user_id(email), f"Test data was not created: {email}"
        return (email, "Student123")

    def user_id(self, email):
        page = self.admin.get(f"{BASE}/admin.php", timeout=15).text
        row = next((r for r in page.split("<tr>") if f"<td>{email}</td>" in r), "")
        found = re.search(r'name="user_id" value="(\d+)"', row)
        return found.group(1) if found else None

    def delete_user(self, email):
        user_id = self.user_id(email)
        if user_id:
            self.admin.post(f"{BASE}/admin.php", data={"action": "delete", "user_id": user_id}, timeout=15)

    def clean_up(self):
        for email in self.emails:              # deletes the student's applications too
            self.delete_user(email)
        for opportunity_id in self.opportunities:
            self.company.post(f"{BASE}/company.php", data={"action": "delete", "id": opportunity_id}, timeout=15)
