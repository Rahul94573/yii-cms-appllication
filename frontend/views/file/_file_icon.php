<?php
/** @var common\models\File $model */

use yii\helpers\Html;

$extension = strtolower(pathinfo($model->filename, PATHINFO_EXTENSION));
$mimeType = $model->mime_type;

// Determine icon and color based on file type
if (strpos($mimeType, 'image/') === 0) {
    $icon = 'fas fa-image';
    $color = 'text-success';
} elseif (strpos($mimeType, 'video/') === 0) {
    $icon = 'fas fa-video';
    $color = 'text-primary';
} elseif (strpos($mimeType, 'audio/') === 0) {
    $icon = 'fas fa-music';
    $color = 'text-info';
} elseif ($mimeType === 'application/pdf') {
    $icon = 'fas fa-file-pdf';
    $color = 'text-danger';
} elseif (strpos($mimeType, 'word') !== false || strpos($mimeType, 'document') !== false) {
    $icon = 'fas fa-file-word';
    $color = 'text-primary';
} elseif (strpos($mimeType, 'excel') !== false || strpos($mimeType, 'spreadsheet') !== false) {
    $icon = 'fas fa-file-excel';
    $color = 'text-success';
} elseif (strpos($mimeType, 'powerpoint') !== false || strpos($mimeType, 'presentation') !== false) {
    $icon = 'fas fa-file-powerpoint';
    $color = 'text-warning';
} elseif ($mimeType === 'text/plain') {
    $icon = 'fas fa-file-alt';
    $color = 'text-secondary';
} elseif (strpos($mimeType, 'zip') !== false || strpos($mimeType, 'archive') !== false) {
    $icon = 'fas fa-file-archive';
    $color = 'text-warning';
} else {
    $icon = 'fas fa-file';
    $color = 'text-muted';
}

echo Html::tag('i', '', ['class' => $icon . ' ' . $color]);
?>