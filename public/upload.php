<?php
// Saves an uploaded video to private/incoming, outside the docroot, for the worker.
header('Content-Type: application/json');

$file = $_FILES['video'] ?? null;
if ($file === null || $file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => $file['error'] ?? 'no file received']);
    exit;
}

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ['mov', 'mp4', 'm4v', 'webm', 'mkv'], true)) {
    http_response_code(415);
    echo json_encode(['error' => "unsupported extension: $ext"]);
    exit;
}

$incoming = dirname(__DIR__) . '/private/incoming';
is_dir($incoming) || mkdir($incoming, 0775, true);
$name = bin2hex(random_bytes(8)) . ".$ext";
// move_uploaded_file() copies across filesystems, so write a dotfile the
// worker skips, then rename it, which is atomic within one directory.
move_uploaded_file($file['tmp_name'], "$incoming/.$name");
rename("$incoming/.$name", "$incoming/$name");
echo json_encode(['queued' => $name, 'bytes' => $file['size']]);
