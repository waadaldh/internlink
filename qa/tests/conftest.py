import os
import uuid

import pytest
import requests
from selenium import webdriver

from helpers import BASE, STUDENT, Site


@pytest.fixture(scope="session", autouse=True)
def site_is_running():
    """If the web server or the database is stopped, the tests are Blocked (skipped), not failed."""
    try:
        page = requests.post(f"{BASE}/login.php", timeout=15,
                             data={"email": STUDENT[0], "password": STUDENT[1]}).text
    except requests.RequestException as problem:
        pytest.skip(f"Blocked: the site does not open ({problem})")
    if "Something went wrong" in page or "not reachable" in page:
        pytest.skip("Blocked: the site cannot reach the database")


@pytest.fixture
def driver():
    options = webdriver.ChromeOptions()
    options.add_argument("--window-size=1400,900")
    if os.environ.get("HEADLESS"):
        options.add_argument("--headless=new")
        options.add_argument("--no-sandbox")
    if os.environ.get("CHROME_BINARY"):
        options.binary_location = os.environ["CHROME_BINARY"]
    browser = webdriver.Chrome(options=options)
    yield browser
    browser.quit()


@pytest.fixture
def site():
    s = Site()
    yield s
    s.clean_up()


@pytest.fixture
def unique():
    """Unique values, so that a test never meets data from an earlier run."""
    n = uuid.uuid4().int
    return {"email": f"qa{n % 10**10}@test.sa", "number": f"9{n % 10**8:08d}", "tag": f"QA {n % 10**8:08d}"}


@pytest.fixture
def cv(tmp_path):
    path = tmp_path / "cv.pdf"
    path.write_bytes(b"%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n")
    return path
