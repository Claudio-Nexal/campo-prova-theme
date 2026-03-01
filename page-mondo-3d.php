<?php
/**
 * Template per la pagina Mondo 3D
 */

$theme_uri = get_template_directory_uri();
$models_dir = $theme_uri . '/assets/models/human-model/';
blade_view('pages.mondo-3d', [
    'model_url' => $models_dir . 'X-Bot.fbx',
    'walk_url'  => $models_dir . 'walking.fbx',
]);
