<?php
// Initialize variables
$name = $email = $password = $confirm_password = "";
$errors = [];
$success_message = "";

// If form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    // Validation
    if (empty($name)) {
        $errors['name'] = "Name is required.";
    }

    if (empty($email)) {
        $errors['email'] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Invalid email format.";
    }

    if (empty($password)) {
        $errors['password'] = "Password is required.";
    } elseif (strlen($password) < 6) {
        $errors['password'] = "Password must be at least 6 characters.";
    } elseif (!preg_match('/[!@#$%^&*]/', $password)) {
        $errors['password'] = "Password must contain at least one special character.";
    }

    if ($password !== $confirm_password) {
        $errors['confirm_password'] = "Passwords do not match.";
    }

    if (empty($errors)) {

        $jsonFile = __DIR__ . DIRECTORY_SEPARATOR . "users.json";

        if (!file_exists($jsonFile)) {
            if (file_put_contents($jsonFile, json_encode([], JSON_PRETTY_PRINT)) === false) {
                $errors['file'] = "Error initializing users.json.";
            }
        }

        if (empty($errors)) {
            $jsonData = file_get_contents($jsonFile);

            if ($jsonData === false) {
                $errors['file'] = "Error reading users.json.";
            } else {
                $users = json_decode($jsonData, true);

                if (!is_array($users)) {
                    $users = [];
                }

                $emailExists = false;
                foreach ($users as $u) {
                    if (isset($u['email']) && strtolower($u['email']) === strtolower($email)) {
                        $emailExists = true;
                        break;
                    }
                }

                if ($emailExists) {
                    $errors['email'] = "Email already registered.";
                } else {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                    $newUser = [
                        "name" => $name,
                        "email" => $email,
                        "password" => $hashedPassword
                    ];

                    $users[] = $newUser;

                    if (file_put_contents($jsonFile, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) === false) {
                        $errors['file'] = "Error writing to users.json.";
                    } else {
                        $success_message = "🎉 Registration Successful!";
                        $name = $email = $password = $confirm_password = "";
                    }
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>User Registration</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: "Poppins", sans-serif;
        }

        body {
            background: #0d0d0d;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0;
        }

        .card {
            width: 400px;
            background: #1b1b1b;
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.7);
            animation: fadeIn 0.5s ease-out;
        }

        .card h2 {
            text-align: center;
            margin-bottom: 20px;
            color: #fff;
        }

        label {
            font-weight: 600;
            display: block;
            margin-bottom: 6px;
            color: #ddd;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #444;
            background: #262626;
            border-radius: 10px;
            color: #eee;
            margin-bottom: 10px;
            transition: 0.3s;
        }

        input:focus {
            border-color: #6c63ff;
            box-shadow: 0 0 8px rgba(108,99,255,0.5);
            outline: none;
        }

        .error {
            color: #ff6b6b;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .success {
            background: #0dbf6b;
            color: white;
            padding: 12px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .btn {
            width: 100%;
            padding: 14px;
            background: #6c63ff;
            color: white;
            border: none;
            font-size: 16px;
            border-radius: 10px;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn:hover {
            background: #5249ff;
            box-shadow: 0 6px 18px rgba(108,99,255,0.3);
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(25px); }
            to   { opacity: 1; transform: translateY(0); }
        }
    </style>

</head>

<body>

<div class="card">

    <h2>User Registration</h2>

    <?php if ($success_message): ?>
        <div class="success"><?= $success_message ?></div>
    <?php endif; ?>

    <form method="POST" action="">

        <label>Name</label>
        <input type="text" name="name" value="<?= htmlspecialchars($name) ?>">
        <div class="error"><?= $errors['name'] ?? '' ?></div>

        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($email) ?>">
        <div class="error"><?= $errors['email'] ?? '' ?></div>

        <label>Password</label>
        <input type="password" name="password">
        <div class="error"><?= $errors['password'] ?? '' ?></div>

        <label>Confirm Password</label>
        <input type="password" name="confirm_password">
        <div class="error"><?= $errors['confirm_password'] ?? '' ?></div>

        <div class="error"><?= $errors['file'] ?? '' ?></div>

        <button type="submit" class="btn">Register</button>

    </form>
</div>

</body>
</html>
