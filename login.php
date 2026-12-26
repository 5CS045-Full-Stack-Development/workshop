<?php
require __DIR__ . '/session_config.php';
require __DIR__ . '/connect.php';
require __DIR__ . '/functions.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([trim($_POST['username'] ?? '')]);
    $user = $stmt->fetch();

    if ($user && password_verify($_POST['password'] ?? '', $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['username'];

        header('Location: index.php');
        exit;
    }

    $error = 'Incorrect username or password.';
}

$pageTitle = 'Login';
require __DIR__ . '/header.php';
?>
	<div class="content">
		<section class="content-area">
			<div class="module-info">
				<h2>Login</h2>
				<?php if ($error): ?>
					<p class="errors"><?= e($error) ?></p>
				<?php endif; ?>
				<form method="post" class="form">
					<input type="text" name="username" placeholder="Username">
					<input type="password" name="password" placeholder="Password">
					<button type="submit">Login</button>
				</form>
			</div>
		</section>
	</div>
<?php require __DIR__ . '/footer.php'; ?>
