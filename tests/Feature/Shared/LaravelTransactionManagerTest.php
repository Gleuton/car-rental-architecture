<?php

declare(strict_types=1);

use App\Core\Shared\Application\Transaction\TransactionManagerInterface;
use App\Core\Shared\Infra\Transaction\LaravelTransactionManager;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('resolves the transaction manager port to the Laravel implementation', function () {
    expect(app(TransactionManagerInterface::class))->toBeInstanceOf(LaravelTransactionManager::class);
});

it('returns what the work returns', function () {
    $result = app(TransactionManagerInterface::class)->run(static fn (): string => 'done');

    expect($result)->toBe('done');
});

it('keeps the writes of a work that succeeds', function () {
    app(TransactionManagerInterface::class)->run(static fn (): User => User::factory()->create(['email' => 'kept@example.com']));

    $this->assertDatabaseHas('users', ['email' => 'kept@example.com']);
});

it('discards the writes of a work that fails and rethrows the failure', function () {
    $failingWork = static function (): never {
        User::factory()->create(['email' => 'discarded@example.com']);

        throw new RuntimeException('work failed');
    };

    expect(fn () => app(TransactionManagerInterface::class)->run($failingWork))
        ->toThrow(RuntimeException::class, 'work failed');

    $this->assertDatabaseMissing('users', ['email' => 'discarded@example.com']);
});
