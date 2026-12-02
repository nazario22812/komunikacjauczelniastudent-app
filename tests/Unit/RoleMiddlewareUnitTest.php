<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Middleware\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class RoleMiddlewareUnitTest extends TestCase
{
    public static function allowedRoles(): array
    {
        return [
            'student allowed' => ['student', true, false, false],
            'teacher allowed' => ['prowadzacy', false, true, false],
            'dean allowed' => ['pracownikdziekanatu', false, false, true],
            'student denied to teacher' => ['prowadzacy', true, false, false],
            'student denied to dean' => ['pracownikdziekanatu', true, false, false],
            'teacher denied to student' => ['student', false, true, false],
            'unknown role denied' => ['niewiadoma', true, true, true],
        ];
    }

    #[DataProvider('allowedRoles')]
    public function test_access_depends_on_actual_user_role(string $required, bool $isStudent, bool $isTeacher, bool $isDean): void
    {
        $actor = new class($isStudent, $isTeacher, $isDean) {
            public function __construct(private bool $student, private bool $teacher, private bool $dean) {}
            public function isStudent(): bool
            {
                return $this->student;
            }
            public function isProwadzacy(): bool
            {
                return $this->teacher;
            }
            public function isPracownikDziekanatu(): bool
            {
                return $this->dean;
            }
        };
        $request = Request::create('/restricted');
        $request->setUserResolver(static fn() => $actor);
        $result = (new Role())->handle($request, static fn() => new Response('OK', 200), $required);
        $allowed = match ($required) {
            'student' => $isStudent,
            'prowadzacy' => $isTeacher,
            'pracownikdziekanatu' => $isDean,
            default => false,
        };
        if ($allowed) {
            $this->assertSame(200, $result->getStatusCode());
            $this->assertSame('OK', $result->getContent());
        } else {
            $this->assertSame(302, $result->getStatusCode());
            $this->assertSame(
                '/',
                parse_url(
                    $result->headers->get('Location'),
                    PHP_URL_PATH
                ) ?: '/'
            );
        }
    }
}
