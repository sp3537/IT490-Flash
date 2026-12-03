<?php
session_start();
require_once('rmq.php');
$msg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request = [
        'type'     => 'login',
        'username' => trim($_POST['username']),
        'password' => $_POST['password']
    ];
    $response = sendToBackend($request);

    $key = $response['sessionKey'] ?? $response['session_key'] ?? '';
    if (isSuccess($response) && !empty($key)) {
        $_SESSION['username']   = $request['username'];
        $_SESSION['sessionKey'] = $key;
        header("Location: home.php");
        exit();
    }
    $msg = is_array($response) && isset($response['message']) ? $response['message'] : "Invalid username or password.";
    logEvent("warning", "Failed login for user '" . $request["username"] . "' from " . $_SERVER["REMOTE_ADDR"]);
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login</title>
  <style>
    body { font-family: Arial, sans-serif; background: #f2f2f2; }
    .box { width: 90%; max-width: 320px; box-sizing: border-box; margin: 60px auto; background: white; padding: 25px; border-radius: 8px; }
    input { width: 100%; padding: 8px; margin: 6px 0 14px; box-sizing: border-box; }
    button { width: 100%; padding: 10px; background: #0066cc; color: white; border: none; border-radius: 4px; cursor: pointer; }
    .error { color: red; }
    .ok { color: green; }
  </style>
</head>
<body>
  <div class="box">
    <h2>Log In</h2>
    <?php if (isset($_GET['registered'])) echo "<p class='ok'>Account created! You can log in now.</p>"; ?>
    <?php if ($msg) echo "<p class='error'>" . htmlspecialchars($msg) . "</p>"; ?>
    <form method="POST">
      Username <input type="text" name="username" required>
      Password <input type="password" name="password" required>
      <button type="submit">Log In</button>
    </form>
    <p>No account? <a href="register.php">Register</a></p>
  </div>
</body>
</html>
