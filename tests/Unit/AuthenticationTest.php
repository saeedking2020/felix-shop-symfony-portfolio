<?php

namespace App\Tests\Unit;

use App\Controller\LoginController;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\CustomAuthenticator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;

final class AuthenticationTest extends TestCase
{
    public function testLoginPassportAndRedirects(): void
    {
        $user = (new User())->setEmail('sam@example.org');
        $repository = $this->createMock(UserRepository::class);
        $repository->expects(self::once())->method('findOneBy')->with(['email' => $user->getEmail()])->willReturn($user);
        $router = $this->createStub(RouterInterface::class);
        $router->method('generate')->willReturnCallback(fn (string $name) => '/'.$name);
        $auth = new CustomAuthenticator($repository, $router);
        $request = Request::create('/login', 'POST', ['_username' => $user->getEmail(), '_password' => 'example']);
        $request->setSession(new Session(new MockArraySessionStorage()));
        self::assertFalse($auth->supports(Request::create('/login')));
        self::assertTrue($auth->supports($request));
        $passport = $auth->authenticate($request);
        self::assertSame($user, $passport->getUser());
        self::assertSame('example', $passport->getBadge(PasswordCredentials::class)->getPassword());
        foreach (['ROLE_ADMIN' => '/app_admin', 'ROLE_USER' => '/app_customer', 'OTHER' => '/app_home'] as $role => $target) {
            $token = $this->createStub(TokenInterface::class);
            $token->method('getRoleNames')->willReturn([$role]);
            self::assertSame($target, $auth->onAuthenticationSuccess($request, $token, 'main')->getTargetUrl());
        }
        $error = new BadCredentialsException();
        self::assertSame('/app_login', $auth->onAuthenticationFailure($request, $error)->getTargetUrl());
        self::assertSame($error->getMessageKey(), $request->getSession()->get('error'));
        self::assertSame('/app_login', $auth->start($request)->getTargetUrl());
    }

    public function testLogoutActionRequiresFirewallInterception(): void
    {
        $this->expectException(\LogicException::class);
        (new LoginController())->logout();
    }
}
