<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Store an uploaded image and return its relative public path.
 * Only verified JPEG, PNG, and WebP images are accepted.
 */
function store_post_image(array $file): string
{
    $uploadError = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($uploadError !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'The image exceeds the server upload limit. Please use a smaller image.',
            UPLOAD_ERR_FORM_SIZE => 'The image exceeds the allowed upload size.',
            UPLOAD_ERR_PARTIAL => 'The image was only partially uploaded. Please try again.',
            UPLOAD_ERR_NO_FILE => 'Please choose an image to upload.',
            UPLOAD_ERR_NO_TMP_DIR => 'The server temporary upload folder is missing.',
            UPLOAD_ERR_CANT_WRITE => 'The server could not write the uploaded image.',
            UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the image upload.',
        ];

        throw new RuntimeException(
            $messages[$uploadError] ?? 'An unknown image upload error occurred.'
        );
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Images must be 5 MB or smaller.');
    }

    $tmp = (string) ($file['tmp_name'] ?? '');

    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new RuntimeException('The uploaded image could not be verified.');
    }

    $imageInfo = @getimagesize($tmp);
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!$imageInfo || !isset($allowed[$mime])) {
        throw new RuntimeException('Please upload a valid JPG, PNG, or WebP image.');
    }

    $directory = dirname(__DIR__) . '/uploads/posts';

    if (!is_dir($directory) &&
        !mkdir($directory, 0755, true) &&
        !is_dir($directory)) {
        throw new RuntimeException('The upload folder could not be created.');
    }

    if (!is_writable($directory)) {
        throw new RuntimeException('The upload folder is not writable by PHP.');
    }

    $filename = bin2hex(random_bytes(20)) . '.' . $allowed[$mime];
    $destination = $directory . '/' . $filename;

    if (!move_uploaded_file($tmp, $destination)) {
        error_log('Summerly upload failed. Destination: ' . $destination);

        throw new RuntimeException(
            'PHP could not move the uploaded image. Check the server upload directory and PHP error log.'
        );
    }

    return 'uploads/posts/' . $filename;
}

function delete_post_image(?string $path): void
{
    if (!$path || !str_starts_with($path, 'uploads/posts/')) {
        return;
    }

    $fullPath = dirname(__DIR__) . '/' . $path;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

/** Replace the tags attached to a post using a comma-separated input. */
function sync_post_tags(PDO $pdo, int $postId, string $tagInput): void
{
    $pdo->prepare('DELETE FROM post_tags WHERE post_id = ?')->execute([$postId]);

    $names = array_slice(array_unique(array_filter(array_map(
        static fn(string $tag): string => trim(mb_substr($tag, 0, 50)),
        explode(',', $tagInput)
    ))), 0, 10);

    foreach ($names as $name) {
        $slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $name), '-'));
        if ($slug === '') {
            continue;
        }

        $pdo->prepare('INSERT INTO tags (name, slug) VALUES (?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name)')
            ->execute([$name, $slug]);

        $tagQuery = $pdo->prepare('SELECT id FROM tags WHERE slug = ? LIMIT 1');
        $tagQuery->execute([$slug]);
        $tagId = $tagQuery->fetchColumn();

        if ($tagId) {
            $pdo->prepare('INSERT IGNORE INTO post_tags (post_id, tag_id) VALUES (?, ?)')
                ->execute([$postId, (int) $tagId]);
        }
    }
}

function post_return_url(string $fallback = 'index.php'): string
{
    $candidate = (string) ($_POST['return_to'] ?? $_GET['return_to'] ?? $fallback);
    if ($candidate === '' || str_contains($candidate, '://') || str_starts_with($candidate, '//')) {
        return $fallback;
    }
    return $candidate;
}
