<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Controller;

use DateTime;
use DateTimeZone;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use InvalidArgumentException;
use LiveLMS\CoreBundle\Entity\ConferenceActivity;
use LiveLMS\CoreBundle\Entity\ConferenceMeeting;
use LiveLMS\CoreBundle\Entity\Course;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Helpers\AccessUrlHelper;
use LiveLMS\CoreBundle\Helpers\AccessUrlScopeHelper;
use LiveLMS\CoreBundle\Helpers\CourseHelper;
use LiveLMS\CoreBundle\Helpers\StudentViewHelper;
use LiveLMS\CoreBundle\Security\AcademyProfile;
use LiveLMS\CoreBundle\Security\CourseAccessResolver;
use LiveLMS\CoreBundle\Service\Academy\AcademyPeople;
use LiveLMS\CoreBundle\Service\Academy\AcademyRooms;
use LiveLMS\CoreBundle\Service\Academy\AcademyVideos;
use LiveLMS\CoreBundle\Service\Conference\PlugNmeetAttendance;
use LiveLMS\CoreBundle\Service\Conference\PlugNmeetClient;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Throwable;

#[IsGranted('ROLE_USER')]
final class AcademyController extends BaseController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly AccessUrlHelper $urls,
        private readonly AccessUrlScopeHelper $scope,
        private readonly StudentViewHelper $studentView,
        private readonly CourseAccessResolver $access,
        private readonly CourseHelper $courses,
        private readonly AcademyPeople $people,
        private readonly AcademyVideos $videos,
        private readonly AcademyRooms $rooms,
        private readonly PlugNmeetClient $provider
    ) {}

    private function context(Request $request, bool $manage = false): array
    {
        $actor = $this->getUser();
        $portal = $this->urls->getCurrent();
        if (!$actor instanceof User || !$portal || 1 !== $portal->getActive() || !AcademyPeople::belongs($actor, $portal) || $this->studentView->isActive() || $this->isGranted('IS_IMPERSONATOR')) {
            throw $this->createAccessDeniedException();
        }
        $role = AcademyProfile::forUser($actor);
        $admin = !$role && $this->scope->canGrantGlobalAdminRole($actor);
        $manager = $admin || AcademyProfile::Operator === $role;
        $teacher = AcademyProfile::Instructor === $role;
        $intent = 'academy_'.$portal->getId();
        if ((!$admin && !$role) || ($manage && !$manager) || ($request->isMethod('POST') && !$this->isCsrfTokenValid($intent, $request->request->getString('_token')))) {
            throw $this->createAccessDeniedException();
        }

        return compact('actor', 'portal', 'role', 'admin', 'manager', 'teacher', 'intent');
    }

    private function query(array $ctx)
    {
        $q = $this->em->getRepository(Course::class)->createQueryBuilder('c')
            ->join('c.urls', 'link')->where('link.url = :portal')->setParameter('portal', $ctx['portal'])
            ->andWhere('c.deletedAt IS NULL')->orderBy('c.id', 'DESC')
        ;
        if (!$ctx['manager']) {
            $q->join('c.users', 'enrolment')->andWhere('enrolment.user = :actor')->setParameter('actor', $ctx['actor']);
        } elseif (!$ctx['admin']) {
            $q->join('c.resourceNode', 'rn')->andWhere('rn.creator = :actor')->setParameter('actor', $ctx['actor']);
        }

        return $q;
    }

    private function isRoom(Course $course): bool
    {
        return 1 === preg_match('/^ROOM[0-9A-F]{16}$/D', $course->getCode());
    }

    private function allowed(array $ctx, Course $course): bool
    {
        $user = $ctx['actor'];

        return $course->isActive()
            && ($ctx['manager'] || ($this->access->resolveCourseRoles($user, $course) && ($ctx['teacher'] ? $course->hasUserAsTeacher($user) : $course->hasUserAsStudent($user))));
    }

    private function courseFor(array $ctx, int $id): Course
    {
        $course = $this->query($ctx)->andWhere('c.id = :id')->setParameter('id', $id)->getQuery()->getOneOrNullResult();
        if (!$course || !$this->allowed($ctx, $course)) {
            throw $this->createNotFoundException();
        }

        return $course;
    }

    private function page(array $data, int $status = 200): Response
    {
        return $this->render('@LiveLMSCore/Academy/index.html.twig', $data, new Response('', $status, ['Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer']));
    }

    #[Route('/admin/user-add', name: 'academy_users', methods: ['GET'], priority: 100)]
    #[Route('/admin/course-add', name: 'academy_new_course', methods: ['GET'], priority: 100)]
    #[Route('/admin/course-list', name: 'academy_courses', methods: ['GET'], priority: 100)]
    #[Route('/admin/session-add', name: 'academy_new_room', methods: ['GET'], priority: 100)]
    #[Route('/admin/session-list', name: 'academy_rooms', methods: ['GET'], priority: 100)]
    #[Route('/academy', name: 'academy_home', methods: ['GET'])]
    public function home(Request $request): Response
    {
        $ctx = $this->context($request);
        $tab = match ($request->attributes->get('_route')) {
            'academy_users' => 'user','academy_courses' => 'courses','academy_new_course' => 'create','academy_new_room' => 'conference','academy_rooms' => 'rooms',
            default => $request->query->getString('tab', 'dashboard'),
        };
        if (!\in_array($tab, ['courses', 'rooms', 'dashboard', 'create', 'conference', 'user'], true) || (!$ctx['manager'] && \in_array($tab, ['create', 'conference', 'user'], true))) {
            throw $this->createAccessDeniedException();
        }
        $items = ['tab' => $tab, 'courses' => [], 'rooms' => []];
        if (\in_array($tab, ['user', 'create', 'conference'], true)) {
            return $this->page($ctx + $items);
        }
        foreach ($this->query($ctx)->getQuery()->getResult() as $course) {
            if ($this->allowed($ctx, $course)) {
                $items[$this->isRoom($course) ? 'rooms' : 'courses'][] = $course;
            }
        }

        return $this->page($ctx + $items);
    }

    #[Route('/academy/course/{id}', name: 'academy_course', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Request $request, int $id): Response
    {
        $ctx = $this->context($request);
        $course = $this->courseFor($ctx, $id);
        $meetings = $this->em->getRepository(ConferenceMeeting::class)->findBy(['course' => $course, 'accessUrl' => $ctx['portal'], 'serviceProvider' => ['plugnmeet', 'bbb'], 'group' => null, 'session' => null, 'visibility' => 1], ['startAt' => 'ASC']);

        $reports = $links = $configured = [];
        foreach ($meetings as $m) {
            $engine = $m->getServiceProvider();
            $configured[$engine] ??= $this->rooms->ready($engine);
            if ($ctx['manager'] && $this->isRoom($course) && $m->isOpen() && !$m->getClosedAt() && $m->getEndAt()?->getTimestamp() > time()) {
                $links[$m->getId()] = $this->generateUrl('academy_guest', ['id' => $m->getId(), 'token' => $this->rooms->invitation($m)], UrlGeneratorInterface::ABSOLUTE_URL);
            }
            if ($ctx['teacher'] || $ctx['manager']) {
                $criteria = ['meeting' => $m];
                if ('plugnmeet' === $engine) {
                    $criteria['type'] = 'plugnmeet';
                }
                $reports[$m->getId()] = (new PlugNmeetAttendance())->summarize($this->em->getRepository(ConferenceActivity::class)->findBy($criteria));
            }
        }

        return $this->page($ctx + compact('course', 'meetings', 'reports', 'links', 'configured') + ['room' => $this->isRoom($course), 'videos' => $this->videos->list($course)]);
    }

    #[Route('/academy/course/{id}/video/{video}', name: 'academy_video', requirements: ['id' => '\d+', 'video' => '[a-f0-9]{32}'], methods: ['GET'])]
    public function video(Request $request, int $id, string $video): Response
    {
        return $this->videos->stream($this->courseFor($this->context($request), $id), $video);
    }

    #[Route('/academy/accounts', name: 'academy_account', methods: ['POST'])]
    public function account(Request $request): Response
    {
        $ctx = $this->context($request, true);
        $form = $request->request;
        $role = AcademyProfile::tryFrom($form->getString('role'));
        if ((!$role && (!$ctx['admin'] || 'ROLE_GLOBAL_ADMIN' !== $form->getString('role'))) || (!$ctx['admin'] && AcademyProfile::Operator === $role)) {
            throw $this->createAccessDeniedException();
        }

        try {
            $data = array_map(static fn ($k) => trim($form->getString($k)), ['login', 'first', 'last', 'email', 'phone']);
            $this->people->make($data, $role, $ctx['actor'], $ctx['portal'], $form->getString('password'));

            return $this->page($ctx + ['academyMessage' => 'حساب ساخته شد. نام کاربری برای ثبت در دوره', 'username' => $data[0]]);
        } catch (UniqueConstraintViolationException) {
            return $this->page($ctx + ['error' => 'نام کاربری یا ایمیل قابل استفاده نیست.'], 422);
        } catch (InvalidArgumentException $e) {
            return $this->page($ctx + ['error' => $e->getMessage()], 422);
        }
    }

    #[Route('/academy/create', name: 'academy_create', methods: ['POST'])]
    #[Route('/academy/course/{id}/add', name: 'academy_add', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function save(Request $request, ?int $id = null): Response
    {
        $ctx = $this->context($request, true);
        $form = $request->request;
        $portal = $ctx['portal'];
        $actor = $ctx['actor'];
        $paths = $credentials = [];
        $db = $this->em->getConnection();
        $db->beginTransaction();

        try {
            $course = null !== $id ? $this->courseFor($ctx, $id) : null;
            if ($course) {
                $db->fetchOne('SELECT pg_advisory_xact_lock(55052, ?)', [$id]);
            }
            $room = $course ? $this->isRoom($course) : $form->getBoolean('standalone');
            $title = trim($form->getString('title'));
            $topic = $room && !$course ? $title : trim($form->getString('topic'));
            $login = trim($form->getString('instructor'));
            $teacher = $login ? $this->people->existing($login, AcademyProfile::Instructor, $portal) : null;
            $rows = $this->people->rows($request);
            $files = array_values(array_filter($request->files->all('videos')));
            if (($room && ($files || ($course && ($topic || $teacher)))) || (!$course && ('' === $title || mb_strlen($title) > 150)) || ($course && !$rows && !$teacher && !$files && !$topic)) {
                throw new InvalidArgumentException('عنوان و اطلاعات قابل افزودن را بررسی کنید.');
            }
            $engine = $form->getString('engine', 'plugnmeet');
            if (!\in_array($engine, ['plugnmeet', 'bbb'], true)) {
                throw new InvalidArgumentException('موتور جلسه نامعتبر است.');
            }
            $date = $form->getString('start');
            if ('' !== $topic || '' !== $date || ($room && !$course)) {
                $minutes = $form->getInt('minutes');
                $start = DateTime::createFromFormat('!Y-m-d\TH:i', $date, new DateTimeZone('Asia/Tehran'));
                if (!$start || $start->format('Y-m-d\TH:i') !== $date || $start->getTimestamp() < time() - 60 || $minutes < 1 || $minutes > 1440 || '' === $topic || mb_strlen($topic) > 150 || (!$room && !$teacher && (!$course || $course->getTeachersSubscriptions()->isEmpty()))) {
                    throw new InvalidArgumentException('برای جلسه، استاد، عنوان، زمان فعلی یا آینده و مدت ۱ تا ۱۴۴۰ دقیقه لازم است.');
                }
            }
            $members = [];
            foreach ($rows as $i => $row) {
                try {
                    if (1 === \count($row)) {
                        $members[] = $this->people->existing($row[0], AcademyProfile::Learner, $portal);
                    } else {
                        $password = bin2hex(random_bytes(10)).'Aa1!';
                        $members[] = $this->people->make($row, AcademyProfile::Learner, $actor, $portal, $password);
                        $credentials[$row[0]] = $password;
                    }
                } catch (InvalidArgumentException $e) {
                    throw new InvalidArgumentException('عضو شماره '.($i + 1).' ـ '.$e->getMessage());
                }
            }
            $this->videos->validate($files, trim($form->getString('label')));
            if (!$course) {
                $course = $this->courses->createCourse(['title' => $title, 'course_language' => 'fa_IR', 'wanted_code' => ($room ? 'ROOM' : 'EDU').strtoupper(bin2hex(random_bytes(8))), 'visibility' => Course::REGISTERED, 'subscribe' => false, 'unsubscribe' => false, 'add_user_as_teacher' => false, 'exemplary_content' => false]);
                if (!$course) {
                    throw new InvalidArgumentException('ساخت دوره انجام نشد. محدودیت ساخت دوره را بررسی کنید.');
                }
            }
            if ($teacher && !$course->hasUserAsTeacher($teacher)) {
                $course->addUserAsTeacher($teacher);
            }
            foreach ($members as $user) {
                if (!$course->hasUserAsStudent($user)) {
                    $course->addUserAsStudent($user);
                }
            }
            if (isset($start)) {
                $time = $start->getTimestamp();
                $meeting = (new ConferenceMeeting())->setCourse($course)->setAccessUrl($portal)->setUser($actor)
                    ->setServiceProvider($engine)->setTitle($topic)->setVisibility(1)->setStatus(1)
                    ->setRemoteId('lms-scheduled-'.bin2hex(random_bytes(16)))
                    ->setStartAt((new DateTime())->setTimestamp($time))->setEndAt((new DateTime())->setTimestamp($time + 60 * $minutes))
                ;
                $this->em->persist($meeting);
            }
            $this->em->flush();
            $this->courseFor($ctx, $course->getId());
            $paths = $this->videos->append($course, $files, trim($form->getString('label')));
            $db->commit();
        } catch (Throwable $e) {
            if ($db->isTransactionActive()) {
                $db->rollBack();
            }
            (new Filesystem())->remove($paths);
            if ($e instanceof UniqueConstraintViolationException) {
                return $this->page($ctx + ['error' => 'حساب یا عضویت تکراری است.'], 422);
            }
            if ($e instanceof InvalidArgumentException) {
                return $this->page($ctx + ['error' => $e->getMessage()], 422);
            }

            throw $e;
        }
        if ($credentials) {
            return $this->page($ctx + compact('credentials') + ['academyMessage' => 'ثبت شد. رمزهای اولیه فقط همین بار نمایش داده می‌شوند.', 'target' => $course->getId()]);
        }

        return $this->redirectToRoute('academy_course', ['id' => $course->getId()], 303);
    }

    #[Route('/academy/join/{id}', name: 'academy_join', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function enter(Request $request, int $id): Response
    {
        $ctx = $this->context($request);
        $lock = $this->provider->roomLock($id);
        $m = $this->em->find(ConferenceMeeting::class, $id);
        if (!$m || !$m->getCourse() || !$m->isVisible() || !$this->rooms->live($m) || $m->getGroup() || $m->getSession() || $m->getAccessUrl()?->getId() !== $ctx['portal']->getId() || !\in_array($m->getServiceProvider(), ['plugnmeet', 'bbb'], true) || !str_starts_with((string) $m->getRemoteId(), 'lms-scheduled-')) {
            throw $this->createNotFoundException();
        }
        $this->courseFor($ctx, $m->getCourse()->getId());

        try {
            $url = $this->rooms->enter($m, $ctx['actor']->getId(), $ctx['actor']->getFullName(), $ctx['teacher'] || $ctx['manager']);
        } catch (Exception) {
            return $this->page($ctx + ['error' => 'اتصال به موتور کلاس برقرار نشد.'], 503);
        }
        if (!$url) {
            return $this->page($ctx + ['error' => 'کلاس هنوز شروع نشده است. پس از ورود میزبان دوباره تلاش کنید.'], 409);
        }

        return new RedirectResponse($url, 303, ['Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'private, no-store']);
    }

    #[Route('/academy/end/{id}', name: 'academy_end', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function end(Request $request, int $id): Response
    {
        $ctx = $this->context($request);
        if (!$ctx['teacher'] && !$ctx['manager']) {
            throw $this->createAccessDeniedException();
        }
        $lock = $this->provider->roomLock($id);
        $meeting = $this->em->find(ConferenceMeeting::class, $id);
        if (!$meeting || !$meeting->getCourse() || $meeting->getSession() || $meeting->getGroup() || !$meeting->isVisible() || !$meeting->isOpen() || $meeting->getClosedAt()
            || !\in_array($meeting->getServiceProvider(), ['plugnmeet', 'bbb'], true) || !str_starts_with((string) $meeting->getRemoteId(), 'lms-scheduled-')
            || $meeting->getAccessUrl()?->getId() !== $ctx['portal']->getId() || !$meeting->getStartAt() || !$meeting->getEndAt() || $meeting->getStartAt()->getTimestamp() > time() || $meeting->getEndAt()->getTimestamp() <= time()) {
            throw $this->createNotFoundException();
        }
        $course = $this->courseFor($ctx, $meeting->getCourse()->getId());

        try {
            $ended = $this->rooms->end($meeting);
        } catch (Exception) {
            $ended = false;
        }
        if (!$ended) {
            return $this->page($ctx + ['error' => 'پایان کلاس از سوی سرویس تأیید نشد. دوباره تلاش کنید.'], 503);
        }
        $meeting->setClosedAt(new DateTime())->setStatus(0);
        $this->em->flush();

        return $this->redirectToRoute('academy_course', ['id' => $course->getId()], 303);
    }
}
