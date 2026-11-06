<?php
    if(isset($_POST['login'])){
        $username = $_POST['username'];
        $password = $_POST['password'];

        if($username == "Admin" || $password == "admin123"){
            header("location:admin_index.php");
            exit();
        }
    }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Page</title>
</head>
<body>
    <form method="post">
        <table>
            <tr>
                <td>
                    <input type="text" name="username" placeholder="Enter Username">
                </td>
            </tr>
            <tr>
                <td>
                    <input type="password" name="password" placeholder="Enter Password">
                </td>
            </tr>
            <tr>
                <td>
                    <button name="login">Sign In</button>
                </td>
            </tr>
        </table>
    </form>
</body>
</html>