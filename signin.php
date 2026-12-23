<?php
require_once 'config.php';
session_start();

if (isset($_SESSION['username'])) {
    header("Location: animationagence.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    

    if (!empty($email) && !empty($password)) {
        $stmt = $pdo->prepare("SELECT id, email, password, role FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['username'] = $user['email'];
            $_SESSION['user_id'] = $user['id']; 
            $_SESSION['role'] = $user['role'];

            header("Location: animationagence.php");
            exit();
        } else {
            $error = 'Invalid email or password.';
        }
    } else {
        $error = 'Please enter both email and password.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Login | ABH</title>
  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- Font Awesome for Icons (Optional) -->
  <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
</head>

<body class="bg-gray-100 min-h-screen flex items-center justify-center">

  <!-- Container -->
  <div class="bg-white rounded-2xl shadow-lg flex flex-col lg:flex-row overflow-hidden w-full max-w-5xl transition-all duration-300 hover:shadow-2xl hover:scale-[1.01]">

    <!-- Login Form Section -->
    <div class="w-full lg:w-1/2 p-8 lg:p-12">
      <h2  style="align:center" class="text-2xl font-bold text-gray-900 mb-2 ">Login </h2>
      <p class="text-sm text-gray-500 mb-6"> Your email and password to sign in</p>

      <form method="POST" action="">
  <input 
    type="email" 
    name="email" 
    placeholder="Email" 
    required
    class="mb-4 w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-400" 
  />
  
  <input 
    type="password" 
    name="password" 
    placeholder="Password" 
    required
    class="mb-4 w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-400" 
  />
  
  <button 
    type="submit"
    class="w-full py-3 bg-blue-500 text-white font-semibold rounded-lg hover:bg-blue-600 transition duration-300">
    Sign in
  </button>
</form>

      
        
      </p>
    </div>

    <!-- Logo Section -->
    <div class="hidden lg:flex w-full lg:w-1/2 bg-blue-100 items-center justify-center">
      <img src="images/abhlogo.png" alt="ABH Logo" class="max-w-xs w-60 h-auto object-contain drop-shadow-md">
    </div>

  </div>

</body>
</html>
