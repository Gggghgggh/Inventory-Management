<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Password Hasher</title>
  <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
  <div class="bg-white shadow-md rounded-lg p-6 w-full max-w-md">
    <h2 class="text-xl font-semibold mb-4 text-center">🔐 Password Hasher</h2>

    <?php if ($_SERVER["REQUEST_METHOD"] === "POST" && !empty($_POST["password"])): ?>
      <?php
        $plainPassword = trim($_POST["password"]);
        $hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);
      ?>
      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1">Your Password:</label>
        <div class="p-2 bg-gray-100 rounded border"><?= htmlspecialchars($plainPassword) ?></div>
      </div>
      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1">Hashed Version:</label>
        <textarea class="w-full p-2 bg-gray-100 rounded border text-sm" rows="3" readonly><?= $hashedPassword ?></textarea>
      </div>
      <a href="hash_password.php" class="block text-blue-600 hover:underline text-sm">Hash another password</a>
    <?php else: ?>
      <form method="POST">
        <label class="block text-sm font-medium text-gray-700 mb-1">Enter Password to Hash:</label>
        <input type="password" name="password" required class="w-full p-2 mb-4 border rounded focus:outline-none focus:ring-2 focus:ring-blue-500">
        <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded hover:bg-blue-700">
          Generate Hashed Password
        </button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
