const SUBJECTS = [
  { code: "math", name: "Matematicas" },
  { code: "language", name: "Lenguaje" },
  { code: "natural", name: "Naturales" },
  { code: "pe", name: "Educacion Fisica" },
  { code: "eco_pol", name: "Economia Politica" },
  { code: "rel_ind", name: "Relaciones Industriales" },
  { code: "computacion", name: "Computacion" },
  { code: "estructura_datos", name: "Estructura de Datos" },
  { code: "insercion_laboral", name: "Insercion Laboral" },
  { code: "org_empresas", name: "Organizacion de Empresas" },
  { code: "artistica", name: "Artistica" },
  { code: "quimica", name: "Quimica" },
  { code: "c_sociales", name: "Ciencias Sociales" },
  { code: "fisica", name: "Fisica" },
  { code: "estadistica", name: "Estadistica" },
  { code: "contabilidad", name: "Contabilidad" },
];

const $ = (id) => document.getElementById(id);
const qs = (sel, root = document) => root.querySelector(sel);
const qsa = (sel, root = document) => Array.from(root.querySelectorAll(sel));

function show(el) { el.classList.remove("hidden"); }
function hide(el) { el.classList.add("hidden"); }

function setMsg(el, text, type) {
  el.textContent = text;
  el.classList.remove("hidden", "ok", "err");
  el.classList.add(type === "ok" ? "ok" : "err");
}
function clearMsg(el) { el.textContent = ""; el.classList.add("hidden"); el.classList.remove("ok", "err"); }

async function api(path, body) {
  const res = await fetch(path, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(body ?? {}),
  });
  const data = await res.json().catch(() => null);
  if (!data) throw new Error("Respuesta invalida del servidor");
  if (!res.ok || data.ok === false) {
    const msg = data?.error || "Error";
    throw new Error(msg);
  }
  return data;
}

function renderSubjects(container, onClick) {
  container.innerHTML = "";
  for (const s of SUBJECTS) {
    const div = document.createElement("div");
    div.className = "subject";
    div.innerHTML = `<div class="name">${s.name}</div><div class="code">${s.code}</div>`;
    div.addEventListener("click", () => onClick(s));
    container.appendChild(div);
  }
}
function renderBimesters(container, getCurrent, onPick) {
  container.innerHTML = "";
  for (let b = 1; b <= 4; b++) {
    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "bim-btn" + (getCurrent() === b ? " active" : "");
    btn.textContent = `${b}°`;
    btn.addEventListener("click", () => {
      onPick(b);
      qsa(".bim-btn", container).forEach((x) => x.classList.remove("active"));
      btn.classList.add("active");
    });
    container.appendChild(btn);
  }
}
function switchView(viewId) {
  for (const el of qsa(".view")) hide(el);
  show($(viewId));
}

function updateSessionUI(session) {
  const badge = $("sessionBadge");
  const btnLogout = $("btnLogout");
  if (!session?.logged_in) {
    hide(badge); hide(btnLogout);
    badge.textContent = "";
    return;
  }
  badge.textContent = `${session.role.toUpperCase()} - ${session.display}`;
  show(badge); show(btnLogout);
}

async function refreshSessionAndRoute() {
  const session = await api("api/session.php", {});
  updateSessionUI(session.session);
  if (!session.session.logged_in) {
    switchView("viewRole");
    return;
  }
  if (session.session.role === "admin") switchView("viewAdmin");
  else if (session.session.role === "teacher") switchView("viewTeacher");
  else switchView("viewStudent");

  // Auto bootstrap default teachers (only when admin is logged in)
  if (session.session.role === "admin") {
    try { await api("api/admin/bootstrap_teachers.php", {}); } catch { /* ignore */ }
    try { await loadCareersIntoSelect(); } catch { /* ignore */ }
  }
  if (session.session.role === "teacher") {
    try { await ensureTeacherSubjectsLoaded(); } catch { /* ignore */ }
  }
  if (session.session.role === "student") {
    try { await ensureStudentSubjectsLoaded(); } catch { /* ignore */ }
  }
}

// Role selection -> Login
qsa("#viewRole button[data-role]").forEach((btn) => {
  btn.addEventListener("click", () => {
    const role = btn.dataset.role;
    $("loginRole").value = role;
    $("loginTitle").textContent =
      role === "admin" ? "Login Admin" : (role === "teacher" ? "Login Maestro" : "Login Alumno");
    clearMsg($("loginMsg"));

    if (role === "admin") { show($("adminFields")); hide($("simpleFields")); }
    else { hide($("adminFields")); show($("simpleFields")); }

    switchView("viewLogin");
  });
});

$("btnBackToRole").addEventListener("click", () => switchView("viewRole"));

$("loginForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  clearMsg($("loginMsg"));
  const role = $("loginRole").value;
  try {
    const payload =
      role === "admin"
        ? { role, user: $("adminUser").value.trim(), email: $("adminEmail").value.trim(), pass: $("adminPass").value }
        : { role, user: $("simpleUser").value.trim(), pass: $("simplePass").value };
    await api("api/login.php", payload);
    await refreshSessionAndRoute();
  } catch (err) {
    setMsg($("loginMsg"), err.message, "err");
  }
});

$("btnLogout").addEventListener("click", async () => {
  await api("api/logout.php", {});
  await refreshSessionAndRoute();
});

// Admin tabs
qsa("#viewAdmin .tab").forEach((t) => {
  t.addEventListener("click", () => {
    qsa("#viewAdmin .tab").forEach((x) => x.classList.remove("active"));
    t.classList.add("active");
    const tab = t.dataset.tab;
    qsa("#viewAdmin .tabpanel").forEach((p) => {
      if (p.dataset.tabpanel === tab) show(p);
      else hide(p);
    });
    if (tab === "create-student") {
      loadCareersIntoSelect().catch(() => {});
    }
  });
});

async function refreshUsersTable() {
  const wrap = $("usersTable");
  wrap.innerHTML = `<div class="trow header">
    <div>Nombre</div><div>Usuario</div><div>Rol</div><div class="actions">Accion</div>
  </div>`;
  const data = await api("api/admin/list_users.php", {});
  for (const u of data.users) {
    const row = document.createElement("div");
    row.className = "trow";
    row.innerHTML = `
      <div>${u.full_name}</div>
      <div>${u.username}</div>
      <div>${u.role}</div>
      <div class="actions">
        <button class="btn btn-danger" data-id="${u.id}">Eliminar</button>
      </div>
    `;
    qs("button", row).addEventListener("click", async () => {
      clearMsg($("deleteUserMsg"));
      try {
        await api("api/admin/delete_user.php", { id: u.id });
        setMsg($("deleteUserMsg"), "Usuario eliminado.", "ok");
        await refreshUsersTable();
      } catch (err) {
        setMsg($("deleteUserMsg"), err.message, "err");
      }
    });
    wrap.appendChild(row);
  }
}

$("btnRefreshUsers").addEventListener("click", async () => {
  clearMsg($("deleteUserMsg"));
  try { await refreshUsersTable(); }
  catch (err) { setMsg($("deleteUserMsg"), err.message, "err"); }
});
async function refreshCredsTable() {
  const wrap = $("credsTable");
  if (!wrap) return;
  wrap.innerHTML = `<div class="trow header creds" style="grid-template-columns: 1.3fr 1fr .8fr 1fr .6fr;">
    <div>Nombre</div><div>Usuario</div><div>Rol</div><div>Carrera</div><div class="actions">Contraseña</div>
  </div>`;
  const data = await api("api/admin/last_created.php", {});
  for (const c of data.credentials) {
    const row = document.createElement("div");
    row.className = "trow creds";
    row.style.gridTemplateColumns = "1.3fr 1fr .8fr 1fr .6fr";
    row.innerHTML = `
      <div>${c.full_name}</div>
      <div>${c.username}</div>
      <div>${c.role}</div>
      <div>${c.role === "student" ? (c.career ?? "-") : "-"}</div>
      <div class="actions"><span class="pill">${c.password_plain}</span></div>
    `;
    wrap.appendChild(row);
  }
}

$("btnRefreshCreds")?.addEventListener("click", async () => {
  clearMsg($("credsMsg"));
  try { await refreshCredsTable(); }
  catch (err) { setMsg($("credsMsg"), err.message, "err"); }
});

$("btnClearCreds")?.addEventListener("click", async () => {
  clearMsg($("credsMsg"));
  try {
    await api("api/admin/clear_last_created.php", {});
    setMsg($("credsMsg"), "Credenciales limpiadas.", "ok");
    await refreshCredsTable();
  } catch (err) {
    setMsg($("credsMsg"), err.message, "err");
  }
});

async function createUser(role, fullName, msgEl) {
  clearMsg(msgEl);
  try {
    const payload = { role, full_name: fullName };
    if (role === "student") {
      payload.career_code = $("studentCareer")?.value || "";
      if (!payload.career_code) throw new Error("Selecciona una carrera.");
    }
    const data = await api("api/admin/create_user.php", payload);
    setMsg(msgEl, `Creado: usuario=${data.user.username} contrasena=${data.user.password_plain}`, "ok");
    await refreshUsersTable();
    await refreshCredsTable();
  } catch (err) {
    setMsg(msgEl, err.message, "err");
  }
}

$("createTeacherForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  await createUser("teacher", $("teacherFullName").value.trim(), $("createTeacherMsg"));
  $("teacherFullName").value = "";
});
$("createStudentForm").addEventListener("submit", async (e) => {
  e.preventDefault();
  await createUser("student", $("studentFullName").value.trim(), $("createStudentMsg"));
  $("studentFullName").value = "";
});

async function loadCareersIntoSelect() {
  const sel = $("studentCareer");
  if (!sel) return;
  sel.innerHTML = "";
  const data = await api("api/admin/list_careers.php", {});
  const placeholder = document.createElement("option");
  placeholder.value = "";
  placeholder.textContent = "Selecciona una carrera...";
  sel.appendChild(placeholder);
  for (const c of data.careers) {
    const opt = document.createElement("option");
    opt.value = c.code;
    opt.textContent = c.name;
    sel.appendChild(opt);
  }
}

// Teacher
let currentTeacherBimester = 1;
renderBimesters($("teacherBimesters"), () => currentTeacherBimester, (b) => { currentTeacherBimester = b; });
async function loadTeacherSubjects() {
  const data = await api("api/teacher/subjects.php", {});
  return data.subjects ?? [];
}

let teacherSubjectsCache = null;
async function ensureTeacherSubjectsLoaded() {
  if (teacherSubjectsCache) return teacherSubjectsCache;
  teacherSubjectsCache = await loadTeacherSubjects();
  const container = $("teacherSubjects");
  container.innerHTML = "";
  for (const s of teacherSubjectsCache) {
    const div = document.createElement("div");
    div.className = "subject";
    div.innerHTML = `<div class="name">${s.name}</div><div class="code">${s.code}</div>`;
    div.addEventListener("click", () => onTeacherPickSubject(s));
    container.appendChild(div);
  }
  return teacherSubjectsCache;
}

async function onTeacherPickSubject(subject) {
  hide($("teacherSubjects"));
  show($("teacherList"));
  $("teacherSubjectTitle").textContent = `${subject.name} - ${currentTeacherBimester}° Bimestre`;
  clearMsg($("teacherMsg"));
  try {
    const data = await api("api/teacher/list_students.php", { subject_code: subject.code, bimester: currentTeacherBimester });
    const list = $("teacherStudents");
    list.innerHTML = "";
    for (const st of data.students) {
      const item = document.createElement("div");
      item.className = "student-item";
      item.innerHTML = `
        <div>
          <div class="student-name">${st.full_name}</div>
          <div class="muted">${st.username}</div>
        </div>
        <div class="student-right">
          <div class="pill">${st.grade ?? "Sin nota"}</div>
          <input class="grade-input" type="number" min="1" max="100" placeholder="1-100" />
          <button class="btn btn-primary">Guardar</button>
        </div>
      `;
      const input = qs("input", item);
      const btn = qs("button", item);
      btn.addEventListener("click", async () => {
        clearMsg($("teacherMsg"));
        const value = Number(input.value);
        if (!Number.isInteger(value) || value < 1 || value > 100) {
          setMsg($("teacherMsg"), "La nota debe ser un numero entre 1 y 100.", "err");
          return;
        }
        try {
          await api("api/teacher/set_grade.php", { subject_code: subject.code, bimester: currentTeacherBimester, student_id: st.id, grade: value });
          setMsg($("teacherMsg"), "Nota guardada.", "ok");
          await refreshTeacherSubject(subject.code, subject.name, currentTeacherBimester);
        } catch (err) {
          setMsg($("teacherMsg"), err.message, "err");
        }
      });
      list.appendChild(item);
    }
  } catch (err) {
    setMsg($("teacherMsg"), err.message, "err");
  }
}

async function refreshTeacherSubject(subjectCode, subjectName, bimester) {
  $("teacherSubjectTitle").textContent = `${subjectName} - ${bimester}° Bimestre`;
  const data = await api("api/teacher/list_students.php", { subject_code: subjectCode, bimester });
  const list = $("teacherStudents");
  list.innerHTML = "";
  for (const st of data.students) {
    const item = document.createElement("div");
    item.className = "student-item";
    item.innerHTML = `
      <div>
        <div class="student-name">${st.full_name}</div>
        <div class="muted">${st.username}</div>
      </div>
      <div class="student-right">
        <div class="pill">${st.grade ?? "Sin nota"}</div>
        <input class="grade-input" type="number" min="1" max="100" placeholder="1-100" />
        <button class="btn btn-primary">Guardar</button>
      </div>
    `;
    const input = qs("input", item);
    const btn = qs("button", item);
    btn.addEventListener("click", async () => {
      clearMsg($("teacherMsg"));
      const value = Number(input.value);
      if (!Number.isInteger(value) || value < 1 || value > 100) {
        setMsg($("teacherMsg"), "La nota debe ser un numero entre 1 y 100.", "err");
        return;
      }
      try {
        await api("api/teacher/set_grade.php", { subject_code: subjectCode, bimester, student_id: st.id, grade: value });
        setMsg($("teacherMsg"), "Nota guardada.", "ok");
        await refreshTeacherSubject(subjectCode, subjectName, bimester);
      } catch (err) {
        setMsg($("teacherMsg"), err.message, "err");
      }
    });
    list.appendChild(item);
  }
}

$("btnTeacherBack").addEventListener("click", () => {
  show($("teacherSubjects"));
  hide($("teacherList"));
  $("teacherStudents").innerHTML = "";
  clearMsg($("teacherMsg"));
  ensureTeacherSubjectsLoaded().catch(() => {});
});

// Student
let currentStudentBimester = 1;
renderBimesters($("studentBimesters"), () => currentStudentBimester, (b) => { currentStudentBimester = b; });

async function ensureStudentSubjectsLoaded() {
  const container = $("studentSubjects");
  container.innerHTML = "";
  const data = await api("api/student/subjects.php", {});
  const subjects = data.subjects ?? [];
  for (const s of subjects) {
    const div = document.createElement("div");
    div.className = "subject";
    div.innerHTML = `<div class="name">${s.name}</div><div class="code">${s.code}</div>`;
    div.addEventListener("click", () => onStudentPickSubject(s));
    container.appendChild(div);
  }
  return subjects;
}

async function onStudentPickSubject(subject) {
  hide($("studentSubjects"));
  show($("studentDetail"));
  $("studentSubjectTitle").textContent = `${subject.name} - ${currentStudentBimester}° Bimestre`;
  clearMsg($("studentMsg"));
  $("studentGrade").textContent = "—";
  try {
    const data = await api("api/student/get_grade.php", { subject_code: subject.code, bimester: currentStudentBimester });
    $("studentGrade").textContent = data.grade ?? "Sin nota";
  } catch (err) {
    setMsg($("studentMsg"), err.message, "err");
  }
}

$("btnStudentBack").addEventListener("click", () => {
  show($("studentSubjects"));
  hide($("studentDetail"));
  $("studentGrade").textContent = "—";
  clearMsg($("studentMsg"));
  ensureStudentSubjectsLoaded().catch(() => {});
});

// Initial boot
(async () => {
  try {
    await refreshSessionAndRoute();
  } catch {
    // If API fails, keep login screen visible.
    switchView("viewRole");
  }
})();





