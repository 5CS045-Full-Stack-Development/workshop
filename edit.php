<?php
require __DIR__ . '/connect.php';
require __DIR__ . '/functions.php';

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
	header('Location: index.php');
	exit;
}

$stmt = $pdo->prepare(
	'SELECT m.id, m.title, m.paragraph, m.img, m.level, m.length, m.semester, i.link AS image
	 FROM Module m LEFT JOIN Image i ON m.img = i.id
	 WHERE m.id = :id'
);
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();
if (!$record) {
	exit('Record not found.');
}

$values = [
	'title'     => $record['title'] ?? '',
	'paragraph' => $record['paragraph'] ?? '',
	'level'     => $record['level'] ?? '',
	'length'    => (string) ($record['length'] ?? ''),
	'semester'  => (string) ($record['semester'] ?? ''),
];
$errors = [];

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
		$oldFile = null;
		try {
			$pdo->beginTransaction();

			$newImageId = null; // NULL keeps the current image
			if ($imageFile !== null) {
				$img = $pdo->prepare('INSERT INTO Image (link, alt) VALUES (:link, :alt)');
				$img->execute(['link' => $imageFile, 'alt' => $values['title']]);
				$newImageId = (int) $pdo->lastInsertId();
			}

			$stmt = $pdo->prepare(
				'UPDATE Module
				 SET title = :title, paragraph = :paragraph, level = :level,
				     length = :length, semester = :semester,
				     img = COALESCE(:img, img)
				 WHERE id = :id'
			);
			$stmt->execute([
				'title'     => $values['title'],
				'paragraph' => $values['paragraph'] !== '' ? $values['paragraph'] : null,
				'level'     => $values['level'],
				'length'    => (int) $values['length'],
				'semester'  => (int) $values['semester'],
				'img'       => $newImageId,
				'id'        => $id,
			]);

			// Remove the old Image row (only if no other module uses it)
			if ($newImageId !== null && $record['img'] !== null) {
				$del = $pdo->prepare(
					'DELETE FROM Image WHERE id = :old
					 AND NOT EXISTS (SELECT 1 FROM Module WHERE img = :old2)'
				);
				$del->execute(['old' => $record['img'], 'old2' => $record['img']]);
				if ($del->rowCount() > 0 && !empty($record['image'])) {
					$oldFile = __DIR__ . '/uploads/' . basename($record['image']);
				}
			}

			$pdo->commit();

			// Delete the old file only after the database change succeeded
			if ($oldFile !== null && is_file($oldFile)) {
				unlink($oldFile);
			}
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

$pageTitle = 'Edit Module';
$active = 'docs';
$formHeading = 'Edit Module';
$submitLabel = 'Save changes';
$currentImage = $record['image'];
require __DIR__ . '/header.php';
?>
	<div class="content">
		<section class="content-area">
			<?php require __DIR__ . '/module_form.php'; ?>
		</section>
	</div>
<?php require __DIR__ . '/footer.php'; ?>
