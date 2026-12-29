<?php

return [
    'repository' => env('PANEL_UPDATE_REPOSITORY', 'CentralCorp/centralpanel-v2'),
    'asset_pattern' => env('PANEL_UPDATE_ASSET_PATTERN', '/(?:centralpanel|panel-v).*\.zip$/i'),
];
