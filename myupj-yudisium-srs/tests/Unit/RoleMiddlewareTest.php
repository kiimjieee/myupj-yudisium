<?php

namespace Tests\Unit;

use App\Http\Middleware\RoleMiddleware;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;
use Illuminate\Http\Request;

class RoleMiddlewareTest extends TestCase
{
    public function test_admin_role_cannot_use_kaprodi_decision_routes(): void
    {
        $user = new User();
        $user->forceFill(['id' => 10, 'role' => 'admin', 'is_active' => true]);
        $request = Request::create('/persetujuan-kaprodi', 'POST');
        $request->setUserResolver(fn () => $user);

        $this->expectException(HttpException::class);
        (new RoleMiddleware())->handle($request, fn () => response('OK'), 'kaprodi');
    }

    public function test_assigned_active_role_can_access_its_route(): void
    {
        $user = new User();
        $user->forceFill(['id' => 11, 'role' => 'kaprodi', 'is_active' => true]);
        $request = Request::create('/persetujuan-kaprodi', 'GET');
        $request->setUserResolver(fn () => $user);

        $response = (new RoleMiddleware())->handle($request, fn () => response('OK'), 'kaprodi');

        $this->assertSame('OK', $response->getContent());
    }

    public function test_inactive_user_is_denied_even_with_a_matching_role(): void
    {
        $user = new User();
        $user->forceFill(['id' => 12, 'role' => 'kaprodi', 'is_active' => false]);
        $request = Request::create('/persetujuan-kaprodi', 'GET');
        $request->setUserResolver(fn () => $user);

        $this->expectException(HttpException::class);
        (new RoleMiddleware())->handle($request, fn () => response('OK'), 'kaprodi');
    }
}
