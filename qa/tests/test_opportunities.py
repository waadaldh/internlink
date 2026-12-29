"""Company: managing internship opportunities (FR7, BR4, BR7)."""
from selenium.webdriver.common.by import By

from helpers import BASE, confirm_yes, days_from_now, field_error, login_company, message, set_date


def test_tc09_opportunity_with_applications_not_deleted(driver):            # BR7
    login_company(driver)
    driver.get(f"{BASE}/company.php?tab=opps")
    row = "//div[@id='c2']//tr[td[text()='Web Developer Intern']]"
    driver.find_element(By.XPATH, row + "//button[text()='Delete']").click()
    confirm_yes(driver)
    assert "cannot be deleted" in message(driver)
    assert driver.find_elements(By.XPATH, row)


def test_tc25_deadline_cannot_be_shortened(driver, site, unique):           # BR7
    site.add_opportunity(unique["tag"], deadline=days_from_now(30))
    login_company(driver)
    driver.get(f"{BASE}/company.php?tab=opps")
    driver.find_element(By.XPATH, f"//tr[td[text()='{unique['tag']}']]//button[text()='Edit']").click()
    set_date(driver, "editDeadline", days_from_now(10))
    driver.find_element(By.XPATH, "//div[@id='editModal']//button[text()='Save']").click()
    assert "can only be extended" in field_error(driver, "editDeadline")


def test_tc27_new_opportunity_needs_future_deadline(driver, unique):        # BR4
    login_company(driver)
    driver.get(f"{BASE}/company.php?tab=new")
    driver.find_element(By.ID, "position").send_keys(unique["tag"])
    driver.find_element(By.ID, "city").send_keys("Riyadh")
    driver.find_element(By.ID, "min_gpa").send_keys("3")
    set_date(driver, "deadline", days_from_now(-1))
    driver.find_element(By.XPATH, "//button[text()='Publish']").click()
    assert field_error(driver, "deadline") == "Deadline must be today or a future date."
