<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\Academy;

use InvalidArgumentException;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Helpers\CourseHelper;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

use const JSON_THROW_ON_ERROR;
use const PATHINFO_FILENAME;

final readonly class AcademyVideos
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/var/upload/academy_%kernel.environment%')]
        private string $root,
        private CourseHelper $courses
    ) {}
    private function folder(Course $course): string
    {
        return $this->root.'/'.$course->getId().'-'.hash('sha256', $course->getCode());
    }
    public function validate(array $files, string $title): void
    {
        if (\count($files) > 10 || mb_strlen($title) > 150) {
            throw new InvalidArgumentException('حداکثر ۱۰ فیلم و عنوان تا ۱۵۰ نویسه مجاز است.');
        }
        foreach ($files as $file) {
            if (!$file instanceof UploadedFile || !$file->isValid() || !\in_array($file->getMimeType(), ['video/mp4', 'video/webm'], true)) {
                throw new InvalidArgumentException('فقط فیلم MP4 یا WebM در محدوده مجاز سرور قابل بارگذاری است.');
            }
        }
    }

    public function append(Course $course, array $files, string $title): array
    {
        $folder = $this->folder($course);
        $size = 0;
        foreach (glob($folder.'/*.video') as $path) {
            $size += filesize($path);
        }
        foreach ($files as $file) {
            $size += $file->getSize();
        }
        if (!$files) {
            return [];
        }

        try {
            $this->courses->assertCanStoreDocumentBytes($course, $size);
        } catch (RuntimeException $error) {
            if ('Course documents quota exceeded.' !== $error->getMessage()) {
                throw $error;
            }

            throw new InvalidArgumentException('حجم فیلم‌ها از سهمیهٔ دوره بیشتر است.');
        }
        $paths = [];
        $fs = new Filesystem();
        $fs->mkdir($folder, 0700);

        try {
            foreach ($files as $i => $file) {
                $id = bin2hex(random_bytes(16));
                $label = $title ?: mb_substr(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 0, 150);
                $type = $file->getMimeType();
                $paths[] = $folder.'/'.$id.'.video';
                $file->move($folder, $id.'.video');
                $paths[] = $folder.'/'.$id.'.json';
                $fs->dumpFile($folder.'/'.$id.'.json', json_encode(['name' => $label.($title && \count($files) > 1 ? ' '.($i + 1) : ''), 'type' => $type, 'time' => time(), 'id' => $id], JSON_THROW_ON_ERROR));
            }
        } catch (Throwable $e) {
            $fs->remove($paths);

            throw $e;
        }

        return $paths;
    }
    public function list(Course $course): array
    {
        $items = [];
        foreach (glob($this->folder($course).'/*.json') as $path) {
            $items[] = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        }
        usort($items, static fn ($a, $b) => $a['time'] <=> $b['time']);

        return $items;
    }
    public function stream(Course $course, string $id): BinaryFileResponse
    {
        $file = $this->folder($course).'/'.$id;
        if (!preg_match('/^[a-f0-9]{32}$/D', $id) || !is_file($file.'.video') || !is_file($file.'.json')) {
            throw new NotFoundHttpException();
        }
        $meta = json_decode(file_get_contents($file.'.json'), true, 512, JSON_THROW_ON_ERROR);

        return new BinaryFileResponse($file.'.video', 200, ['Content-Type' => $meta['type'], 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'], false);
    }
}
