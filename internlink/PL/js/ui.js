/* =====================================================================
   InternLink - UI behaviour (Presentation tier)
   Tabs, application steps, confirmation dialogs, small dialogs.
   ===================================================================== */

/* ---------- Tabs ---------- */
function openTab(btn, id) {
  btn.parentElement.querySelectorAll("button").forEach(function (b) { b.classList.remove("on"); });
  document.querySelectorAll(".tab").forEach(function (t) { t.classList.remove("on"); });
  btn.classList.add("on");
  document.getElementById(id).classList.add("on");
}

/* ---------- Application steps (apply.php) ---------- */
let currentStep = 1;
function showStep(n) {
  document.querySelectorAll(".step").forEach(function (s) {
    s.classList.toggle("on", Number(s.dataset.step) === n);
  });
  document.querySelectorAll(".stepper div").forEach(function (d, i) {
    d.className = i + 1 < n ? "done" : i + 1 === n ? "on" : "";
  });
  currentStep = n;
}
function nextStep() {
  const step = document.querySelector('.step[data-step="' + currentStep + '"]');
  if (validateFields(step)) showStep(currentStep + 1);   // validate this step first
}
function prevStep() { showStep(currentStep - 1); }
function showFileName(input) {
  const label = document.getElementById("cvName");
  if (label) label.textContent = input.files.length ? input.files[0].name : "—";
}

/* ---------- Confirmation dialog ---------- */
let pendingAction = null;
function askConfirm(title, message, onYes) {
  document.getElementById("mTitle").textContent = title;
  document.getElementById("mText").textContent = message;
  pendingAction = onYes;
  document.getElementById("modal").classList.add("show");
}
function closeModal() { document.getElementById("modal").classList.remove("show"); }
function confirmYes() { closeModal(); if (pendingAction) pendingAction(); }

// Forms (or buttons) with data-confirm ask before they are sent
document.querySelectorAll("form").forEach(function (form) {
  form.addEventListener("submit", function (e) {
    const btn = e.submitter;
    const message = (btn && btn.dataset.confirm) || form.dataset.confirm;
    if (!message || form.dataset.confirmed) return;
    e.preventDefault();
    askConfirm("Are you sure?", message, function () {
      if (btn && btn.name) {                     // keep the value of the clicked button
        const hidden = document.createElement("input");
        hidden.type = "hidden"; hidden.name = btn.name; hidden.value = btn.value;
        form.appendChild(hidden);
      }
      form.dataset.confirmed = "1";
      form.submit();
    });
  });
});

/* ---------- Edit opportunity dialog (company.php) ---------- */
function openEdit(btn) {
  const d = btn.dataset;
  document.getElementById("editId").value = d.id;
  const fields = { editPosition: d.position, editCity: d.city, editGpa: d.gpa, editDeadline: d.deadline };
  Object.keys(fields).forEach(function (id) {
    const input = document.getElementById(id);
    input.value = fields[id];
    showError(input, "");
  });
  document.getElementById("editModal").classList.add("show");
}
function closeEdit() { document.getElementById("editModal").classList.remove("show"); }

/* ---------- Admin: show student fields only for student accounts ---------- */
function toggleStudentFields(type) {
  const box = document.getElementById("studentFields");
  const isStudent = type === "student";
  box.style.display = isStudent ? "block" : "none";
  box.querySelectorAll("input, select").forEach(function (f) { f.disabled = !isStudent; });
}
