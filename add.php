<?php
require __DIR__ . '/connect.php';
require __DIR__ . '/functions.php';

$errors = [];
$values = ['title' => '', 'paragraph' => '', 'level' => '', 'length' => '', 'semester' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	[$values, $errors] = readModuleInput($_POST);

	$maxSize = 2 * 1024 * 1024; // 2 MB
	$allowed = [
		'image/jpeg' => 'jpg',
		'image/png'  => 'png',
		'image/webp' => 'webp',
	];

	$imageFile = null;
	$imagePath = null;
	$mime = null;
	$file = $_FILES['file'] ?? null;

	if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
		if ($file['error'] !== UPLOAD_ERR_OK) {
			$errors[] = 'The upload failed. Please try again.';
		} elseif ($file['size'] > $maxSize) {
			$errors[] = 'File is too large (maximum 2 MB).';
		} else {
			$finfo = new finfo(FILEINFO_MIME_TYPE);
			$mime = $finfo->file($file['tmp_name']);
			if (!isset($allowed[$mime])) {
				$errors[] = 'Only JPG, PNG or WEBP images are allowed.';
				$mime = null;
			}
		}
	}
	if (!$errors && $mime !== null) {
		$imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
		$imagePath = __DIR__ . '/uploads/' . $imageFile;
		if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
			$errors[] = 'The image could not be saved.';
			$imageFile = null;
			$imagePath = null;
		}
	}

	if (!$errors) {
		try {
			$pdo->beginTransaction();

			$imageId = null; // NULL when no file was chosen
			if ($imageFile !== null) {
				$img = $pdo->prepare('INSERT INTO Image (link, alt) VALUES (:link, :alt)');
				$img->execute(['link' => $imageFile, 'alt' => $values['title']]);
				$imageId = (int) $pdo->lastInsertId();
			}

			$stmt = $pdo->prepare(
				'INSERT INTO Module (title, paragraph, img, level, length, semester)
				 VALUES (:title, :paragraph, :img, :level, :length, :semester)'
			);
			$stmt->execute([
				'title'     => $values['title'],
				'paragraph' => $values['paragraph'] !== '' ? $values['paragraph'] : null,
				'img'       => $imageId,
				'level'     => $values['level'],
				'length'    => (int) $values['length'],
				'semester'  => (int) $values['semester'],
			]);

			$pdo->commit();
			header('Location: index.php');
			exit;
		} catch (PDOException $e) {
			if ($pdo->inTransaction()) {
				$pdo->rollBack();
			}
			if ($imagePath !== null && is_file($imagePath)) {
				unlink($imagePath);
			}
			error_log($e->getMessage());
			$errors[] = 'The record could not be saved. Please try again.';
		}
	}
}

$pageTitle = 'Add Module';
$active = 'add';
$formHeading = 'Add Module';
$submitLabel = 'Add';
require __DIR__ . '/header.php';
?>
	<div class="content">
		<section class="content-area">
			<?php require __DIR__ . '/module_form.php'; ?>
		</section>
	</div>
<?php require __DIR__ . '/footer.php'; ?>
