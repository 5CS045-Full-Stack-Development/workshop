<?php

const LEVELS = ['Beginner', 'Intermediate', 'Advanced'];

function formatDuration($weeks) {
	return (int) $weeks === 1 ? "1 week" : $weeks . " weeks";
}

// Short escape helper
function e($value) {
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Validate the Module text fields (shared by add.php and edit.php).
// Returns [cleanValues, errors].
function readModuleInput(array $post): array {
	$v = [
		'title'     => trim($post['title'] ?? ''),
		'paragraph' => trim($post['paragraph'] ?? ''),
		'level'     => trim($post['level'] ?? ''),
		'length'    => trim($post['length'] ?? ''),
		'semester'  => trim($post['semester'] ?? ''),
	];
	$errors = [];

	if ($v['title'] === '' || mb_strlen($v['title']) > 255) {
		$errors[] = 'Title is required and must be 255 characters or fewer.';
	}
	if (mb_strlen($v['paragraph']) > 5000) {
		$errors[] = 'Description must be 5000 characters or fewer.';
	}
	if (!in_array($v['level'], LEVELS, true)) {
		$errors[] = 'Please choose a valid level.';
	}
	if (filter_var($v['length'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 104]]) === false) {
		$errors[] = 'Length must be a whole number of weeks (1-104).';
	}
	if (filter_var($v['semester'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 8]]) === false) {
		$errors[] = 'Semester must be a whole number (1-8).';
	}
	return [$v, $errors];
}
