<?php

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var common\models\AuditLogSearch $searchModel */
/** @var array $statistics */

use yii\helpers\Html;
use yii\helpers\Url;
use yii\grid\GridView;
use yii\widgets\Pjax;

$this->title = 'Audit Logs';
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="audit-log-index">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-history me-2 text-primary"></i>
                <?= Html::encode($this->title) ?>
            </h1>
            <p class="text-muted mb-0">Monitor system activity and user actions</p>
        </div>
        <div class="btn-group">
            <button type="button" class="btn btn-outline-primary" id="refresh-logs">
                <i class="fas fa-sync-alt me-2"></i>Refresh
            </button>
            <button type="button" class="btn btn-outline-success" id="export-logs">
                <i class="fas fa-download me-2"></i>Export
            </button>
            <button type="button" class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#filterModal">
                <i class="fas fa-filter me-2"></i>Advanced Filter
            </button>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card cms-stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <div class="cms-stats-number text-primary"><?= number_format($statistics['total']) ?></div>
                            <div class="text-muted">Total Logs</div>
                        </div>
                        <div class="ms-3">
                            <i class="fas fa-list fa-2x text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card cms-stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <div class="cms-stats-number text-success"><?= number_format($statistics['today']) ?></div>
                            <div class="text-muted">Today</div>
                        </div>
                        <div class="ms-3">
                            <i class="fas fa-calendar-day fa-2x text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card cms-stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <div class="cms-stats-number text-warning"><?= number_format($statistics['week']) ?></div>
                            <div class="text-muted">This Week</div>
                        </div>
                        <div class="ms-3">
                            <i class="fas fa-calendar-week fa-2x text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card cms-stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <div class="cms-stats-number text-info"><?= number_format($statistics['active_users']) ?></div>
                            <div class="text-muted">Active Users</div>
                        </div>
                        <div class="ms-3">
                            <i class="fas fa-users fa-2x text-info"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Filters -->
    <div class="card cms-card mb-4">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-2">
                    <label class="form-label small fw-bold">Quick Filter:</label>
                </div>
                <div class="col-md-10">
                    <div class="btn-group" role="group">
                        <input type="radio" class="btn-check" name="quick-filter" id="filter-all" value="" checked>
                        <label class="btn btn-outline-secondary btn-sm" for="filter-all">All</label>

                        <input type="radio" class="btn-check" name="quick-filter" id="filter-login" value="login">
                        <label class="btn btn-outline-primary btn-sm" for="filter-login">Logins</label>

                        <input type="radio" class="btn-check" name="quick-filter" id="filter-content" value="content">
                        <label class="btn btn-outline-success btn-sm" for="filter-content">Content</label>

                        <input type="radio" class="btn-check" name="quick-filter" id="filter-file" value="file">
                        <label class="btn btn-outline-info btn-sm" for="filter-file">Files</label>

                        <input type="radio" class="btn-check" name="quick-filter" id="filter-user" value="user">
                        <label class="btn btn-outline-warning btn-sm" for="filter-user">Users</label>

                        <input type="radio" class="btn-check" name="quick-filter" id="filter-error" value="error">
                        <label class="btn btn-outline-danger btn-sm" for="filter-error">Errors</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Audit Log Table -->
    <div class="card cms-card">
        <div class="card-header bg-light">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h6 class="card-title mb-0">
                        <i class="fas fa-table me-2"></i>
                        Activity Log
                    </h6>
                </div>
                <div class="col-md-6 text-end">
                    <div class="input-group input-group-sm" style="width: 250px; margin-left: auto;">
                        <input type="text" class="form-control" placeholder="Search logs..." id="log-search">
                        <button class="btn btn-outline-secondary" type="button">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body p-0">
            <?php Pjax::begin(['id' => 'audit-log-pjax']); ?>

            <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel' => $searchModel,
                'id' => 'audit-log-grid',
                'tableOptions' => ['class' => 'table table-cms mb-0'],
                'headerRowOptions' => ['class' => 'table-light'],
                'rowOptions' => function ($model) {
                    $class = 'searchable-item';
                    // Add row coloring based on action type
                    if (strpos($model->action, 'error') !== false || strpos($model->action, 'fail') !== false) {
                        $class .= ' table-danger';
                    } elseif (strpos($model->action, 'login') !== false) {
                        $class .= ' table-success';
                    } elseif (strpos($model->action, 'delete') !== false) {
                        $class .= ' table-warning';
                    }
                    return ['class' => $class];
                },
                'columns' => [
                    [
                        'attribute' => 'created_at',
                        'format' => 'raw',
                        'value' => function ($model) {
                            return '<div class="text-nowrap">' . 
                                   '<div class="small fw-bold">' . date('M j, Y', $model->created_at) . '</div>' .
                                   '<small class="text-muted">' . date('H:i:s', $model->created_at) . '</small>' .
                                   '</div>';
                        },
                        'headerOptions' => ['style' => 'width: 120px'],
                    ],
                    [
                        'attribute' => 'user_id',
                        'format' => 'raw',
                        'value' => function ($model) {
                            if ($model->user) {
                                return '<div class="d-flex align-items-center">' .
                                       '<div class="avatar-circle me-2" style="width: 30px; height: 30px; font-size: 12px;">' .
                                       '<i class="fas fa-user"></i>' .
                                       '</div>' .
                                       '<div>' .
                                       '<div class="fw-bold small">' . Html::encode($model->user->username) . '</div>' .
                                       '<small class="text-muted">' . Html::encode($model->user->role) . '</small>' .
                                       '</div>' .
                                       '</div>';
                            }
                            return '<span class="text-muted">System</span>';
                        },
                        'label' => 'User',
                        'headerOptions' => ['style' => 'width: 150px'],
                    ],
                    [
                        'attribute' => 'action',
                        'format' => 'raw',
                        'value' => function ($model) {
                            $actionColors = [
                                'login' => 'success',
                                'logout' => 'info',
                                'create' => 'primary',
                                'update' => 'warning',
                                'delete' => 'danger',
                                'view' => 'secondary',
                                'upload' => 'info',
                                'download' => 'success',
                                'error' => 'danger',
                                'fail' => 'danger',
                            ];
                            
                            $color = 'secondary';
                            foreach ($actionColors as $key => $actionColor) {
                                if (strpos(strtolower($model->action), $key) !== false) {
                                    $color = $actionColor;
                                    break;
                                }
                            }
                            
                            $icon = $this->render('_action_icon', ['action' => $model->action]);
                            
                            return '<span class="badge bg-' . $color . '">' . 
                                   $icon . ' ' . Html::encode($model->action) . 
                                   '</span>';
                        },
                        'filter' => Html::activeDropDownList(
                            $searchModel,
                            'action',
                            [
                                'login' => 'Login',
                                'logout' => 'Logout',
                                'create' => 'Create',
                                'update' => 'Update',
                                'delete' => 'Delete',
                                'upload' => 'Upload',
                                'download' => 'Download',
                            ],
                            ['class' => 'form-select', 'prompt' => 'All Actions']
                        ),
                        'headerOptions' => ['style' => 'width: 120px'],
                    ],
                    [
                        'attribute' => 'model_class',
                        'format' => 'raw',
                        'value' => function ($model) {
                            if ($model->model_class) {
                                $className = basename(str_replace('\\', '/', $model->model_class));
                                $icon = '';
                                switch (strtolower($className)) {
                                    case 'user':
                                        $icon = '<i class="fas fa-user text-primary me-1"></i>';
                                        break;
                                    case 'content':
                                        $icon = '<i class="fas fa-file-alt text-success me-1"></i>';
                                        break;
                                    case 'file':
                                        $icon = '<i class="fas fa-folder text-info me-1"></i>';
                                        break;
                                    default:
                                        $icon = '<i class="fas fa-cube text-secondary me-1"></i>';
                                }
                                return $icon . Html::encode($className);
                            }
                            return '<span class="text-muted">-</span>';
                        },
                        'label' => 'Resource',
                        'headerOptions' => ['style' => 'width: 120px'],
                    ],
                    [
                        'attribute' => 'model_id',
                        'format' => 'raw',
                        'value' => function ($model) {
                            if ($model->model_id) {
                                return '<span class="badge bg-light text-dark">#' . $model->model_id . '</span>';
                            }
                            return '<span class="text-muted">-</span>';
                        },
                        'label' => 'ID',
                        'headerOptions' => ['style' => 'width: 80px'],
                    ],
                    [
                        'attribute' => 'ip_address',
                        'format' => 'raw',
                        'value' => function ($model) {
                            if ($model->ip_address) {
                                return '<code class="small">' . Html::encode($model->ip_address) . '</code>';
                            }
                            return '<span class="text-muted">-</span>';
                        },
                        'headerOptions' => ['style' => 'width: 120px'],
                    ],
                    [
                        'format' => 'raw',
                        'value' => function ($model) {
                            return Html::button('<i class="fas fa-eye"></i>', [
                                'class' => 'btn btn-sm btn-outline-info view-details',
                                'title' => 'View Details',
                                'data-bs-toggle' => 'tooltip',
                                'data-log-id' => $model->id,
                                'data-log-data' => json_encode([
                                    'id' => $model->id,
                                    'action' => $model->action,
                                    'model_class' => $model->model_class,
                                    'model_id' => $model->model_id,
                                    'changes' => $model->changes,
                                    'ip_address' => $model->ip_address,
                                    'user_agent' => $model->user_agent,
                                    'created_at' => date('F j, Y \a\t g:i:s A', $model->created_at),
                                    'user' => $model->user ? $model->user->username : 'System',
                                ]),
                            ]);
                        },
                        'label' => 'Actions',
                        'headerOptions' => ['style' => 'width: 80px'],
                        'contentOptions' => ['class' => 'text-center'],
                    ],
                ],
            ]); ?>

            <?php Pjax::end(); ?>
        </div>
    </div>
</div>

<!-- Advanced Filter Modal -->
<div class="modal fade" id="filterModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-filter me-2"></i>
                    Advanced Filter
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="advanced-filter-form">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Date Range</label>
                                <select class="form-select" id="date-range">
                                    <option value="">All Time</option>
                                    <option value="today">Today</option>
                                    <option value="yesterday">Yesterday</option>
                                    <option value="week">This Week</option>
                                    <option value="month">This Month</option>
                                    <option value="custom">Custom Range</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">User</label>
                                <select class="form-select" id="user-filter">
                                    <option value="">All Users</option>
                                    <!-- Users will be populated via AJAX -->
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row" id="custom-date-range" style="display: none;">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">From Date</label>
                                <input type="date" class="form-control" id="from-date">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">To Date</label>
                                <input type="date" class="form-control" id="to-date">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Action Type</label>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="action-login" value="login">
                                    <label class="form-check-label" for="action-login">Login/Logout</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="action-content" value="content">
                                    <label class="form-check-label" for="action-content">Content Actions</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="action-file" value="file">
                                    <label class="form-check-label" for="action-file">File Actions</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="action-user" value="user">
                                    <label class="form-check-label" for="action-user">User Management</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="action-error" value="error">
                                    <label class="form-check-label" for="action-error">Errors</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">IP Address</label>
                        <input type="text" class="form-control" id="ip-filter" placeholder="e.g., 192.168.1.1">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-outline-warning" id="clear-filters">Clear Filters</button>
                <button type="button" class="btn btn-cms-primary" id="apply-filters">Apply Filters</button>
            </div>
        </div>
    </div>
</div>

<!-- Log Details Modal -->
<div class="modal fade" id="logDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-info-circle me-2"></i>
                    Log Details
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="log-details-content">
                <!-- Details will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-circle {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(45deg, #007bff, #6610f2);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 16px;
}

.table-cms tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.05);
}

.cms-stats-number {
    font-size: 1.5rem;
    font-weight: bold;
}
</style>

<script>
$(document).ready(function() {
    // Initialize tooltips
    $('[data-bs-toggle="tooltip"]').tooltip();
    
    // Quick filter functionality
    $('input[name="quick-filter"]').on('change', function() {
        const filterValue = $(this).val();
        applyQuickFilter(filterValue);
    });
    
    function applyQuickFilter(filter) {
        let url = '<?= Url::to(['audit-log/filter']) ?>';
        if (filter) {
            url += '?quick=' + filter;
        }
        
        $.pjax({
            url: url,
            container: '#audit-log-pjax',
            push: false,
            replace: false
        });
    }
    
    // Refresh logs
    $('#refresh-logs').on('click', function() {
        $.pjax.reload({
            container: '#audit-log-pjax'
        });
    });
    
    // Export logs
    $('#export-logs').on('click', function() {
        const form = $('<form>', {
            method: 'POST',
            action: '<?= Url::to(['audit-log/export']) ?>'
        });
        
        // Add current search parameters
        const searchParams = $('#audit-log-grid').find('input, select').serialize();
        if (searchParams) {
            const params = new URLSearchParams(searchParams);
            for (const [key, value] of params) {
                form.append($('<input>', {
                    type: 'hidden',
                    name: key,
                    value: value
                }));
            }
        }
        
        // Add CSRF token
        form.append($('<input>', {
            type: 'hidden',
            name: '<?= Yii::$app->request->csrfParam ?>',
            value: '<?= Yii::$app->request->csrfToken ?>'
        }));
        
        $('body').append(form);
        form.submit();
        form.remove();
    });
    
    // Advanced filter modal
    $('#date-range').on('change', function() {
        if ($(this).val() === 'custom') {
            $('#custom-date-range').show();
        } else {
            $('#custom-date-range').hide();
        }
    });
    
    // Load users for filter dropdown
    $.get('<?= Url::to(['audit-log/get-users']) ?>', function(data) {
        const userSelect = $('#user-filter');
        userSelect.empty().append('<option value="">All Users</option>');
        
        if (data.results) {
            data.results.forEach(function(user) {
                userSelect.append('<option value="' + user.id + '">' + user.text + '</option>');
            });
        }
    });
    
    // Apply advanced filters
    $('#apply-filters').on('click', function() {
        const formData = {
            'AuditLogSearch[date_range]': $('#date-range').val(),
            'AuditLogSearch[user_id]': $('#user-filter').val(),
            'AuditLogSearch[ip_address]': $('#ip-filter').val()
        };
        
        if ($('#date-range').val() === 'custom') {
            formData['AuditLogSearch[date_from]'] = $('#from-date').val();
            formData['AuditLogSearch[date_to]'] = $('#to-date').val();
        }
        
        // Collect selected action types
        const actions = [];
        $('input[id^="action-"]:checked').each(function() {
            actions.push($(this).val());
        });
        if (actions.length > 0) {
            formData['AuditLogSearch[action]'] = actions.join(',');
        }
        
        $.pjax({
            url: '<?= Url::to(['audit-log/index']) ?>',
            container: '#audit-log-pjax',
            data: formData,
            push: false,
            replace: false
        });
        
        $('#filterModal').modal('hide');
    });
    
    // Clear filters
    $('#clear-filters').on('click', function() {
        $('#advanced-filter-form')[0].reset();
        $('#custom-date-range').hide();
        $('input[name="quick-filter"][value=""]').prop('checked', true);
        
        $.pjax({
            url: '<?= Url::to(['audit-log/index']) ?>',
            container: '#audit-log-pjax',
            push: false,
            replace: false
        });
        
        $('#filterModal').modal('hide');
    });
    
    // View log details
    $(document).on('click', '.view-details', function() {
        const logData = $(this).data('log-data');
        
        let changesHtml = '';
        if (logData.changes && Object.keys(logData.changes).length > 0) {
            changesHtml = '<h6>Changes:</h6><pre class="bg-light p-2 rounded">' + 
                         JSON.stringify(logData.changes, null, 2) + '</pre>';
        }
        
        const detailsHtml = `
            <div class="row">
                <div class="col-md-6">
                    <h6>Basic Information</h6>
                    <table class="table table-sm">
                        <tr><td><strong>ID:</strong></td><td>#${logData.id}</td></tr>
                        <tr><td><strong>Action:</strong></td><td><span class="badge bg-primary">${logData.action}</span></td></tr>
                        <tr><td><strong>User:</strong></td><td>${logData.user}</td></tr>
                        <tr><td><strong>Date:</strong></td><td>${logData.created_at}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <h6>Technical Details</h6>
                    <table class="table table-sm">
                        <tr><td><strong>Resource:</strong></td><td>${logData.model_class || '-'}</td></tr>
                        <tr><td><strong>Resource ID:</strong></td><td>${logData.model_id || '-'}</td></tr>
                        <tr><td><strong>IP Address:</strong></td><td><code>${logData.ip_address || '-'}</code></td></tr>
                        <tr><td><strong>User Agent:</strong></td><td class="small">${logData.user_agent || '-'}</td></tr>
                    </table>
                </div>
            </div>
            ${changesHtml}
        `;
        
        $('#log-details-content').html(detailsHtml);
        $('#logDetailsModal').modal('show');
    });
    
    // Search functionality
    let searchTimeout;
    $('#log-search').on('input', function() {
        const searchTerm = $(this).val();
        
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            if (searchTerm.length >= 2 || searchTerm.length === 0) {
                $.pjax({
                    url: '<?= Url::to(['audit-log/index']) ?>',
                    container: '#audit-log-pjax',
                    data: { 'AuditLogSearch[action]': searchTerm },
                    push: false,
                    replace: false
                });
            }
        }, 500);
    });
    
    // Update statistics periodically
    function updateStatistics() {
        $.get('<?= Url::to(['audit-log/get-statistics']) ?>', function(data) {
            if (data.statistics) {
                $('.cms-stats-number').eq(0).text(data.statistics.total.toLocaleString());
                $('.cms-stats-number').eq(1).text(data.statistics.today.toLocaleString());
                $('.cms-stats-number').eq(2).text(data.statistics.week.toLocaleString());
                $('.cms-stats-number').eq(3).text(data.statistics.active_users.toLocaleString());
            }
        });
    }
    
    // Update statistics every 30 seconds
    setInterval(updateStatistics, 30000);
});
</script>