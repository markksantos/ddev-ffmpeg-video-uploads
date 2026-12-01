<?php
// Upload form, plus every video the worker has finished, newest first.
$root = dirname(__DIR__);
$videos = glob(__DIR__ . '/videos/*.mp4') ?: [];
usort($videos, fn ($a, $b) => filemtime($b) <=> filemtime($a));
$queued = count(glob("$root/private/incoming/*") ?: []);
$failed = count(glob("$root/private/failed/*") ?: []);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Video uploads in DDEV</title>
<style>
  body { font-family: system-ui, sans-serif; max-width: 48rem; margin: 2rem auto; padding: 0 1rem; line-height: 1.5; }
  code { background: #f2f2f2; padding: 0 .25rem; }
  progress { width: 100%; }
  video { display: block; width: 100%; max-width: 640px; margin: .25rem 0 1.5rem; background: #000; }
</style>
</head>
<body>
<h1>Video uploads in DDEV</h1>
<p>Upload a .mov, .mp4, .m4v, .webm or .mkv file. <code>upload.php</code> saves it to <code>private/incoming</code>, and the transcode worker turns it into an H.264 MP4 and a poster image in <code>public/videos</code>.</p>

<form id="upload">
  <input type="file" name="video" accept=".mov,.mp4,.m4v,.webm,.mkv" required>
  <button type="submit">Upload</button>
</form>
<progress id="progress" value="0" max="100" hidden></progress>
<pre id="result"></pre>

<p>Waiting for the worker: <?= $queued ?>. Failed: <?= $failed ?>. <a href="">Refresh</a></p>

<h2>Transcoded</h2>
<?php if (!$videos): ?>
<p>Nothing yet. Follow the worker with <code>ddev logs -f</code>, then refresh this page.</p>
<?php endif; ?>
<?php foreach ($videos as $path): ?>
<?php $id = rawurlencode(basename($path, '.mp4')); ?>
<p><?= $id ?>.mp4, <?= number_format(filesize($path) / 1048576, 1) ?> MB</p>
<video controls playsinline preload="none" poster="videos/<?= $id ?>.jpg" src="videos/<?= $id ?>.mp4"></video>
<?php endforeach; ?>

<script>
// XMLHttpRequest rather than fetch(), because it reports upload progress.
document.getElementById('upload').addEventListener('submit', (event) => {
  event.preventDefault();
  const progress = document.getElementById('progress');
  const result = document.getElementById('result');
  const xhr = new XMLHttpRequest();
  xhr.open('POST', 'upload.php');
  xhr.upload.onprogress = (e) => {
    if (e.lengthComputable) progress.value = (e.loaded / e.total) * 100;
  };
  xhr.onload = () => { result.textContent = `${xhr.status} ${xhr.responseText}`; };
  xhr.onerror = () => { result.textContent = 'The upload failed before the server answered.'; };
  progress.value = 0;
  progress.hidden = false;
  xhr.send(new FormData(event.target));
});
</script>
</body>
</html>
