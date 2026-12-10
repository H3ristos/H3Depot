<?php $settings = $layout['settings']; ?>
<dialog class="settings" id="settings-dialog" aria-labelledby="settings-title"
        data-action="<?= e($settings['action_url']) ?>"
        data-structure-action="<?= e($settings['structure_action_url']) ?>"
        data-csrf="<?= e($settings['csrf_token']) ?>">
    <div class="settings-panel">

        <div class="settings-header">
            <h2 class="settings-title" id="settings-title">Paramètres</h2>
            <button type="button" class="settings-close" aria-label="Fermer" data-settings-close>
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <section class="settings-section">
            <h3 class="settings-section-title">Couleurs</h3>

            <div class="theme-list" role="radiogroup" aria-label="Couleurs" data-kind="theme">
                <?php foreach ($settings['themes'] as $choice): ?>
                    <button type="button"
                            class="theme-option<?= $choice['selected'] ? ' is-selected' : '' ?>"
                            role="radio"
                            aria-checked="<?= $choice['selected'] ? 'true' : 'false' ?>"
                            data-theme="<?= e($choice['id']) ?>">
                        <span class="theme-preview"
                              style="--preview-background: <?= e($choice['colors']['background']) ?>;
                                     --preview-sidebar: <?= e($choice['colors']['sidebar']) ?>;
                                     --preview-accent: <?= e($choice['colors']['accent']) ?>;
                                     --preview-text: <?= e($choice['colors']['text']) ?>;
                                     --preview-border: <?= e($choice['colors']['border']) ?>;">
                            <span class="theme-preview-sidebar"></span>
                            <span class="theme-preview-body">
                                <span class="theme-preview-accent"></span>
                                <span class="theme-preview-line"></span>
                                <span class="theme-preview-line is-short"></span>
                            </span>
                        </span>
                        <span class="theme-name"><?= e($choice['label']) ?></span>
                        <i class="theme-check fa-solid fa-circle-check" aria-hidden="true"></i>
                    </button>
                <?php endforeach; ?>
            </div>

        </section>

        <section class="settings-section">
            <h3 class="settings-section-title">Structure</h3>

            <div class="theme-list structure-list" role="radiogroup" aria-label="Structure" data-kind="structure">
                <?php foreach ($settings['structures'] as $choice): ?>
                    <button type="button"
                            class="theme-option<?= $choice['selected'] ? ' is-selected' : '' ?>"
                            role="radio"
                            aria-checked="<?= $choice['selected'] ? 'true' : 'false' ?>"
                            data-structure="<?= e($choice['id']) ?>">
                        <span class="structure-preview is-side-<?= e($choice['preview']['side']) ?> is-nav-<?= e($choice['preview']['nav']) ?>"
                              style="--p-radius: <?= e($choice['preview']['radius']) ?>;
                                     --p-border: <?= e($choice['preview']['border']) ?>;
                                     --p-gap: <?= e($choice['preview']['gap']) ?>;">
                            <span class="structure-preview-sidebar"></span>
                            <span class="structure-preview-body">
                                <span class="structure-preview-card"></span>
                                <span class="structure-preview-card"></span>
                            </span>
                        </span>
                        <span class="theme-name">
                            <?= e($choice['label']) ?>
                            <?php if ($choice['description'] !== ''): ?>
                                <small class="theme-description"><?= e($choice['description']) ?></small>
                            <?php endif; ?>
                        </span>
                        <i class="theme-check fa-solid fa-circle-check" aria-hidden="true"></i>
                    </button>
                <?php endforeach; ?>
            </div>
        </section>

        <p class="settings-status" role="status" aria-live="polite"></p>

    </div>
</dialog>
