<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Lang;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Models\Certification;
use App\Services\Uploader;

/** Certifications de l'entreprise affichées sur la vitrine. */
final class CertificationController extends AdminController
{
    private const FOLDER = 'certifications';

    public function index(Request $request, array $params): Response
    {
        return $this->adminView('admin/certifications/index', [
            'title' => 'Certifications',
            'active' => 'certifications',
            'certifications' => Certification::adminList(Lang::defaultLocale()),
        ]);
    }

    public function create(Request $request, array $params): Response
    {
        return $this->form(null, ['logo' => null, 'url' => '', 'year_obtained' => '', 'valid_until' => '', 'sort_order' => 0, 'is_active' => 1], [], [], 200);
    }

    public function edit(Request $request, array $params): Response
    {
        $cert = Certification::find((int) $params['id']) ?? $this->abort(404);
        return $this->form($cert, $cert, $cert['tr'], [], 200);
    }

    public function store(Request $request, array $params): Response
    {
        return $this->save($request, null);
    }

    public function update(Request $request, array $params): Response
    {
        $id = (int) $params['id'];
        Certification::find($id) ?? $this->abort(404);
        return $this->save($request, $id);
    }

    public function destroy(Request $request, array $params): Response
    {
        $id = (int) $params['id'];
        $cert = Certification::find($id) ?? $this->abort(404);
        Certification::delete($id);
        Uploader::delete($cert['logo'] ?? null, self::FOLDER);
        $this->success('Certification supprimée.');
        return $this->redirect('/admin/certifications');
    }

    private function save(Request $request, ?int $id): Response
    {
        $existing = $id !== null ? Certification::find($id) : null;
        $errors = [];
        [$translations, $trError] = Certification::cleanTranslations($request->arrayInput('tr'), ['title' => 200, 'issuer' => 200, 'description' => 500]);
        if ($trError !== null) {
            $errors[] = $trError;
        }

        $url = trim($request->input('url'));
        if ($url !== '' && (mb_strlen($url) > 255 || !filter_var($url, FILTER_VALIDATE_URL) || !str_starts_with(strtolower($url), 'https://'))) {
            $errors[] = 'Lien de vérification : URL complète en https:// attendue (255 caractères maximum).';
        }
        $year = trim($request->input('year_obtained'));
        if ($year !== '' && (!preg_match('/^(19|20)\d{2}$/', $year) || (int) $year > (int) date('Y'))) {
            $errors[] = 'Année d’obtention : format AAAA, pas dans le futur.';
        }
        $until = trim($request->input('valid_until'));
        if ($until !== '') {
            $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $until);
            if ($d === false || $d->format('Y-m-d') !== $until) {
                $errors[] = 'Date de fin de validité invalide.';
            }
        }

        $data = [
            'logo' => $existing['logo'] ?? null,
            'url' => $url !== '' ? $url : null,
            'year_obtained' => $year !== '' ? (int) $year : null,
            'valid_until' => $until !== '' ? $until : null,
            'sort_order' => max(-9999, min(9999, (int) $request->input('sort_order', '0'))),
            'is_active' => $this->checkbox($request, 'is_active') ? 1 : 0,
        ];

        // Logo : validé avant toute écriture en base, l'ancien fichier n'est supprimé qu'après succès.
        $newLogo = null;
        $upload = $request->file('logo');
        if ($upload !== null && (int) $upload['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($errors) {
                $errors[] = 'Corrigez les erreurs puis sélectionnez de nouveau le logo.';
            } else {
                try {
                    $newLogo = Uploader::saveImage($upload, self::FOLDER);
                } catch (\RuntimeException $e) {
                    $errors[] = $e->getMessage();
                }
            }
        }
        $oldLogo = $existing['logo'] ?? null;
        if ($newLogo !== null) {
            $data['logo'] = $newLogo;
        } elseif ($this->checkbox($request, 'remove_logo')) {
            $data['logo'] = null;
        }

        if ($errors) {
            Uploader::delete($newLogo, self::FOLDER);
            $data['logo'] = $oldLogo;
            return $this->form($existing, $data, $translations, $errors, 422);
        }
        try {
            Certification::save($id, $data, $translations);
        } catch (\Throwable $e) {
            Logger::error('Certification save failed', ['error' => get_class($e)]);
            Uploader::delete($newLogo, self::FOLDER);
            $data['logo'] = $oldLogo;
            return $this->form($existing, $data, $translations, ['Erreur technique : enregistrement impossible. Les migrations sont-elles à jour (php bin/migrate.php) ?'], 500);
        }
        if ($oldLogo !== null && $data['logo'] !== $oldLogo) {
            Uploader::delete($oldLogo, self::FOLDER);
        }
        $this->success('Certification enregistrée.');
        return $this->redirect('/admin/certifications');
    }

    private function form(?array $cert, array $values, array $tr, array $errors, int $status): Response
    {
        return $this->adminView('admin/certifications/form', [
            'title' => $cert ? 'Modifier la certification' : 'Nouvelle certification',
            'active' => 'certifications',
            'cert' => $cert,
            'values' => $values,
            'tr' => $tr,
            'errors' => $errors,
            'fields' => [
                ['title', 'Nom de la certification (ex. ISO/IEC 27001)', 'text', 1],
                ['issuer', 'Organisme de certification', 'text', 1],
                ['description', 'Courte description (facultatif, 500 caractères max.)', 'textarea', 3],
            ],
        ], $status);
    }
}
