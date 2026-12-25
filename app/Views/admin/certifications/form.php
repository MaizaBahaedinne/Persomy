<?php
/**
 * @var array|null $cert
 * @var array      $values
 * @var array      $tr
 * @var array      $errors
 * @var array      $fields
 */
$action = $cert ? '/admin/certifications/' . (int) $cert['id'] : '/admin/certifications';
$logo = $values['logo'] ?? null;
?>
<?php require BASE_PATH . '/app/Views/admin/partials/errors.php'; ?>
<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" class="stack">
    <?= csrf_field() ?>
    <fieldset class="box">
        <legend>Paramètres</legend>
        <div class="field">
            <label for="year_obtained">Année d’obtention (facultatif)</label>
            <input id="year_obtained" name="year_obtained" type="text" inputmode="numeric" maxlength="4" placeholder="AAAA" value="<?= e((string) ($values['year_obtained'] ?? '')) ?>">
        </div>
        <div class="field">
            <label for="valid_until">Fin de validité (facultatif)</label>
            <input id="valid_until" name="valid_until" type="date" value="<?= e((string) ($values['valid_until'] ?? '')) ?>">
            <p class="help">Après cette date, la certification n’est plus affichée sur le site.</p>
        </div>
        <div class="field">
            <label for="url">Lien de vérification (facultatif)</label>
            <input id="url" name="url" type="url" maxlength="255" placeholder="https://" value="<?= e((string) ($values['url'] ?? '')) ?>">
            <p class="help">Page publique de l’organisme ou du registre permettant de vérifier la certification.</p>
        </div>
        <div class="field">
            <label for="sort_order">Ordre d’affichage</label>
            <input id="sort_order" name="sort_order" type="number" min="-9999" max="9999" value="<?= (int) ($values['sort_order'] ?? 0) ?>">
        </div>
        <div class="field field-check">
            <input id="is_active" name="is_active" type="checkbox" value="1"<?= !empty($values['is_active']) ? ' checked' : '' ?>>
            <label for="is_active">Active (visible sur le site)</label>
        </div>
    </fieldset>

    <fieldset class="box">
        <legend>Logo ou badge</legend>
        <p class="help">PNG ou WebP à fond transparent de préférence, format carré. Utilisez le badge officiel fourni par l’organisme, en respectant ses règles d’usage.</p>
        <?php if ($logo): ?>
            <p><img class="thumb" src="<?= e('/uploads/certifications/' . $logo) ?>" alt="Logo actuel"></p>
            <div class="field field-check">
                <input id="remove_logo" name="remove_logo" type="checkbox" value="1">
                <label for="remove_logo">Supprimer le logo actuel</label>
            </div>
        <?php endif; ?>
        <div class="field">
            <label for="logo">Téléverser un logo (JPEG, PNG ou WebP, 5 Mo max.)</label>
            <input id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp">
        </div>
    </fieldset>

    <?php require BASE_PATH . '/app/Views/admin/partials/translations.php'; ?>
    <p><button class="btn" type="submit">Enregistrer</button> <a class="btn btn-secondary" href="/admin/certifications">Annuler</a></p>
</form>
