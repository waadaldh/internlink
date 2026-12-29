"""Applying for an internship and the company's decision (FR5, FR6, FR8, BR2-BR6, BR8)."""
from selenium.webdriver.common.by import By

from helpers import (BASE, STUDENT, confirm_yes, field_error, login_company, login_student, main_text, message,
                     next_from_cv_step, open_cv_step, submit_application, wait_url)


def test_tc03_low_gpa_is_blocked(driver, site, unique):                     # BR2: 3.80 < 4.00
    opportunity = site.add_opportunity(unique["tag"], min_gpa="4.00")
    login_student(driver, STUDENT)
    driver.get(f"{BASE}/apply.php?id={opportunity}")
    assert "does not meet the minimum required" in message(driver)
    assert not driver.find_elements(By.ID, "cv")


def test_tc08_cv_must_be_pdf(driver, site, unique, tmp_path):               # BR6: file extension
    text_file = tmp_path / "cv.txt"
    text_file.write_text("not a pdf")
    opportunity = site.add_opportunity(unique["tag"])
    login_student(driver, STUDENT)
    open_cv_step(driver, opportunity)
    driver.find_element(By.ID, "cv").send_keys(str(text_file))
    next_from_cv_step(driver)
    assert field_error(driver, "cv") == "Only .PDF files are allowed."


def test_tc20_full_application(driver, site, unique, cv):                   # FR5, FR6
    student = site.add_student(unique["email"], unique["number"])
    opportunity = site.add_opportunity(unique["tag"])
    login_student(driver, student)
    submit_application(driver, opportunity, cv, "I enjoy testing software.")
    wait_url(driver, "/confirmation.php")
    assert "Application submitted" in main_text(driver)
    driver.get(f"{BASE}/student.php?tab=apps")
    assert unique["tag"] in main_text(driver) and "Submitted" in main_text(driver)


def test_tc21_company_accepts_and_decision_is_final(driver, site, unique, cv):   # FR8, BR8
    student = site.add_student(unique["email"], unique["number"])
    opportunity = site.add_opportunity(unique["tag"])
    login_student(driver, student)
    submit_application(driver, opportunity, cv)
    wait_url(driver, "/confirmation.php")
    driver.get(f"{BASE}/logout.php")

    login_company(driver)
    driver.find_element(By.XPATH, f"//div[@id='c1']//tr[td[text()='{unique['tag']}']]//a").click()
    wait_url(driver, "/review.php")
    review_url = driver.current_url
    assert "Under Review" in main_text(driver)
    driver.find_element(By.ID, "company_note").send_keys("Welcome to the team.")
    driver.find_element(By.CSS_SELECTOR, "button[value='Accepted']").click()
    confirm_yes(driver)
    assert message(driver, "ok") == "Decision saved: Accepted"
    driver.get(review_url)
    assert not driver.find_elements(By.NAME, "decision")                    # no second decision
    driver.get(f"{BASE}/logout.php")

    login_student(driver, student)
    driver.get(f"{BASE}/student.php?tab=apps")
    assert "Accepted" in main_text(driver) and "Welcome to the team." in main_text(driver)


def test_tc23_fake_pdf_is_refused_by_server(driver, site, unique, tmp_path):     # BR6: real content
    fake = tmp_path / "cv.pdf"
    fake.write_text("this is plain text with a .pdf name")
    student = site.add_student(unique["email"], unique["number"])
    opportunity = site.add_opportunity(unique["tag"])
    login_student(driver, student)
    submit_application(driver, opportunity, fake)
    assert field_error(driver, "cv") == "Only PDF files are allowed."


def test_tc24_fourth_open_application_is_blocked(driver, site, unique, cv):      # BR5
    student = site.add_student(unique["email"], unique["number"])
    ids = [site.add_opportunity(f"{unique['tag']} {letter}") for letter in "ABCD"]
    login_student(driver, student)
    for opportunity in ids[:3]:
        submit_application(driver, opportunity, cv)
        wait_url(driver, "/confirmation.php")
    driver.get(f"{BASE}/apply.php?id={ids[3]}")
    assert "You already have 3 open applications" in message(driver)


def test_tc26_cannot_apply_twice(driver, site, unique, cv):                 # BR3
    student = site.add_student(unique["email"], unique["number"])
    opportunity = site.add_opportunity(unique["tag"])
    login_student(driver, student)
    submit_application(driver, opportunity, cv)
    wait_url(driver, "/confirmation.php")
    driver.get(f"{BASE}/apply.php?id={opportunity}")
    assert message(driver) == "You have already applied to this internship."
