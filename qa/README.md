# InternLink: QA report

[![QA](https://github.com/waadaldh/internlink/actions/workflows/qa.yml/badge.svg)](https://github.com/waadaldh/internlink/actions/workflows/qa.yml)

**22 of 27 test cases passed. 5 failed, and each failure is reported as a defect below.**

| Area | Tool | Test cases | Passed | Failed |
|---|---|---|---|---|
| User interface | Selenium + pytest | 22 | 17 | 5 |
| Business API | Postman + Newman | 5 | 5 | 0 |

All 8 business rules (BR1 to BR8) have at least one test case.

Results are from the first automated run on 29 December 2026 (GitHub Actions, headless Chrome, app and database in Docker). The suite [runs again on every push](https://github.com/waadaldh/internlink/actions/workflows/qa.yml).

![Automated test report](evidence/test-report.png)

*Report of the same suite from a local run.*

## Defects

All 5 are open.

| ID | Defect | Severity | Test case | What happens | Suggested fix |
|---|---|---|---|---|---|
| BUG-01 | Names with a hyphen are refused at registration | Medium | TC-15 | "Name must contain letters only" is shown and no account is created | Allow a hyphen and an apostrophe in the name rule, in the browser check and in UserService. |
| BUG-02 | + and # are refused in a position title | Medium | TC-16 | "Position contains invalid characters." is shown | Add + and # to the position rule in OpportunityService. |
| BUG-03 | GPA is rounded up and passes the minimum | High | TC-17 | The GPA is saved as 4.00 and the application form opens | Refuse a GPA with more than 2 decimals instead of rounding it. |
| BUG-04 | Deleted student stays logged in | High | TC-18 | The student page still opens | Check on every page that the account still exists. |
| BUG-05 | No limit on wrong login attempts | Medium | TC-19 | The correct password works at once after 10 wrong tries | Add a short delay or lock after repeated wrong passwords. This is a security improvement, not a stated requirement. |

BUG-05 is a security improvement; the requirements do not mention a login limit.

**Why is the badge green?** The 5 failing test cases are marked as known defects (`xfail`) in `tests/test_known_defects.py`, so the badge turns red only when something new breaks. When a defect is fixed, its test starts to pass, the run turns red, and the mark has to be removed.

## Test cases

| ID | Test case | Requirement | Tool | Result |
|---|---|---|---|---|
| TC-01 | Student login with valid data | FR2 | Selenium | Pass |
| TC-02 | Student login with wrong password | FR2 | Selenium | Pass |
| TC-03 | Apply is blocked when GPA is below the minimum | BR2 | Selenium | Pass |
| TC-04 | Login with empty fields | FR10 | Selenium | Pass |
| TC-05 | Company login with valid data | FR2 | Selenium | Pass |
| TC-06 | Guest cannot open the student page | FR3, BR1 | Selenium | Pass |
| TC-07 | Student cannot open the admin page | FR3, BR1 | Selenium | Pass |
| TC-08 | CV that is not a PDF is refused | BR6 | Selenium | Pass |
| TC-09 | Opportunity with applications cannot be deleted | BR7 | Selenium | Pass |
| TC-10 | Student ID must be 9 digits | FR10 | Selenium | Pass |
| TC-11 | API request without a key is refused | API security | Postman | Pass |
| TC-12 | API refuses GET requests | API security | Postman | Pass |
| TC-13 | API login with valid data | FR2 | Postman | Pass |
| TC-14 | API login with wrong password | FR2 | Postman | Pass |
| TC-15 | Name with a hyphen is accepted | FR1 | Selenium | **Fail** (BUG-01) |
| TC-16 | Position title with + is accepted | FR7 | Selenium | **Fail** (BUG-02) |
| TC-17 | GPA is not rounded up to reach the minimum | BR2 | Selenium | **Fail** (BUG-03) |
| TC-18 | Deleted student is logged out | FR9, BR1 | Selenium | **Fail** (BUG-04) |
| TC-19 | Login is limited after many wrong passwords | Security (not in the requirements) | Selenium | **Fail** (BUG-05) |
| TC-20 | Student applies in 3 steps | FR5, FR6 | Selenium | Pass |
| TC-21 | Company accepts an application and the decision is final | FR8, BR8 | Selenium | Pass |
| TC-22 | Internal files are not public | API security | Postman | Pass |
| TC-23 | Fake PDF is refused by the server | BR6 | Selenium | Pass |
| TC-24 | Fourth open application is blocked | BR5 | Selenium | Pass |
| TC-25 | Deadline cannot be shortened | BR7 | Selenium | Pass |
| TC-26 | Student cannot apply twice | BR3 | Selenium | Pass |
| TC-27 | New opportunity needs a future deadline | BR4 | Selenium | Pass |

The steps, test data and expected results are in [`jira/test_cases.csv`](jira/test_cases.csv).

## Scope

- **Tested:** login, registration, access by role, applying, company decisions, managing opportunities, form validation, and the Business API
- **Not tested:** performance, mobile screens, browsers other than Chrome, and a full security test

## Run the tests

Start InternLink with Docker or XAMPP (see the [main README](../README.md)) with the sample data, then:

```bash
cd qa
python -m pip install -r requirements.txt
python -m pytest -v --html=results/ui-report.html --self-contained-html
```

The tests use `http://localhost/internlink/PL`. For Docker, set `BASE_URL` to `http://localhost:8080/internlink/PL` first. Most tests create their own data and delete it afterwards.

For the API tests, import `postman/InternLink_API.postman_collection.json` into Postman. Set `host` and `api_key` to match your setup, then run the collection.

## Files

```
qa/
├── tests/       Selenium tests, helpers and known defects
├── postman/     API collection
├── jira/        test cases as a CSV file for Jira
└── evidence/    screenshots
```
