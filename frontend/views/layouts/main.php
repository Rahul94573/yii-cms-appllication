<?php

/** @var \yii\web\View $this */
/** @var string $content */

use common\widgets\Alert;
use frontend\assets\AppAsset;
use yii\bootstrap5\Breadcrumbs;
use yii\bootstrap5\Html;
use yii\bootstrap5\Nav;
use yii\bootstrap5\NavBar;

AppAsset::register($this);

// Get current tenant information if user is logged in
$currentTenant = null;
$tenantName = 'Multi-Tenant CMS';
if (!Yii::$app->user->isGuest && isset(Yii::$app->user->identity->tenant)) {
    $currentTenant = Yii::$app->user->identity->tenant;
    $tenantName = $currentTenant->name ?? 'Multi-Tenant CMS';
}
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" class="h-100">

<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <?php $this->registerCsrfMetaTags() ?>
    <title><?= Html::encode($this->title) ?> - <?= Html::encode($tenantName) ?></title>



    <?php $this->head() ?>
</head>

<body class="d-flex flex-column h-100">
    <?php $this->beginBody() ?>

    <header<?= isset($this->params['hideNavbar']) && $this->params['hideNavbar'] ? ' style="display: none;"' : '' ?>>
        <?php
        if (!isset($this->params['hideNavbar']) || !$this->params['hideNavbar']) {
            NavBar::begin([
                'brandLabel' => Html::encode($tenantName),
                'brandUrl' => Yii::$app->homeUrl,
                'options' => [
                    'class' => 'navbar navbar-expand-lg navbar-dark bg-primary fixed-top shadow-sm',
                ],
                'togglerOptions' => [
                    'class' => 'navbar-toggler',
                    'data-bs-toggle' => 'collapse',
                    'data-bs-target' => '#main-navbar',
                ],
                'collapseOptions' => [
                    'id' => 'main-navbar',
                    'class' => 'collapse navbar-collapse',
                ],
            ]);

            // Build menu items based on user authentication and role
            $menuItems = [];

            if (!Yii::$app->user->isGuest) {
                // Dashboard
                $menuItems[] = [
                    'label' => '<i class="fas fa-tachometer-alt me-1"></i> Dashboard',
                    'url' => ['/site/dashboard'],
                    'encode' => false
                ];

                // Content Management
                if (Yii::$app->user->can('manageContent') || Yii::$app->user->can('viewContent')) {
                    $menuItems[] = [
                        'label' => '<i class="fas fa-file-alt me-1"></i> Content',
                        'url' => ['/content/index'],
                        'encode' => false
                    ];
                }

                // File Management
                if (Yii::$app->user->can('manageFiles') || Yii::$app->user->can('viewFiles')) {
                    $menuItems[] = [
                        'label' => '<i class="fas fa-folder me-1"></i> Files',
                        'url' => ['/file/index'],
                        'encode' => false
                    ];
                }

                // User Management (Admin only)
                if (Yii::$app->user->can('manageUsers')) {
                    $menuItems[] = [
                        'label' => '<i class="fas fa-users me-1"></i> Users',
                        'url' => ['/user/index'],
                        'encode' => false
                    ];
                }

                // Audit Logs (Admin only)
                if (Yii::$app->user->can('manageUsers')) {
                    $menuItems[] = [
                        'label' => '<i class="fas fa-history me-1"></i> Audit Logs',
                        'url' => ['/audit-log/index'],
                        'encode' => false
                    ];
                }
            } else {
                $menuItems[] = ['label' => 'Home', 'url' => ['/site/index']];
                $menuItems[] = ['label' => 'About', 'url' => ['/site/about']];
                $menuItems[] = ['label' => 'Contact', 'url' => ['/site/contact']];
            }

            echo Nav::widget([
                'options' => ['class' => 'navbar-nav me-auto mb-2 mb-lg-0'],
                'items' => $menuItems,
            ]);

            // User menu
            if (Yii::$app->user->isGuest) {
                echo Html::tag(
                    'div',
                    Html::a('<i class="fas fa-sign-in-alt me-1"></i> Login', ['/site/login'], [
                        'class' => 'btn btn-outline-light',
                        'encode' => false
                    ]),
                    ['class' => 'd-flex']
                );
            } else {
                $userMenuItems = [
                    [
                        'label' => '<i class="fas fa-user me-1"></i> Profile',
                        'url' => ['/user/profile'],
                        'encode' => false
                    ],
                    '<div class="dropdown-divider"></div>',
                    [
                        'label' => '<i class="fas fa-sign-out-alt me-1"></i> Logout',
                        'url' => ['/site/logout'],
                        'linkOptions' => ['data-method' => 'post'],
                        'encode' => false
                    ],
                ];

                echo Nav::widget([
                    'options' => ['class' => 'navbar-nav'],
                    'items' => [
                        [
                            'label' => '<i class="fas fa-user-circle me-1"></i> ' . Html::encode(Yii::$app->user->identity->username),
                            'items' => $userMenuItems,
                            'encode' => false,
                            'options' => ['class' => 'dropdown'],
                            'linkOptions' => ['class' => 'nav-link dropdown-toggle', 'data-bs-toggle' => 'dropdown']
                        ]
                    ],
                ]);
            }
            NavBar::end();
        }
        ?>
        </header>

        <main role="main" class="flex-shrink-0">
            <div class="container-fluid">
                <div class="row">
                    <?php if (!Yii::$app->user->isGuest): ?>
                        <!-- Sidebar toggle button for mobile -->
                        <div class="d-md-none mb-3">
                            <button class="btn btn-outline-primary sidebar-toggle w-100" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-nav">
                                <i class="fas fa-bars me-2"></i>Navigation
                            </button>
                        </div>

                        <!-- Sidebar for authenticated users -->
                        <nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse" id="sidebar-nav">
                            <div class="position-sticky pt-3">
                                <ul class="nav flex-column">
                                    <li class="nav-item">
                                        <a class="nav-link <?= Yii::$app->controller->id === 'site' ? 'active' : '' ?>" href="<?= Yii::$app->urlManager->createUrl(['/site/index']) ?>">
                                            <i class="fas fa-tachometer-alt me-2"></i>
                                            Dashboard
                                        </a>
                                    </li>

                                    <?php if (Yii::$app->user->can('manageContent') || Yii::$app->user->can('viewContent')): ?>
                                        <li class="nav-item">
                                            <a class="nav-link <?= Yii::$app->controller->id === 'content' ? 'active' : '' ?>" href="<?= Yii::$app->urlManager->createUrl(['/content/index']) ?>">
                                                <i class="fas fa-file-alt me-2"></i>
                                                Content
                                            </a>
                                        </li>
                                    <?php endif; ?>

                                    <?php if (Yii::$app->user->can('manageFiles')): ?>
                                        <li class="nav-item">
                                            <a class="nav-link <?= Yii::$app->controller->id === 'file' ? 'active' : '' ?>" href="<?= Yii::$app->urlManager->createUrl(['/file/index']) ?>">
                                                <i class="fas fa-folder me-2"></i>
                                                Files
                                            </a>
                                        </li>
                                    <?php endif; ?>

                                    <?php if (Yii::$app->user->can('manageUsers')): ?>
                                        <li class="nav-item">
                                            <a class="nav-link <?= Yii::$app->controller->id === 'user' ? 'active' : '' ?>" href="<?= Yii::$app->urlManager->createUrl(['/user/index']) ?>">
                                                <i class="fas fa-users me-2"></i>
                                                Users
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link <?= Yii::$app->controller->id === 'audit-log' ? 'active' : '' ?>" href="<?= Yii::$app->urlManager->createUrl(['/audit-log/index']) ?>">
                                                <i class="fas fa-history me-2"></i>
                                                Audit Logs
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>

                                <?php if ($currentTenant): ?>
                                    <hr>
                                    <div class="px-3">
                                        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
                                            <span>Tenant Info</span>
                                        </h6>
                                        <div class="small text-muted px-3">
                                            <strong><?= Html::encode($currentTenant->name) ?></strong><br>
                                            <?php if ($currentTenant->domain): ?>
                                                <span class="text-muted"><?= Html::encode($currentTenant->domain) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </nav>

                        <!-- Main content area -->
                        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                            <?= Breadcrumbs::widget([
                                'links' => isset($this->params['breadcrumbs']) ? $this->params['breadcrumbs'] : [],
                                'options' => ['class' => 'breadcrumb mt-3']
                            ]) ?>
                            <?= Alert::widget() ?>
                            <?= $content ?>
                        </main>
                    <?php else: ?>
                        <!-- Full width for guest users -->
                        <div class="col-12">
                            <div class="container mt-3">
                                <?= Breadcrumbs::widget([
                                    'links' => isset($this->params['breadcrumbs']) ? $this->params['breadcrumbs'] : [],
                                ]) ?>
                                <?= Alert::widget() ?>
                                <?= $content ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>

        <?php if (!Yii::$app->user->isGuest): ?>
            <!-- File Manager Modal for TinyMCE Integration -->
            <?= $this->render('_file-manager-modal') ?>
        <?php endif; ?>

        <footer class="footer mt-auto py-3 bg-light border-top">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-md-6">
                        <span class="text-muted">&copy; <?= Html::encode($tenantName) ?> <?= date('Y') ?></span>
                    </div>
                    <div class="col-md-6 text-end">
                        <span class="text-muted small">Powered by Multi-Tenant CMS</span>
                    </div>
                </div>
            </div>
        </footer>

        <?php if (!Yii::$app->user->isGuest): ?>
            <!-- CMS Core JavaScript -->
            <?php $this->registerJsFile('@web/js/cms.js', ['depends' => [\yii\web\JqueryAsset::class]]); ?>
            <!-- TinyMCE Library -->
            <?php $this->registerJsFile('https://cdn.tiny.cloud/1/ku8hp8m5jj34k57izy7ffrmmgcctr2maq6r382edrex70jj5/tinymce/6/tinymce.min.js'); ?>
            <!-- TinyMCE Configuration -->
            <?php $this->registerJsFile('@web/js/tinymce-config.js', ['depends' => [\yii\web\JqueryAsset::class]]); ?>
        <?php endif; ?>

        <?php $this->endBody() ?>
</body>

</html>
<?php $this->endPage();
