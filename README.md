# Video uploads with FFmpeg in DDEV

A small DDEV `php` project that accepts video uploads, keeps each original outside the docroot, and transcodes it to an H.264 MP4 and a poster image in a background worker, so the upload request never waits for FFmpeg.

It is the working version of the DDEV blog post [Video Uploads in DDEV: FFmpeg, Upload Limits, and a Transcode Worker](https://ddev.com/blog/video-uploads-ffmpeg-ddev/), which explains each setting.

## Requirements

- [DDEV](https://docs.ddev.com/en/stable/) v1.25 or later. Tested on v1.25.6 with Colima on an Apple Silicon Mac.
- About 2.5 GB of disk for the web image with FFmpeg added.

## Use it

```bash
git clone https://github.com/markksantos/ddev-ffmpeg-video-uploads.git
cd ddev-ffmpeg-video-uploads
ddev start
ddev launch
```

The first `ddev start` builds a web image with FFmpeg in it, which takes a few minutes. Later starts reuse it.

Choose a video on the page and upload it. In another terminal, follow the worker:

```bash
ddev logs -f
```

When the log prints `transcoded <id>.mov in 26s`, refresh the page and the MP4 plays with its poster. A file FFmpeg can't read is logged as `failed <id>.mov` and moved to `private/failed`.

To upload from the command line instead:

```bash
curl -sk -F video=@clip.mov https://ddev-ffmpeg-video-uploads.ddev.site/upload.php
```

## What's in it

| File | What it does |
| --- | --- |
| `.ddev/config.yaml` | `webimage_extra_packages: [ffmpeg]` adds FFmpeg to the web image. `upload_dirs` bind-mounts `public/videos` and `private` so large files stay out of Mutagen sync. |
| `.ddev/php/video-uploads.ini` | Raises `upload_max_filesize` and `post_max_size` from DDEV's 100M to 2G. |
| `.ddev/config.worker.yaml` | Runs the worker under supervisord with `web_extra_daemons`, so it starts with the project and restarts if it exits. |
| `public/index.php` | The upload form and the list of transcoded videos. |
| `public/upload.php` | Accepts `.mov`, `.mp4`, `.m4v`, `.webm` and `.mkv`, and saves the original to `private/incoming`. |
| `bin/transcode-worker.php` | Polls `private/incoming`, writes `public/videos/<id>.mp4` (H.264, AAC, `+faststart`) and `<id>.jpg`, and moves anything FFmpeg can't read to `private/failed`. |

## Check the result

```bash
# The worker is running
ddev exec supervisorctl status

# The MP4 is 8-bit H.264 with its index (moov) ahead of the media data
ddev exec "ffprobe -v error -select_streams v:0 -show_entries stream=codec_name,profile,pix_fmt -of csv=p=0 public/videos/<id>.mp4"
ddev exec "ffprobe -v trace -i public/videos/<id>.mp4 2>&1 | grep -o \"type:'\(moov\|mdat\)'\" | head -2"

# nginx answers byte-range requests, which Safari on iOS needs for video
curl -sk -o /dev/null -D - -r 0-1023 https://ddev-ffmpeg-video-uploads.ddev.site/videos/<id>.mp4
```

After editing the worker, restart it with `ddev exec supervisorctl restart webextradaemons:transcode-worker`.

## Limits

This is a local proof of concept, not a production upload service. There is no authentication, no per-user size limit and no duration check before FFmpeg spends CPU on a file, and one worker encodes one file at a time. The container can't use a Mac's hardware encoder, so encodes run on the CPUs Docker has.

## Feedback

Issues are open. If something behaves differently on your setup, such as another DDEV version, Docker provider or operating system, or inside Drupal, WordPress or Laravel, please open an issue and say what you ran and what you saw.

## License

[MIT](LICENSE)
