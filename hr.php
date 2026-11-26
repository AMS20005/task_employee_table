
<?php
session_start();

if (!isset($_SESSION['admin_id']) || $_SESSION['admin_role'] !== 'super_admin') {
    header("Location: login.php");
    exit;
}

$error = "";

require_once 'config.php';

// Add HR
if (isset($_POST['add_hr'])) {

    $userName = $_POST['user_name'];
    $email = $_POST['email'];
    $plainPassword = $_POST['password'];
    $role = 'admin';

    $checkEmail = "SELECT email FROM HR WHERE email = ?";
    $stmt = mysqli_prepare($conn, $checkEmail);

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {

        $error = "Email already exists.";
        mysqli_stmt_close($stmt);

    } else {

        mysqli_stmt_close($stmt);

        $password = password_hash($plainPassword, PASSWORD_DEFAULT);

        $sql = "INSERT INTO HR (user_name, email, password, role)
                VALUES (?, ?, ?, ?)";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "ssss",
            $userName,
            $email,
            $password,
            $role
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        header("Location: " . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Delete HR
if (isset($_POST['delete_hr'])) {

    $hrId = (int) $_POST['delete_hr'];

    $sql = "DELETE FROM HR WHERE id = ? AND role = 'admin'";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "i", $hrId);

    mysqli_stmt_execute($stmt);

    mysqli_stmt_close($stmt);

    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>hr registeration</title>
    <style>
            * {
                box-sizing: border-box;
                margin: 0;
                padding: 0;
            }

            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background-color: #f4f6f9;
                color: #2c3e50;
                padding: 35px 20px;
            }

            .container {
                max-width: 950px;
                margin: 0 auto;
                background-color: #ffffff;
                padding: 28px;
                border-radius: 10px;
                box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
            }

            /* Add HR Button */
            #addHR {
                background-color: #27ae60;
                color: #ffffff;
                border: none;
                padding: 10px 18px;
                font-size: 14px;
                font-weight: 600;
                border-radius: 6px;
                cursor: pointer;
                margin-top: 16px;
                margin-bottom: 18px;
                transition: background-color 0.2s ease, transform 0.1s ease;
            }

            #addHR:hover {
                background-color: #219150;
            }

            #addHR:active {
                transform: scale(0.98);
            }

            /* Navigation / Action Buttons */
            a {
                text-decoration: none;
            }

            #hrBtn {
                background-color: #2c3e50;
                color: #ffffff;
                border: none;
                padding: 9px 16px;
                font-size: 14px;
                font-weight: 500;
                border-radius: 6px;
                cursor: pointer;
                margin-right: 8px;
                transition: background-color 0.2s ease;
            }

            #hrBtn:hover {
                background-color: #1a252f;
            }

            a[href="logout.php"] #hrBtn {
                background-color: #e74c3c;
            }

            a[href="logout.php"] #hrBtn:hover {
                background-color: #c0392b;
            }

            /* HR Table */
            #hr_table {
                width: 100%;
                border-collapse: collapse;
                border: none;
                margin-top: 8px;
                overflow: hidden;
                border-radius: 8px;
            }

            #hr_table caption {
                caption-side: top;
                font-size: 20px;
                font-weight: 700;
                color: #2c3e50;
                margin-bottom: 14px;
                text-align: center;
                letter-spacing: 0.4px;
            }

            #hr_table thead th {
                background-color: #2c3e50;
                color: #ffffff;
                padding: 13px 15px;
                text-align: left;
                font-size: 14px;
                font-weight: 600;
                border: none;
            }

            #hr_table tbody td {
                padding: 12px 15px;
                border: none;
                border-bottom: 1px solid #e5e7eb;
                font-size: 14px;
                color: #334155;
            }

            #hr_table tbody tr:nth-child(even) {
                background-color: #f8fafc;
            }

            #hr_table tbody tr:hover {
                background-color: #eef2f7;
            }

            /* Delete Button inside Table */
            #hr_table tbody td button {
                background-color: #e74c3c;
                color: #ffffff;
                border: none;
                padding: 6px 13px;
                font-size: 13px;
                font-weight: 600;
                border-radius: 5px;
                cursor: pointer;
                transition: background-color 0.2s ease;
            }

            #hr_table tbody td button:hover {
                background-color: #c0392b;
            }
            .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);

            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background-color: white;
            padding: 30px;
            width: 400px;
            max-width: 90%;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
        }

        .modal-content h3 {
            margin-bottom: 20px;
            text-align: center;
            color: #2c3e50;
        }

        /* Input Fields */
        .modal-content input {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;

            border: 1px solid #d1d5db;
            border-radius: 6px;

            font-size: 14px;
            outline: none;
        }

        .modal-content input:focus {
            border-color: #3498db;
        }

        /* Modal Buttons */
        .modal-content button {
            padding: 10px 18px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
        }
        .modal-content form {
            display: flex;
            flex-direction: column;
        }

        .modal-content button {
            margin-bottom: 10px;
        }

        .modal-content button[type="submit"] {
            background-color: #27ae60;
            color: white;
        }

        .modal-content button[type="submit"]:hover {
            background-color: #219150;
        }

        .modal-content button[type="button"] {
            background-color: #e74c3c;
            color: white;
        }

        .modal-content button[type="button"]:hover {
            background-color: #c0392b;
        }
        #deleteModal .modal-content p {
            text-align: center;
            margin-bottom: 20px;
            color: #555;
        }

        #deleteModal button[type="submit"] {
            background-color: #e74c3c;
            color: white;
        }

        #deleteModal button[type="submit"]:hover {
            background-color: #c0392b;
        }
        .error-message {
            color: #e74c3c;
            background-color: #fdecea;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 15px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="container">           
             <button id="addHR" type="button" onclick="openModal()" >Add HR</button>

        <table id="hr_table">
            <caption>HR Table</caption>
            <thead>
                <tr>
                    <th>Emp ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody> 
              <?php
                $sql = "SELECT * FROM HR";
                $result = mysqli_query($conn, $sql);
                $no = 1;

                while ($row = mysqli_fetch_assoc($result)) {

                    echo "<tr>";

                    echo "<td>" . htmlspecialchars($no++) . "</td>";
                    echo "<td>" . htmlspecialchars($row['user_name']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['role']) . "</td>";

                    echo "<td>";

                    if ($row['role'] == 'admin') {

                    echo "
                        <button type='button'
                                onclick='openDeleteModal(" . (int)$row['id'] . ")'>
                            Delete
                        </button>
                    ";
                    }

                    echo "</td>";
                    echo "</tr>";
                }
                ?>
            </tbody>
            
            
        </table>
        <a href="show.php">
                <button id="hrBtn" type="button" >Employee table</button>
            </a>
            <a href="logout.php">
                <button id="hrBtn" type="button" >Logout</button>
            </a>
            
    </div>
    <div id="addModal" class="modal">

    <div class="modal-content">

        <h3>Add New HR</h3>
        <?php if ($error != ""): ?>
        <p class="error-message">
            <?php echo htmlspecialchars($error); ?>
        </p>
    <?php endif; ?>

        <form method="POST">

            <input type="text" name="user_name"
                   placeholder="Full Name" required>

            <input type="email" name="email"
                   placeholder="Email" required>

            <input type="password" name="password"
                   placeholder="Password" required>

            <button type="submit" name="add_hr">
                Save
            </button>

            <button type="button" onclick="closeModal()">
                Cancel
            </button>

        </form>

            </div>

        </div>
    <div id="deleteModal" class="modal">

    <div class="modal-content">

        <h3>Delete HR</h3>

        <p>Are you sure you want to delete this HR account?</p>

        <form method="POST">

            <input type="hidden" name="delete_hr" id="delete_hr_id">

            <button type="submit" style="background-color: red; color: white;" >
                Yes, Delete
            </button>

            <button type="button" style="background-color: green; color: black;" onclick="closeDeleteModal()">
                Cancel
            </button>

        </form>

    </div>

</div>
   <script>

function openModal() {

    document.getElementById('addModal').style.display = 'flex';

}

function closeModal() {

    document.getElementById('addModal').style.display = 'none';

}
function openDeleteModal(id) {

    document.getElementById('delete_hr_id').value = id;

    document.getElementById('deleteModal').style.display = 'flex';

}

function closeDeleteModal() {

    document.getElementById('deleteModal').style.display = 'none';

}
<?php if ($error != ""): ?>
    openModal();
<?php endif; ?>
</script>
</body>
</html>