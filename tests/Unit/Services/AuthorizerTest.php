<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\Authorizer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TestCase;

/**
 * The whole §3.9 authorship matrix, one assertion per (role, section, part)
 * pair — this is the single policy every livret write goes through.
 */
final class AuthorizerTest extends TestCase
{
    private const APPRENTICE_ID = 10;
    private const TUTOR_ID      = 20;
    private const TRAINER_ID    = 30;
    private const STRANGER_ID   = 99;

    /** @return array{apprentice_user_id: int, tutor_user_id: int, trainer_user_id: int, status: string} */
    private static function livret(string $status = 'in_progress'): array
    {
        return [
            'apprentice_user_id' => self::APPRENTICE_ID,
            'tutor_user_id'      => self::TUTOR_ID,
            'trainer_user_id'    => self::TRAINER_ID,
            'status'             => $status,
        ];
    }

    /** @return array{id: int, role: string} */
    private static function user(string $role, ?int $id = null): array
    {
        $id ??= match ($role) {
            'apprentice' => self::APPRENTICE_ID,
            'tutor'      => self::TUTOR_ID,
            'trainer'    => self::TRAINER_ID,
            default      => self::STRANGER_ID,
        };

        return ['id' => $id, 'role' => $role];
    }

    // ------------------------------------------------------------ canView

    public function testAdminCanViewAnyLivret(): void
    {
        self::assertTrue(Authorizer::canView(self::user('admin'), self::livret()));
    }

    public function testTheThreeLinkedUsersCanViewTheirLivret(): void
    {
        foreach (['apprentice', 'tutor', 'trainer'] as $role) {
            self::assertTrue(Authorizer::canView(self::user($role), self::livret()), $role);
        }
    }

    #[DataProvider('outsiderProvider')]
    public function testAnUnrelatedUserCannotViewTheLivret(string $role): void
    {
        self::assertFalse(Authorizer::canView(self::user($role, self::STRANGER_ID), self::livret()));
    }

    /** @return array<string, array{string}> */
    public static function outsiderProvider(): array
    {
        return [
            'other apprentice' => ['apprentice'],
            'other tutor'      => ['tutor'],
            'other trainer'    => ['trainer'],
        ];
    }

    public function testViewAccessComparesIdsNumericallyNotLoosely(): void
    {
        $livret = [
            'apprentice_user_id' => '10',
            'tutor_user_id'      => '20',
            'trainer_user_id'    => '30',
            'status'             => 'in_progress',
        ];

        self::assertTrue(Authorizer::canView(['id' => '10', 'role' => 'apprentice'], $livret));
        self::assertFalse(Authorizer::canView(['id' => '11', 'role' => 'apprentice'], $livret));
    }

    // ------------------------------------------------------------ canEdit

    #[DataProvider('ownershipProvider')]
    public function testSectionOwnership(string $section, string $part, string $role, bool $expected): void
    {
        self::assertSame(
            $expected,
            Authorizer::canEdit(self::user($role), self::livret(), $section, $part),
            "{$role} on {$section}/{$part}",
        );
    }

    /** @return array<string, array{string, string, string, bool}> */
    public static function ownershipProvider(): array
    {
        // section => part => the single role allowed to write it.
        $matrix = [
            's2'  => ['default' => 'tutor'],
            's3a' => ['default' => 'trainer'],
            's3b' => ['default' => 'trainer'],
            's3c' => ['apprentice' => 'apprentice', 'tutor' => 'tutor', 'trainer' => 'trainer'],
            's4'  => ['comment' => 'tutor'],
            's5'  => ['default' => 'trainer'],
            's6'  => ['trainer' => 'trainer', 'tutor' => 'tutor'],
            's7'  => ['default' => 'trainer'],
        ];

        $cases = [];
        foreach ($matrix as $section => $parts) {
            foreach ($parts as $part => $owner) {
                foreach (['apprentice', 'tutor', 'trainer'] as $role) {
                    $cases["{$section}/{$part} as {$role}"] = [$section, $part, $role, $role === $owner];
                }
            }
        }

        // S4 activities are co-authored by the apprentice and the tutor.
        $cases['s4/activities as apprentice'] = ['s4', 'activities', 'apprentice', true];
        $cases['s4/activities as tutor']      = ['s4', 'activities', 'tutor', true];
        $cases['s4/activities as trainer']    = ['s4', 'activities', 'trainer', false];

        return $cases;
    }

    public function testS0HasNoEditableOwner(): void
    {
        foreach (['apprentice', 'tutor', 'trainer'] as $role) {
            self::assertFalse(Authorizer::canEdit(self::user($role), self::livret(), 's0'), $role);
        }
    }

    public function testAdminCanEditEverySectionAndPart(): void
    {
        foreach (['s0', 's2', 's3a', 's3b', 's3c', 's4', 's5', 's6', 's7'] as $section) {
            foreach (['default', 'apprentice', 'tutor', 'trainer', 'activities', 'comment'] as $part) {
                self::assertTrue(
                    Authorizer::canEdit(self::user('admin'), self::livret(), $section, $part),
                    "admin on {$section}/{$part}",
                );
            }
        }
    }

    public function testAdminCanEditEvenACompletedOrArchivedLivret(): void
    {
        foreach (['completed', 'archived'] as $status) {
            self::assertTrue(Authorizer::canEdit(self::user('admin'), self::livret($status), 's2'));
        }
    }

    #[DataProvider('lockedStatusProvider')]
    public function testCompletedAndArchivedLivretsAreReadOnlyForEveryone(string $status): void
    {
        foreach ([['apprentice', 's3c', 'apprentice'], ['tutor', 's2', 'default'], ['trainer', 's7', 'default']] as [$role, $section, $part]) {
            self::assertFalse(
                Authorizer::canEdit(self::user($role), self::livret($status), $section, $part),
                "{$role} must not write a {$status} livret",
            );
        }
    }

    /** @return array<string, array{string}> */
    public static function lockedStatusProvider(): array
    {
        return ['completed' => ['completed'], 'archived' => ['archived']];
    }

    public function testDraftAndInProgressLivretsStayEditable(): void
    {
        foreach (['draft', 'in_progress'] as $status) {
            self::assertTrue(Authorizer::canEdit(self::user('tutor'), self::livret($status), 's2'), $status);
        }
    }

    public function testAnUnrelatedUserCannotEditEvenWithTheRightRole(): void
    {
        self::assertFalse(
            Authorizer::canEdit(self::user('tutor', self::STRANGER_ID), self::livret(), 's2'),
            'Holding the tutor role is not enough — the tutor must be assigned to this livret.',
        );
        self::assertFalse(Authorizer::canEdit(self::user('trainer', self::STRANGER_ID), self::livret(), 's7'));
        self::assertFalse(Authorizer::canEdit(self::user('apprentice', self::STRANGER_ID), self::livret(), 's3c', 'apprentice'));
    }

    #[DataProvider('unknownSectionProvider')]
    public function testUnknownSectionsAndPartsDenyByDefault(string $section, string $part): void
    {
        foreach (['apprentice', 'tutor', 'trainer'] as $role) {
            self::assertFalse(Authorizer::canEdit(self::user($role), self::livret(), $section, $part));
        }
    }

    /** @return array<string, array{string, string}> */
    public static function unknownSectionProvider(): array
    {
        return [
            'unknown section'    => ['s99', 'default'],
            'unknown part'       => ['s3c', 'admin'],
            'empty part'         => ['s2', ''],
            'wrong default part' => ['s6', 'default'],
            'injection attempt'  => ["s2'; DROP TABLE users; --", 'default'],
        ];
    }

    public function testPartDefaultsToTheDefaultKey(): void
    {
        self::assertTrue(Authorizer::canEdit(self::user('tutor'), self::livret(), 's2'));
        self::assertSame(
            Authorizer::canEdit(self::user('tutor'), self::livret(), 's2'),
            Authorizer::canEdit(self::user('tutor'), self::livret(), 's2', 'default'),
        );
    }
}
