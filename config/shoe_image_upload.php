<?php
function upload_shoe_image(array $file, string $brand, string $shoeName, string $color): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
        throw new RuntimeException('Please select a valid image.');
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('The image must be 5 MB or smaller.');
    }

    $imageInfo = getimagesize($file['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    if ($imageInfo === false || !isset($extensions[$imageInfo['mime']])) {
        throw new RuntimeException('Only JPG, PNG, GIF, and WebP images are allowed.');
    }

    $parts = [];
    foreach ([$brand, $shoeName, $color] as $part) {
        $part = strtolower(trim($part));
        $part = preg_replace('/[^a-z0-9]+/', '-', $part);
        $part = trim(substr($part, 0, 80), '-');
        if ($part === '') {
            throw new RuntimeException('The brand, shoe name, and color must form a valid image filename.');
        }
        $parts[] = $part;
    }

    $filenameBase = implode('_', $parts);
    $extension = $extensions[$imageInfo['mime']];
    $filename = $filenameBase . '.' . $extension;
    $suffix = 2;
    while (file_exists(__DIR__ . '/../images/' . $filename)) {
        $filename = $filenameBase . '_' . $suffix . '.' . $extension;
        $suffix++;
    }
    $targetPath = __DIR__ . '/../images/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new RuntimeException('Could not save the uploaded image.');
    }

    return 'images/' . $filename;
}
