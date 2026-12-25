<?php
/** @var array $certifications */
?>
<p class="toolbar"><a class="btn" href="/admin/certifications/create">Nouvelle certification</a></p>
<p class="help">Ne publiez que des certifications réellement obtenues et en cours de validité : elles sont affichées sur l’accueil et la page « À propos ». Une certification dont la date de fin de validité est passée disparaît automatiquement du site. Sans certification active, la section est masquée.</p>
<?php if (!$certifications): ?>
    <p>Aucune certification.</p>
<?php else: ?>
<div class="table-wrap">
<table>
    <thead><tr><th scope="col">Logo</th><th scope="col">Certification</th><th scope="col">Organisme</th><th scope="col">Validité</th><th scope="col">Active</th><th scope="col">Ordre</th><th scope="col">Actions</th></tr></thead>
    <tbody>
    <?php foreach ($certifications as $c):
        $expired = !empty($c['valid_until']) && $c['valid_until'] < date('Y-m-d');
        ?>
        <tr>
            <td><?php if ($c['logo']): ?><img class="thumb" src="<?= e('/uploads/certifications/' . $c['logo']) ?>" alt=""><?php endif; ?></td>
            <td><a href="/admin/certifications/<?= (int) $c['id'] ?>/edit"><?= e($c['title']) ?></a></td>
            <td><?= e($c['issuer']) ?></td>
            <td><?= $c['valid_until'] ? e(date('d/m/Y', (int) strtotime((string) $c['valid_until']))) . ($expired ? ' <span class="badge">Expirée</span>' : '') : '—' ?></td>
            <td><?= (int) $c['is_active'] === 1 ? '<span class="badge badge-ok">Oui</span>' : '<span class="badge">Non</span>' ?></td>
            <td><?= (int) $c['sort_order'] ?></td>
            <td class="actions">
                <a class="btn btn-sm btn-secondary" href="/admin/certifications/<?= (int) $c['id'] ?>/edit">Modifier</a>
                <form method="post" action="/admin/certifications/<?= (int) $c['id'] ?>/delete" data-confirm="Supprimer définitivement cette certification ?">
                    <?= csrf_field() ?>
                    <button class="btn btn-sm btn-danger" type="submit">Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php endif; ?>
