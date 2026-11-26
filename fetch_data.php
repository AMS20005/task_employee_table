<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

require_once 'config.php';

$draw   = isset($_POST['draw']) ? intval($_POST['draw']) : 1;
$start  = isset($_POST['start']) ? max(0, intval($_POST['start'])) : 0;
$length = isset($_POST['length']) ? intval($_POST['length']) : 10;
$search = trim($_POST['search']['value'] ?? '');

$totalQuery   = mysqli_query($conn, "SELECT COUNT(emp_id) AS count FROM employee");
$totalRow     = mysqli_fetch_assoc($totalQuery);
$totalRecords = intval($totalRow['count'] ?? 0);

$whereSql = "";
$searchTerm = "%" . $search . "%";

if ($search !== '') {
    $whereSql = " WHERE fullname LIKE ?
                  OR email LIKE ?
                  OR CAST(salary AS CHAR) LIKE ? ";
}

$filteredRecords = $totalRecords;

if ($search !== '') {
    $countStmt = mysqli_prepare($conn, "SELECT COUNT(emp_id) AS count FROM employee" . $whereSql);
    mysqli_stmt_bind_param($countStmt, "sss", $searchTerm, $searchTerm, $searchTerm);
    mysqli_stmt_execute($countStmt);
    $countRes = mysqli_stmt_get_result($countStmt);
    $countRow = mysqli_fetch_assoc($countRes);
    $filteredRecords = intval($countRow['count'] ?? 0);
    mysqli_stmt_close($countStmt);
}

$sql = "SELECT emp_id, fullname, email, date_of_birth, date_of_joining, salary
        FROM employee" . $whereSql . "
        ORDER BY emp_id ASC
        LIMIT ?, ?";

$stmt = mysqli_prepare($conn, $sql);

if ($search !== '') {
    mysqli_stmt_bind_param($stmt, "sssii", $searchTerm,  $searchTerm, $searchTerm, $start, $length);
} else {
    mysqli_stmt_bind_param($stmt, "ii", $start, $length);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$data = array();
$no   = $start + 1;

while ($row = mysqli_fetch_assoc($result)) {
    $id       = intval($row['emp_id']);
    $fullname = htmlspecialchars($row['fullname'] ?? '', ENT_QUOTES, 'UTF-8');
    $email    = htmlspecialchars($row['email'] ?? '', ENT_QUOTES, 'UTF-8');
    $dob      = htmlspecialchars($row['date_of_birth'] ?? '', ENT_QUOTES, 'UTF-8');
    $doj      = htmlspecialchars($row['date_of_joining'] ?? '', ENT_QUOTES, 'UTF-8');
    $salary   = htmlspecialchars($row['salary'] ?? '', ENT_QUOTES, 'UTF-8');

    $actions = '
        <button type="button" onclick="openEditModal(\'' . $id . '\', \'' . addslashes($fullname) . '\', \'' . $email . '\', \'' . $dob . '\', \'' . $doj . '\', \'' . $salary . '\')">update</button>
        <button type="button" onclick="openDeleteModal(\'' . $id . '\')">delete</button>
    ';

    $data[] = array(
        $id,
        $fullname,
        $email,
        $dob,
        $doj,
        $salary,
        $actions
    );
}

mysqli_stmt_close($stmt);

$response = array(
    "draw"            => $draw,
    "recordsTotal"    => $totalRecords,
    "recordsFiltered" => $filteredRecords,
    "data"            => $data
);

echo json_encode($response);
?>