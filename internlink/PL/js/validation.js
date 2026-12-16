/* =====================================================================
   InternLink - Client-Side Validation (Presentation tier)
   ---------------------------------------------------------------------
   Works on every form that has the attribute  data-validate.
   Rules are read from the HTML5 attributes of each field:
     required, type="email", type="number" + min / max,
     minlength / maxlength, pattern, accept=".pdf"
   and from custom attributes:
     data-match="otherFieldId"  -> must equal another field (confirm password)
     data-future                -> date must be today or later
     data-maxsize="5"           -> file size limit in MB
     data-msg="..."             -> custom error message
   The form is NOT sent to the server until every field is valid.
   (The Business Layer validates everything again on the server.)
   ===================================================================== */

/** Returns an error message for one field, or "" if the field is valid. */
function checkField(field) {
  if (field.disabled || field.type === "hidden") return "";

  const value = field.type === "checkbox" ? "" : field.value.trim();
  const custom = field.dataset.msg;

  // 1) Required
  if (field.required) {
    if (field.type === "checkbox" && !field.checked) return custom || "This box must be checked.";
    if (field.type === "file" && field.files.length === 0) return "Please choose a file.";
    if (field.type !== "checkbox" && field.type !== "file" && value === "") return "This field is required.";
  }
  if (value === "" && field.type !== "file") return "";

  // 2) E-mail format
  if (field.type === "email" && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value))
    return "Enter a valid email address (example: name@mail.com).";

  // 3) Length
  if (field.minLength > 0 && value.length < field.minLength)
    return custom || "Enter at least " + field.minLength + " characters.";
  if (field.maxLength > 0 && value.length > field.maxLength)
    return "Maximum " + field.maxLength + " characters.";

  // 4) Pattern
  if (field.pattern && !new RegExp("^(?:" + field.pattern + ")$").test(value))
    return custom || "Invalid format.";

  // 5) Number range
  if (field.type === "number") {
    const n = Number(value);
    if (isNaN(n)) return "Enter a number.";
    if (field.min !== "" && n < Number(field.min)) return "Minimum value is " + field.min + ".";
    if (field.max !== "" && n > Number(field.max)) return "Maximum value is " + field.max + ".";
  }

  // 6) Must match another field
  if (field.dataset.match) {
    const other = document.getElementById(field.dataset.match);
    if (other && other.value !== field.value) return custom || "Values do not match.";
  }

  // 7) Date must be today or in the future
  if (field.hasAttribute("data-future")) {
    const today = new Date(); today.setHours(0, 0, 0, 0);
    if (new Date(value + "T00:00:00") < today) return custom || "Date cannot be in the past.";
  }

  // 8) File type and size
  if (field.type === "file" && field.files.length > 0) {
    const file = field.files[0];
    const accept = (field.accept || "").toLowerCase();
    if (accept && !accept.split(",").some(ext => file.name.toLowerCase().endsWith(ext.trim())))
      return "Only " + accept.toUpperCase() + " files are allowed.";
    if (field.dataset.maxsize && file.size > Number(field.dataset.maxsize) * 1024 * 1024)
      return "File size must be less than " + field.dataset.maxsize + " MB.";
  }
  return "";
}

/** Adds a show/hide (eye) button to every password field. */
const EYE_OPEN = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>';
const EYE_SHUT = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/><line x1="3" y1="3" x2="21" y2="21"/></svg>';
document.querySelectorAll('input[type="password"]').forEach(function (field) {
  const box = document.createElement("span");
  box.className = "pw" + (field.classList.contains("invalid") ? " invalid" : "");
  field.parentNode.insertBefore(box, field);
  box.appendChild(field);
  const btn = document.createElement("button");
  btn.type = "button";
  btn.className = "pw-eye";
  btn.setAttribute("aria-label", "Show password");
  btn.innerHTML = EYE_SHUT;
  btn.addEventListener("click", function () {
    const show = field.type === "password";
    field.type = show ? "text" : "password";
    btn.innerHTML = show ? EYE_OPEN : EYE_SHUT;
    btn.setAttribute("aria-label", show ? "Hide password" : "Show password");
  });
  box.appendChild(btn);
});

/** Shows or hides the error message under a field. */
function showError(field, message) {
  const target = field.type === "checkbox" ? field.closest("label") : (field.closest(".pw") || field);
  target.classList.toggle("invalid", message !== "");
  field.classList.toggle("invalid", message !== "");
  const box = target.nextElementSibling;
  if (box && box.classList.contains("field-error")) box.textContent = message;
}

/** Validates all fields inside a container (a form or one step). Returns true if all are valid. */
function validateFields(container) {
  let firstInvalid = null;
  container.querySelectorAll("input, select, textarea").forEach(function (field) {
    const message = checkField(field);
    showError(field, message);
    if (message && !firstInvalid) firstInvalid = field;
  });
  if (firstInvalid) firstInvalid.focus();
  return firstInvalid === null;
}

document.querySelectorAll("form[data-validate]").forEach(function (form) {
  // Stop sending the form while any field is invalid
  form.addEventListener("submit", function (e) {
    if (!validateFields(form)) {
      e.preventDefault();
      e.stopImmediatePropagation();
    }
  });
  // Re-check a field while the user corrects it
  form.querySelectorAll("input, select, textarea").forEach(function (field) {
    const event = field.type === "checkbox" || field.type === "file" || field.tagName === "SELECT" ? "change" : "input";
    field.addEventListener(event, function () {
      if (field.classList.contains("invalid") || (field.closest("label") || field).classList.contains("invalid"))
        showError(field, checkField(field));
    });
  });
});
