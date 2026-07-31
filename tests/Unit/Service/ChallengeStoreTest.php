<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Tests\Unit\Service;

use OCA\MfaProvider\Service\ChallengeStore;
use OCA\MfaProvider\Tests\Fakes\InMemoryCache;
use OCP\ICacheFactory;
use OCP\IUser;
use PHPUnit\Framework\TestCase;

final class ChallengeStoreTest extends TestCase {

    private ChallengeStore $store;
    private IUser $user;

    protected function setUp(): void {
        $cacheFactory = $this->createMock(ICacheFactory::class);
        $cacheFactory->method('createDistributed')->willReturn(new InMemoryCache());
        $this->store = new ChallengeStore($cacheFactory);

        $this->user = $this->createMock(IUser::class);
        $this->user->method('getUID')->willReturn('alice');
    }

    public function testValidatesCorrectChallenge(): void {
        $this->store->storeChallenge($this->user, '123456', 60);
        $this->assertTrue($this->store->validateChallenge($this->user, '123456'));
    }

    public function testChallengeIsSingleUse(): void {
        $this->store->storeChallenge($this->user, '123456', 60);
        $this->assertTrue($this->store->validateChallenge($this->user, '123456'));
        $this->assertFalse($this->store->validateChallenge($this->user, '123456'));
    }

    public function testRejectsWrongChallenge(): void {
        $this->store->storeChallenge($this->user, '123456', 60);
        $this->assertFalse($this->store->validateChallenge($this->user, '654321'));
    }

    public function testWrongAttemptDoesNotInvalidateChallenge(): void {
        $this->store->storeChallenge($this->user, '123456', 60);
        $this->assertFalse($this->store->validateChallenge($this->user, '000000'));
        $this->assertTrue($this->store->validateChallenge($this->user, '123456'));
    }

    public function testRejectsWhenNothingStored(): void {
        $this->assertFalse($this->store->validateChallenge($this->user, '123456'));
    }

    public function testRejectsEmptyInput(): void {
        $this->store->storeChallenge($this->user, '123456', 60);
        $this->assertFalse($this->store->validateChallenge($this->user, ''));
        $this->assertFalse($this->store->validateChallenge($this->user, '   '));
    }

    public function testRejectsEmptyStoredChallenge(): void {
        $this->store->storeChallenge($this->user, '', 60);
        $this->assertFalse($this->store->validateChallenge($this->user, ''));
    }

    public function testTrimsSubmittedChallenge(): void {
        $this->store->storeChallenge($this->user, '123456', 60);
        $this->assertTrue($this->store->validateChallenge($this->user, ' 123456 '));
    }

    public function testHasChallenge(): void {
        $this->assertFalse($this->store->hasChallenge($this->user));
        $this->store->storeChallenge($this->user, '123456', 60);
        $this->assertTrue($this->store->hasChallenge($this->user));
    }

    public function testClearChallenge(): void {
        $this->store->storeChallenge($this->user, '123456', 60);
        $this->store->clearChallenge($this->user);
        $this->assertFalse($this->store->hasChallenge($this->user));
    }

    public function testSendCooldown(): void {
        $this->assertFalse($this->store->isSendCooldownActive($this->user));
        $this->store->startSendCooldown($this->user, 30);
        $this->assertTrue($this->store->isSendCooldownActive($this->user));
    }

    public function testChallengesAreScopedPerUser(): void {
        $bob = $this->createMock(IUser::class);
        $bob->method('getUID')->willReturn('bob');

        $this->store->storeChallenge($this->user, '123456', 60);
        $this->assertFalse($this->store->validateChallenge($bob, '123456'));
    }
}
