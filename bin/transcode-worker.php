<?php
// Turns each upload in private/incoming into an H.264 MP4 and a poster JPEG.
$root = dirname(__DIR__);
$incoming = "$root/private/incoming";
$failed = "$root/private/failed";
$videos = "$root/public/videos";
foreach ([$incoming, $failed, $videos] as $dir) {
    is_dir($dir) || mkdir($dir, 0775, true);
}

while (true) {
    foreach (glob("$incoming/*") as $src) {
        $id = pathinfo($src, PATHINFO_FILENAME);
        $part = "$videos/.$id.mp4";
        $start = microtime(true);
        $ok = run(['ffmpeg', '-hide_banner', '-loglevel', 'error', '-y', '-i', $src,
                '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '23', '-pix_fmt', 'yuv420p',
                '-c:a', 'aac', '-b:a', '128k', '-movflags', '+faststart', $part])
            && run(['ffmpeg', '-hide_banner', '-loglevel', 'error', '-y', '-ss', '1', '-i', $part,
                '-frames:v', '1', '-vf', 'scale=640:-2', "$videos/$id.jpg"]);
        if ($ok) {
            rename($part, "$videos/$id.mp4");
            unlink($src);
            printf("transcoded %s in %.0fs\n", basename($src), microtime(true) - $start);
        } else {
            is_file($part) && unlink($part);
            rename($src, "$failed/" . basename($src));
            echo 'failed ', basename($src), "\n";
        }
    }
    sleep(2);
}

function run(array $cmd): bool
{
    // An array command runs without a shell, so file names need no escaping.
    $proc = proc_open($cmd, [0 => ['file', '/dev/null', 'r'], 1 => STDOUT, 2 => STDERR], $pipes);
    return is_resource($proc) && proc_close($proc) === 0;
}
