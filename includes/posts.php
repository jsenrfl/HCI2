<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Store an uploaded image and return its relative public path.
 * Only verified JPEG, PNG, and WebP images are accepted.
 */
function store_post_image(array $file): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Please choose an image to upload.');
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
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('The upload folder could not be created.');
    }

    $filename = bin2hex(random_bytes(20)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($tmp, $directory . '/' . $filename)) {
        throw new RuntimeException('The image could not be saved. Please try again.');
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
