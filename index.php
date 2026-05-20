<?php
// Single-page UI; all auth is handled via /api endpoints + PHP sessions.
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Sistema de Notas</title>
  <link rel="stylesheet" href="assets/style.css" />
</head>
<body>
  <div class="app">
    <header class="topbar">
      <div class="brand">
        <div class="logo">N</div>
        <div>
          <div class="title">Sistema de Notas</div>
          <div class="subtitle">Admin · Maestro · Alumno</div>
        </div>
      </div>
      <div class="topbar-right">
        <div id="sessionBadge" class="badge hidden"></div>
        <button id="btnLogout" class="btn btn-ghost hidden">Salir</button>
      </div>
    </header>

    <main class="card">
      <section id="viewRole" class="view">
        <h1>Ingresar</h1>
        <p class="muted">Elige tu tipo de usuario para iniciar sesión.</p>
        <div class="grid3">
          <button class="btn btn-primary" data-role="admin">Admin</button>
          <button class="btn" data-role="teacher">Maestro</button>
          <button class="btn" data-role="student">Alumno</button>
        </div>
      </section>

      <section id="viewLogin" class="view hidden">
        <div class="row">
          <button class="btn btn-ghost" id="btnBackToRole">← Volver</button>
        </div>
        <h2 id="loginTitle">Login</h2>
        <form id="loginForm" class="form">
          <input type="hidden" id="loginRole" />

          <div id="adminFields" class="hidden">
            <label>
              Usuario
              <input id="adminUser" autocomplete="username" placeholder="Harry" />
            </label>
            <label>
              Correo
              <input id="adminEmail" autocomplete="email" placeholder="tankmanex3@gmail.com" />
            </label>
            <label>
              Contraseña
              <input id="adminPass" type="password" autocomplete="current-password" />
            </label>
          </div>

          <div id="simpleFields" class="hidden">
            <label>
              Usuario
              <input id="simpleUser" autocomplete="username" />
            </label>
            <label>
              Contraseña
              <input id="simplePass" type="password" autocomplete="current-password" />
            </label>
          </div>

          <button class="btn btn-primary" type="submit">Entrar</button>
          <div id="loginMsg" class="msg hidden"></div>
        </form>
      </section>

      <section id="viewAdmin" class="view hidden">
        <h2>Panel Admin</h2>
        <div class="tabs">
          <button class="tab active" data-tab="create-teacher">Crear Maestro</button>
          <button class="tab" data-tab="create-student">Crear Alumno</button>
          <button class="tab" data-tab="delete-user">Eliminar Usuario</button>
          <button class="tab" data-tab="credentials">Credenciales</button>
        </div>

        <div class="tabpanel" data-tabpanel="create-teacher">
          <form id="createTeacherForm" class="form">
            <label>
              Nombre completo
              <input id="teacherFullName" placeholder="Ej: Juan Pérez López" />
            </label>
            <button class="btn btn-primary" type="submit">Crear maestro</button>
            <div id="createTeacherMsg" class="msg hidden"></div>
          </form>
        </div>

        <div class="tabpanel hidden" data-tabpanel="create-student">
          <form id="createStudentForm" class="form">
            <label>
              Nombre completo
              <input id="studentFullName" placeholder="Ej: Ana María García" />
            </label>
            <label>
              Carrera
              <select id="studentCareer"></select>
            </label>
            <button class="btn btn-primary" type="submit">Crear alumno</button>
            <div id="createStudentMsg" class="msg hidden"></div>
          </form>
        </div>

        <div class="tabpanel hidden" data-tabpanel="delete-user">
          <div class="row row-between">
            <div>
              <div class="muted">Solo se pueden eliminar maestros/alumnos (admin no).</div>
            </div>
            <button class="btn" id="btnRefreshUsers">Actualizar</button>
          </div>
          <div id="usersTable" class="table"></div>
          <div id="deleteUserMsg" class="msg hidden"></div>
        </div>

        <div class="tabpanel hidden" data-tabpanel="credentials">
          <div class="row row-between">
            <div class="muted">Muestra todas las credenciales registradas (si una contraseña no aparece, puedes regenerarla creando el usuario de nuevo o pídeme que agregue un botón de “reset”).</div>
            <div class="row">
              <button class="btn" id="btnRefreshCreds">Actualizar</button>
              <button class="btn btn-danger" id="btnClearCreds">Limpiar</button>
            </div>
          </div>
          <div id="credsTable" class="table"></div>
          <div id="credsMsg" class="msg hidden"></div>
        </div>
      </section>

      <section id="viewTeacher" class="view hidden">
        <h2>Panel Maestro</h2>
        <div class="muted">Selecciona una materia para asignar notas (1 a 100).</div>
        <div class="row" style="margin-top:12px; flex-wrap:wrap;">
          <div class="muted" style="min-width:120px;">Bimestre:</div>
          <div id="teacherBimesters" class="row" style="flex-wrap:wrap;"></div>
        </div>
        <div class="subjects" id="teacherSubjects"></div>
        <div id="teacherList" class="hidden">
          <div class="row row-between">
            <h3 id="teacherSubjectTitle"></h3>
            <button class="btn btn-ghost" id="btnTeacherBack">← Materias</button>
          </div>
          <div id="teacherStudents" class="list"></div>
          <div id="teacherMsg" class="msg hidden"></div>
        </div>
      </section>

      <section id="viewStudent" class="view hidden">
        <h2>Panel Alumno</h2>
        <div class="muted">Selecciona una materia para ver tu nota.</div>
        <div class="row" style="margin-top:12px; flex-wrap:wrap;">
          <div class="muted" style="min-width:120px;">Bimestre:</div>
          <div id="studentBimesters" class="row" style="flex-wrap:wrap;"></div>
        </div>
        <div class="subjects" id="studentSubjects"></div>
        <div id="studentDetail" class="hidden">
          <div class="row row-between">
            <h3 id="studentSubjectTitle"></h3>
            <button class="btn btn-ghost" id="btnStudentBack">← Materias</button>
          </div>
          <div class="gradebox">
            <div class="grade-label">Tu nota</div>
            <div id="studentGrade" class="grade-value">—</div>
          </div>
          <div id="studentMsg" class="msg hidden"></div>
        </div>
      </section>
    </main>

    <footer class="footer muted">
      <div>Hecho con HTML, CSS, JS y PHP (XAMPP).</div>
    </footer>
  </div>

  <script src="assets/app.js"></script>
</body>
</html>
