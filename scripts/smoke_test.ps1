$ErrorActionPreference = "Stop"

$base = "http://localhost/NOTAS"

Write-Host "1) Login admin..."
$adminBody = @{ role="admin"; user="Harry"; email="tankmanex3@gmail.com"; pass="Bany4guilar48" }
$r = Invoke-WebRequest -UseBasicParsing -Uri "$base/api/login.php" -Method Post -ContentType "application/json" -Body ($adminBody | ConvertTo-Json) -SessionVariable admin
($r.Content | ConvertFrom-Json).ok | Out-Null

Write-Host "1.1) Migracion teacher_subjects + materias..."
& C:\xampp\mysql\bin\mysql.exe -uroot -e "SOURCE C:/xampp/htdocs/NOTAS/sql/migrate_teacher_subjects.sql;" | Out-Null

Write-Host "2) Crear maestro..."
$ct = Invoke-WebRequest -UseBasicParsing -Uri "$base/api/admin/create_user.php" -Method Post -ContentType "application/json" -Body (@{ role="teacher"; full_name="Profe Prueba Uno" } | ConvertTo-Json) -WebSession $admin
$teacher = $ct.Content | ConvertFrom-Json
$teacherId = $teacher.user.id
$teacherUser = $teacher.user.username
$teacherPass = $teacher.user.password_plain

Write-Host "3) Crear alumno..."
$cs = Invoke-WebRequest -UseBasicParsing -Uri "$base/api/admin/create_user.php" -Method Post -ContentType "application/json" -Body (@{ role="student"; full_name="Alumno Prueba Uno" } | ConvertTo-Json) -WebSession $admin
$student = $cs.Content | ConvertFrom-Json
$studentId = $student.user.id
$studentUser = $student.user.username
$studentPass = $student.user.password_plain

Write-Host "3.1) Asignar Matematicas al maestro de prueba..."
& C:\xampp\mysql\bin\mysql.exe -uroot -e "USE bd_usuarios; INSERT IGNORE INTO teacher_subjects (teacher_id, subject_id) SELECT $teacherId, id FROM subjects WHERE code='math' LIMIT 1;" | Out-Null

Write-Host "4) Logout admin..."
Invoke-WebRequest -UseBasicParsing -Uri "$base/api/logout.php" -Method Post -ContentType "application/json" -Body "{}" -WebSession $admin | Out-Null

Write-Host "5) Login maestro..."
$lt = Invoke-WebRequest -UseBasicParsing -Uri "$base/api/login.php" -Method Post -ContentType "application/json" -Body (@{ role="teacher"; user=$teacherUser; pass=$teacherPass } | ConvertTo-Json) -SessionVariable teach
($lt.Content | ConvertFrom-Json).ok | Out-Null

Write-Host "6) Poner nota 88 en matematicas (2° bimestre)..."
$sg = Invoke-WebRequest -UseBasicParsing -Uri "$base/api/teacher/set_grade.php" -Method Post -ContentType "application/json" -Body (@{ subject_code="math"; bimester=2; student_id=$studentId; grade=88 } | ConvertTo-Json) -WebSession $teach
($sg.Content | ConvertFrom-Json).ok | Out-Null

Write-Host "7) Logout maestro..."
Invoke-WebRequest -UseBasicParsing -Uri "$base/api/logout.php" -Method Post -ContentType "application/json" -Body "{}" -WebSession $teach | Out-Null

Write-Host "8) Login alumno..."
$ls = Invoke-WebRequest -UseBasicParsing -Uri "$base/api/login.php" -Method Post -ContentType "application/json" -Body (@{ role="student"; user=$studentUser; pass=$studentPass } | ConvertTo-Json) -SessionVariable stu
($ls.Content | ConvertFrom-Json).ok | Out-Null

Write-Host "9) Ver nota matematicas (2° bimestre)..."
$gg = Invoke-WebRequest -UseBasicParsing -Uri "$base/api/student/get_grade.php" -Method Post -ContentType "application/json" -Body (@{ subject_code="math"; bimester=2 } | ConvertTo-Json) -WebSession $stu
$grade = ($gg.Content | ConvertFrom-Json).grade

Write-Host ""
Write-Host "OK -> Maestro: $teacherUser / $teacherPass"
Write-Host "OK -> Alumno : $studentUser / $studentPass"
Write-Host "OK -> Nota (math, bim 2) = $grade"

if ($grade -ne 88) {
  throw "Fallo: se esperaba 88 y se obtuvo $grade"
}
