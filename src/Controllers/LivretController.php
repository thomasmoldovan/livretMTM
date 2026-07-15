<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\LivretRepository;
use App\Services\Authorizer;

/**
 * Livret overview + section navigation for the three linked roles (apprentice
 * self-view, assigned tutor/trainer) and admin (sees any). Section *content*
 * lands in Phase 4 — for now each section is a placeholder confirming access
 * and authorship, per REQUIREMENTS §3.9.
 */
final class LivretController extends Controller
{
    public const SECTION_KEYS = ['s0', 's2', 's3a', 's3b', 's3c', 's4', 's5', 's6', 's7'];

    public function show(Request $request, string $id): Response
    {
        return $this->view('livret/show', [
            'title'    => __('livret.overview_title'),
            'livret'   => $this->loadLivret($id),
            'sections' => self::SECTION_KEYS,
        ]);
    }

    public function section(Request $request, string $id, string $key): Response
    {
        if (!in_array($key, self::SECTION_KEYS, true)) {
            throw HttpException::notFound();
        }

        return $this->view('livret/section', [
            'title'  => __('sections.' . $key . '.title'),
            'livret' => $this->loadLivret($id),
            'key'    => $key,
        ]);
    }

    /** @return array<string, mixed> */
    private function loadLivret(string $id): array
    {
        $livret = LivretRepository::find((int) $id);
        if ($livret === null) {
            throw HttpException::notFound();
        }

        $user = Auth::user();
        if ($user === null || !Authorizer::canView($user, $livret)) {
            throw HttpException::forbidden();
        }

        return $livret;
    }
}
