<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Middleware\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Authorization middleware is exercised with a fake principal; DB is never touched. */
final class RoleAccessMatrixUnitTest extends TestCase
{
    public static function matrix(): array
    {
        $rows=[];
        $roles=['student','prowadzacy','pracownikdziekanatu'];
        foreach ($roles as $actor) {
            foreach ($roles as $required) $rows[$actor.' => '.$required]=[$actor,$required,$actor===$required];
        }
        foreach ($roles as $actor) $rows[$actor.' => unknown']=[$actor,'administracja',false];
        return $rows;
    }

    #[DataProvider('matrix')]
    public function test_role_authorization(string $actual, string $required, bool $allowed): void
    {
        $user = new class($actual) {
            public function __construct(private string $role) {}
            public function isStudent(): bool { return $this->role==='student'; }
            public function isProwadzacy(): bool { return $this->role==='prowadzacy'; }
            public function isPracownikDziekanatu(): bool { return $this->role==='pracownikdziekanatu'; }
        };
        $request=Request::create('/test');
        $request->setUserResolver(static fn () => $user);
        $nextCount=0;
        $res=(new Role())->handle($request, static function () use (&$nextCount) {
            $nextCount++;
            return new Response('allowed',200);
        },$required);
        self::assertSame($allowed ? 200 : 302, $res->getStatusCode());
        self::assertSame($allowed ? 1 : 0, $nextCount);
    }
}
