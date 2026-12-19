<?php
require __DIR__ . '/connect.php';
require __DIR__ . '/functions.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
	header('Location: index.php');
	exit;
}

$stmt = $pdo->prepare(
	'SELECT m.id, m.title, m.img, i.link AS image
	 FROM Module m LEFT JOIN Image i ON m.img = i.id
	 WHERE m.id = :id'
);
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();
if (!$record) {
	exit('Record not found.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	try {
		$pdo->beginTransaction();

		// Child rows first (foreign keys point at Module)
		foreach (['ModuleDocs', 'ModuleVideo', 'TeacherDocs'] as $table) {
			$pdo->prepare("DELETE FROM $table WHERE module_id = :id")->execute(['id' => $id]);
		}

		$del = $pdo->prepare('DELETE FROM Module WHERE id = :id');
		$del->execute(['id' => $id]);

		$filePath = null;
		if ($record['img'] !== null) {
			$imgDel = $pdo->prepare(
				'DELETE FROM Image WHERE id = :img
				 AND NOT EXISTS (SELECT 1 FROM Module WHERE img = :img2)'
			);
			$imgDel->execute(['img' => $record['img'], 'img2' => $record['img']]);
			if ($imgDel->rowCount() > 0 && !empty($record['image'])) {
				$filePath = __DIR__ . '/uploads/' . basename($record['image']);
			}
		}

		$pdo->commit();

		if ($filePath !== null && is_file($filePath)) {
			unlink($filePath);
		}
		header('Location: index.php');
		exit;
	} catch (PDOException $e) {
		if ($pdo->inTransaction()) {
			$pdo->rollBack();
		}
		error_log($e->getMessage());
		$error = 'This record could not be deleted.';
	}
}

$pageTitle = 'Delete Module';
$active = 'docs';
require __DIR__ . '/header.php';
?>
	<div class="content">
		<section class="content-area">
			<div class="module-info">
				<h2>Delete Module</h2>
				<?php if ($error): ?>
					<p class="errors"><?= e($error) ?></p>
				<?php endif; ?>
				<p>Are you sure you want to delete
				   <strong><?= e($record['title']) ?></strong>?</p>
				<form method="post" class="form">
					<div class="actions">
						<button type="submit">Yes, delete</button>
						<a href="index.php">Cancel</a>
					</div>
				</form>
			</div>
		</section>
	</div>
<?php require __DIR__ . '/footer.php'; ?>
